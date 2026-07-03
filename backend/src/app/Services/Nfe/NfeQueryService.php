<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use NFePHP\Common\Standardize;
use Throwable;

/**
 * NFeConsultaProtocolo — consulta a situação atual de uma NF-e na SEFAZ pela
 * chave de acesso.
 */
class NfeQueryService
{
    public function __construct(private readonly SpedToolsFactory $factory)
    {
    }

    /**
     * @return array{cStat: string, motivo: string, protocolo: ?string, xml: string}
     *
     * @throws NfeException
     */
    public function consultarChave(Empresa $empresa, string $chave): array
    {
        $chave = preg_replace('/\D/', '', $chave);
        if (strlen($chave) !== 44) {
            throw new NfeException('Chave de acesso inválida (esperado 44 dígitos).');
        }

        try {
            $response = $this->factory->make($empresa)->sefazConsultaChave($chave);
        } catch (Throwable $e) {
            throw new NfeException('Erro ao consultar a NF-e na SEFAZ: '.$e->getMessage(), previous: $e);
        }

        $std = (new Standardize($response))->toStd();

        return [
            'cStat' => (string) ($std->cStat ?? ''),
            'motivo' => (string) ($std->xMotivo ?? ''),
            'protocolo' => isset($std->protNFe->infProt->nProt) ? (string) $std->protNFe->infProt->nProt : null,
            'xml' => $response,
        ];
    }
}
