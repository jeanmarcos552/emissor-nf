<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use NFePHP\Common\Standardize;
use Throwable;

/**
 * NFeStatusServico — verifica se o ambiente da SEFAZ está no ar e valida a
 * conexão mTLS (certificado cliente). É o "ping" oficial e o primeiro teste
 * recomendado antes de emitir qualquer nota.
 */
class SefazService
{
    public function __construct(private readonly SpedToolsFactory $factory)
    {
    }

    /**
     * @return array{cStat: string, motivo: string, ambiente: int, uf: string, versao_aplicacao: ?string, tempo_medio: ?string, recebido_em: ?string, online: bool}
     *
     * @throws NfeException
     */
    public function status(Empresa $empresa): array
    {
        try {
            $tools = $this->factory->make($empresa);
            $response = $tools->sefazStatus();
        } catch (NfeException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new NfeException('Erro ao consultar status da SEFAZ: '.$e->getMessage(), previous: $e);
        }

        $std = (new Standardize($response))->toStd();

        return [
            'cStat' => (string) ($std->cStat ?? ''),
            'motivo' => (string) ($std->xMotivo ?? ''),
            'ambiente' => (int) ($std->tpAmb ?? $empresa->ambiente),
            'uf' => strtoupper((string) $empresa->uf),
            'versao_aplicacao' => isset($std->verAplic) ? (string) $std->verAplic : null,
            'tempo_medio' => isset($std->tMed) ? (string) $std->tMed : null,
            'recebido_em' => isset($std->dhRecbto) ? (string) $std->dhRecbto : null,
            // cStat 107 = "Serviço em Operação"
            'online' => (string) ($std->cStat ?? '') === '107',
        ];
    }
}
