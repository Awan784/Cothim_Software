<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RawMaterialTransfer extends Model
{
    use BelongsToOrganization;

    public const TYPE_SEND = 'send';

    public const TYPE_RECEIVE = 'receive';

    protected $fillable = [
        'organization_id',
        'transfer_no',
        'type',
        'vendor_id',
        'transfer_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
        ];
    }

    public static function nextNumber(string $type): string
    {
        $prefix = $type === self::TYPE_RECEIVE ? 'RMR' : 'RMS';
        $max = 0;

        foreach (static::query()->where('transfer_no', 'like', $prefix.'-%')->lockForUpdate()->pluck('transfer_no') as $no) {
            if (preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/', (string) $no, $match)) {
                $max = max($max, (int) $match[1]);
            }
        }

        return $prefix.'-'.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(RawMaterialTransferLine::class);
    }

    public function isSend(): bool
    {
        return $this->type === self::TYPE_SEND;
    }

    public function typeLabel(): string
    {
        return $this->isSend() ? 'Send' : 'Receive';
    }

    public function totalQuantity(): float
    {
        return round((float) $this->lines->sum('quantity'), 3);
    }
}
