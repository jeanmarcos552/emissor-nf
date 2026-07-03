<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NfeEvent extends Model
{
    public const TIPO_CANCELAMENTO = 'cancelamento';
    public const TIPO_CCE = 'cce';
    public const TIPO_INUTILIZACAO = 'inutilizacao';

    protected $guarded = ['id'];

    protected $hidden = ['xml'];

    public function nfe(): BelongsTo
    {
        return $this->belongsTo(Nfe::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
