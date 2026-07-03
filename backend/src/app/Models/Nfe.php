<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nfe extends Model
{
    // Status possíveis do ciclo de vida da nota
    public const STATUS_RASCUNHO = 'rascunho';
    public const STATUS_ASSINADA = 'assinada';
    public const STATUS_ENVIADA = 'enviada';
    public const STATUS_AUTORIZADA = 'autorizada';
    public const STATUS_REJEITADA = 'rejeitada';
    public const STATUS_CANCELADA = 'cancelada';
    public const STATUS_DENEGADA = 'denegada';
    public const STATUS_ERRO = 'erro';

    // O inflector pluralizaria "Nfe" como "nves"; fixamos a tabela.
    protected $table = 'nfes';

    protected $guarded = ['id'];

    protected $casts = [
        'consumidor_final' => 'boolean',
        'valor_produtos' => 'decimal:2',
        'valor_total' => 'decimal:2',
        'valor_pagamento' => 'decimal:2',
        'data_autorizacao' => 'datetime',
    ];

    // Não expor os XMLs gigantes por padrão nas listagens
    protected $hidden = ['xml_assinado', 'xml_protocolado'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(NfeItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(NfeEvent::class);
    }

    public function isAutorizada(): bool
    {
        return $this->status === self::STATUS_AUTORIZADA;
    }
}
