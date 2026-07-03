<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfeItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'quantidade' => 'decimal:4',
        'valor_unitario' => 'decimal:6',
        'valor_total' => 'decimal:2',
        'icms_base' => 'decimal:2',
        'icms_aliquota' => 'decimal:2',
        'icms_valor' => 'decimal:2',
        'pis_valor' => 'decimal:2',
        'cofins_valor' => 'decimal:2',
    ];

    public function nfe(): BelongsTo
    {
        return $this->belongsTo(Nfe::class);
    }
}
