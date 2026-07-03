<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    protected $table = 'empresas';

    protected $guarded = ['id'];

    protected $casts = [
        // Criptografada em repouso com a APP_KEY; lida já em texto puro.
        'cert_password' => 'encrypted',
        'cert_valid_from' => 'datetime',
        'cert_valid_to' => 'datetime',
        'cert_uploaded_at' => 'datetime',
    ];

    // Nunca serializar segredos na API
    protected $hidden = ['cert_password', 'cert_path'];

    protected $appends = ['certificado_ok'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nfes(): HasMany
    {
        return $this->hasMany(Nfe::class);
    }

    public function temCertificado(): bool
    {
        return ! empty($this->cert_path) && ! empty($this->cert_password);
    }

    public function certificadoExpirado(): bool
    {
        return $this->cert_valid_to !== null && $this->cert_valid_to->isPast();
    }

    /**
     * Flag amigável para o front saber se a empresa está pronta para emitir.
     */
    public function getCertificadoOkAttribute(): bool
    {
        return $this->temCertificado() && ! $this->certificadoExpirado();
    }
}
