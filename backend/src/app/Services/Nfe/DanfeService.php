<?php

namespace App\Services\Nfe;

use App\Models\Nfe;
use Illuminate\Support\Facades\Storage;
use NFePHP\DA\NFe\Danfe;
use Throwable;

/**
 * Geração do DANFE (representação gráfica em PDF, com código de barras Code128
 * da chave de acesso). É apenas formatação — não passa pela SEFAZ.
 */
class DanfeService
{
    /**
     * Gera o PDF do DANFE e retorna o binário. Opcionalmente persiste em disco.
     *
     * @throws NfeException
     */
    public function gerar(Nfe $nfe, bool $persistir = true): string
    {
        if (! $nfe->xml_protocolado) {
            throw new NfeException('DANFE só pode ser gerado de uma NF-e autorizada (XML protocolado ausente).');
        }

        try {
            $danfe = new Danfe($nfe->xml_protocolado);
            $pdf = $danfe->render();
        } catch (Throwable $e) {
            throw new NfeException('Falha ao gerar o DANFE: '.$e->getMessage(), previous: $e);
        }

        if ($persistir && $nfe->chave) {
            $path = "danfe/{$nfe->chave}.pdf";
            Storage::disk('local')->put($path, $pdf);
            $nfe->danfe_path = $path;
            $nfe->save();
        }

        return $pdf;
    }
}
