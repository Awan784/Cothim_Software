<?php

namespace App\Services;

use App\Models\RawMaterial;
use App\Models\RawMaterialTransfer;
use App\Models\RawMaterialTransferLine;
use App\Models\Vendor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RawMaterialTransferService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{raw_material_id: int, quantity: float|int|string}>  $lines
     */
    public function create(array $data, array $lines, ?int $userId = null): RawMaterialTransfer
    {
        $type = ($data['type'] ?? '') === RawMaterialTransfer::TYPE_RECEIVE
            ? RawMaterialTransfer::TYPE_RECEIVE
            : RawMaterialTransfer::TYPE_SEND;

        $normalized = $this->normalizeLines($lines);
        if ($normalized === []) {
            throw new InvalidArgumentException('Add at least one raw material line.');
        }

        return DB::transaction(function () use ($data, $normalized, $type, $userId) {
            $vendor = Vendor::query()->whereKey($data['vendor_id'])->lockForUpdate()->firstOrFail();
            if ($vendor->organization_id) {
                app()->instance('current_organization_id', (int) $vendor->organization_id);
            }

            $transfer = RawMaterialTransfer::create([
                'organization_id' => $vendor->organization_id,
                'transfer_no' => RawMaterialTransfer::nextNumber($type),
                'type' => $type,
                'vendor_id' => $vendor->id,
                'transfer_date' => $data['transfer_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($normalized as $materialId => $qty) {
                $material = RawMaterial::query()->whereKey($materialId)->lockForUpdate()->firstOrFail();

                if ($type === RawMaterialTransfer::TYPE_SEND) {
                    $material->quantity = round((float) $material->quantity - $qty, 3);
                } else {
                    $pending = $this->pendingFor($vendor->id, $material->id);
                    if ($qty - $pending > 0.0005) {
                        throw new InvalidArgumentException(
                            'Receive qty for '.$material->name.' ('.number_format($qty, 3).') is more than pending '
                            .number_format($pending, 3).'.'
                        );
                    }
                    $material->quantity = round((float) $material->quantity + $qty, 3);
                }
                $material->save();

                RawMaterialTransferLine::create([
                    'organization_id' => $vendor->organization_id,
                    'raw_material_transfer_id' => $transfer->id,
                    'raw_material_id' => $material->id,
                    'quantity' => $qty,
                ]);
            }

            return $transfer->fresh(['vendor', 'lines.rawMaterial', 'creator']);
        });
    }

    public function delete(RawMaterialTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            $transfer = RawMaterialTransfer::query()->whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            $transfer->load('lines');

            foreach ($transfer->lines as $line) {
                $material = RawMaterial::query()->whereKey($line->raw_material_id)->lockForUpdate()->first();
                if (! $material) {
                    continue;
                }

                $qty = (float) $line->quantity;
                if ($transfer->isSend()) {
                    $material->quantity = round((float) $material->quantity + $qty, 3);
                } else {
                    $material->quantity = round((float) $material->quantity - $qty, 3);
                }
                $material->save();
            }

            $transfer->lines()->delete();
            $transfer->delete();
        });
    }

    public function pendingFor(int $vendorId, int $rawMaterialId): float
    {
        $sent = (float) RawMaterialTransferLine::query()
            ->where('raw_material_id', $rawMaterialId)
            ->whereHas('transfer', function ($q) use ($vendorId) {
                $q->where('vendor_id', $vendorId)->where('type', RawMaterialTransfer::TYPE_SEND);
            })
            ->sum('quantity');

        $received = (float) RawMaterialTransferLine::query()
            ->where('raw_material_id', $rawMaterialId)
            ->whereHas('transfer', function ($q) use ($vendorId) {
                $q->where('vendor_id', $vendorId)->where('type', RawMaterialTransfer::TYPE_RECEIVE);
            })
            ->sum('quantity');

        return round($sent - $received, 3);
    }

    /**
     * @return Collection<int, array{vendor_id: int, vendor: string, raw_material_id: int, material: string, unit: string, sent: float, received: float, pending: float}>
     */
    public function vendorBalanceReport(?int $vendorId = null, ?int $rawMaterialId = null, ?string $from = null, ?string $to = null): Collection
    {
        $lines = RawMaterialTransferLine::query()
            ->with(['rawMaterial:id,name,unit', 'transfer:id,vendor_id,type,transfer_date'])
            ->whereHas('transfer', function ($q) use ($vendorId, $from, $to) {
                if ($vendorId) {
                    $q->where('vendor_id', $vendorId);
                }
                if ($from) {
                    $q->whereDate('transfer_date', '>=', $from);
                }
                if ($to) {
                    $q->whereDate('transfer_date', '<=', $to);
                }
            })
            ->when($rawMaterialId, fn ($q) => $q->where('raw_material_id', $rawMaterialId))
            ->get();

        $vendors = Vendor::query()->get(['id', 'name'])->keyBy('id');
        $grouped = [];

        foreach ($lines as $line) {
            $transfer = $line->transfer;
            if (! $transfer) {
                continue;
            }

            $key = $transfer->vendor_id.'|'.$line->raw_material_id;
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'vendor_id' => (int) $transfer->vendor_id,
                    'vendor' => $vendors[(int) $transfer->vendor_id]->name ?? 'Vendor #'.$transfer->vendor_id,
                    'raw_material_id' => (int) $line->raw_material_id,
                    'material' => $line->rawMaterial?->name ?: 'Material #'.$line->raw_material_id,
                    'unit' => $line->rawMaterial?->unit ?: '',
                    'sent' => 0.0,
                    'received' => 0.0,
                    'pending' => 0.0,
                ];
            }

            $qty = (float) $line->quantity;
            if ($transfer->type === RawMaterialTransfer::TYPE_SEND) {
                $grouped[$key]['sent'] = round($grouped[$key]['sent'] + $qty, 3);
            } else {
                $grouped[$key]['received'] = round($grouped[$key]['received'] + $qty, 3);
            }
        }

        return collect($grouped)
            ->map(function (array $row) {
                $row['pending'] = round($row['sent'] - $row['received'], 3);

                return $row;
            })
            ->sortBy([['vendor', 'asc'], ['material', 'asc']])
            ->values();
    }

    /**
     * @param  list<array{raw_material_id: int, quantity: float|int|string}>  $lines
     * @return array<int, float>
     */
    private function normalizeLines(array $lines): array
    {
        $normalized = [];
        foreach ($lines as $row) {
            $id = (int) ($row['raw_material_id'] ?? 0);
            $qty = round((float) ($row['quantity'] ?? 0), 3);
            if ($id < 1 || $qty <= 0.0005) {
                continue;
            }
            if (isset($normalized[$id])) {
                throw new InvalidArgumentException('Each raw material can only appear once per transfer.');
            }
            $normalized[$id] = $qty;
        }

        return $normalized;
    }
}
