<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use NFePHP\NFe\Tools;
use Throwable;

/**
 * Fábrica do objeto Tools do sped-nfe, configurado com o certificado e os dados
 * de UMA empresa (emitente). Multi-tenant: cada emissão usa a config do seu CNPJ.
 */
class SpedToolsFactory
{
    public function __construct(private readonly CertificateManager $certificates)
    {
    }

    /**
     * @throws NfeException
     */
    public function make(Empresa $empresa): Tools
    {
        $certificate = $this->certificates->load($empresa);

        try {
            $tools = new Tools($this->configJson($empresa), $certificate);
            $tools->model('55');
            $tools->setEnvironment((int) $empresa->ambiente);

            return $tools;
        } catch (Throwable $e) {
            throw new NfeException('Falha ao inicializar o cliente SEFAZ (sped-nfe): '.$e->getMessage(), previous: $e);
        }
    }

    private function configJson(Empresa $empresa): string
    {
        return json_encode([
            'atualizacao' => now()->format('Y-m-d H:i:s'),
            'tpAmb' => (int) $empresa->ambiente,
            'razaosocial' => $empresa->razao_social,
            'cnpj' => preg_replace('/\D/', '', (string) $empresa->cnpj),
            'ie' => preg_replace('/\D/', '', (string) $empresa->ie),
            'siglaUF' => strtoupper((string) $empresa->uf),
            'schemes' => config('nfe.schemes'),
            'versao' => config('nfe.versao'),
            'tokenIBPT' => (string) config('nfe.token_ibpt'),
            'CSC' => (string) $empresa->csc,
            'CSCid' => (string) $empresa->csc_id,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
