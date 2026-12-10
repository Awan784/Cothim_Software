<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Models\RawMaterialTransfer;
use App\Models\Vendor;
use App\Services\RawMaterialTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RawMaterialTransferController extends Controller
{
    public function __construct(private RawMaterialTransferService $transfers) {}

    public function index(Request $request): View
    {
        $type = $request->query('type');
        if (! in_array($type, [RawMaterialTransfer::TYPE_SEND, RawMaterialTransfer::TYPE_RECEIVE, null, ''], true)) {
            $type = null;
        }
        $type = $type ?: null;

        $transfers = RawMaterialTransfer::query()
            ->with(['vendor', 'lines'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        return view('raw-material-transfers.index', compact('transfers', 'type'));
    }

    public function create(Request $request): View
    {
        $type = $request->query('type') === RawMaterialTransfer::TYPE_RECEIVE
            ? RawMaterialTransfer::TYPE_RECEIVE
            : RawMaterialTransfer::TYPE_SEND;

        return view('raw-material-transfers.create', [
            'type' => $type,
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(),
            'materials' => RawMaterial::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:send,receive'],
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'transfer_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.raw_material_id' => ['required', 'integer', 'exists:raw_materials,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $lines = [];
        foreach ($data['lines'] as $row) {
            $lines[] = [
                'raw_material_id' => (int) $row['raw_material_id'],
                'quantity' => (float) $row['quantity'],
            ];
        }
        unset($data['lines']);

        try {
            $transfer = $this->transfers->create($data, $lines, $request->user()?->id);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('raw-material-transfers.show', $transfer)
            ->with('success', $transfer->typeLabel().' saved.');
    }

    public function show(RawMaterialTransfer $raw_material_transfer): View
    {
        $raw_material_transfer->load(['vendor', 'lines.rawMaterial', 'creator']);

        return view('raw-material-transfers.show', [
            'transfer' => $raw_material_transfer,
        ]);
    }

    public function destroy(RawMaterialTransfer $raw_material_transfer): RedirectResponse
    {
        $this->transfers->delete($raw_material_transfer);

        return redirect()
            ->route('raw-material-transfers.index')
            ->with('success', 'Transfer deleted and stock reversed.');
    }
}
