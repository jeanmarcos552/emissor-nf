<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use NFePHP\Common\Standardize;
use Throwable;

/**
 * NFeDistribuicaoDFe — busca documentos fiscais eletrônicos de interesse do
 * emitente/destinatário (notas emitidas contra o CNPJ, eventos, resumos).
 * O controle é por NSU (Número Sequencial Único) incremental.
 */
class DistribuicaoService
{
    public function __construct(private readonly SpedToolsFactory $factory)
    {
    }

    /**
     * Busca lote de documentos a partir do último NSU consultado.
     *
     * @return array{cStat: string, motivo: string, ultimo_nsu: ?string, max_nsu: ?string, xml: string}
     *
     * @throws NfeException
     */
    public function porUltimoNSU(Empresa $empresa, int $ultimoNsu = 0): array
    {
        try {
            $response = $this->factory->make($empresa)->sefazDistDFe($ultimoNsu);
        } catch (Throwable $e) {
            throw new NfeException('Erro na distribuição de DF-e: '.$e->getMessage(), previous: $e);
        }

        $std = (new Standardize($response))->toStd();

        return [
            'cStat' => (string) ($std->cStat ?? ''),
            'motivo' => (string) ($std->xMotivo ?? ''),
            'ultimo_nsu' => isset($std->ultNSU) ? (string) $std->ultNSU : null,
            'max_nsu' => isset($std->maxNSU) ? (string) $std->maxNSU : null,
            'xml' => $response,
        ];
    }
}
