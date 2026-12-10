<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RawMaterial extends Model
{
    use BelongsToOrganization;

    protected $fillable = [
        'organization_id',
        'name',
        'code',
        'unit',
        'quantity',
        'alert_quantity',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'alert_quantity' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function transferLines(): HasMany
    {
        return $this->hasMany(RawMaterialTransferLine::class);
    }

    public function isLowStock(): bool
    {
        $alert = (float) ($this->alert_quantity ?? 0);
        if ($alert <= 0) {
            return (float) $this->quantity <= 0;
        }

        return (float) $this->quantity <= $alert;
    }

    public function displayName(): string
    {
        $code = trim((string) $this->code);

        return $code !== '' ? $this->name.' ('.$code.')' : (string) $this->name;
    }
}
