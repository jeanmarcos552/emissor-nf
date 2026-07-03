<?php

namespace App\Services\Nfe;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Consulta dados cadastrais de um CNPJ na BrasilAPI (gratuita, sem chave) para
 * pré-preencher o cadastro do emitente.
 *
 * Observação: a Inscrição Estadual (IE) e o CRT NÃO vêm nesta consulta — são
 * dados estaduais/tributários que o usuário informa manualmente.
 */
class CnpjLookupService
{
    private const BASE = 'https://brasilapi.com.br/api/cnpj/v1/';

    /**
     * @return array<string, mixed>
     *
     * @throws NfeException
     */
    public function buscar(string $cnpj): array
    {
        $cnpj = preg_replace('/\D/', '', $cnpj);
        if (strlen($cnpj) !== 14) {
            throw new NfeException('CNPJ inválido (esperado 14 dígitos).');
        }

        try {
            $res = Http::timeout(15)->acceptJson()->get(self::BASE.$cnpj);
        } catch (Throwable $e) {
            throw new NfeException('Falha ao consultar o CNPJ: '.$e->getMessage(), previous: $e);
        }

        if ($res->status() === 404) {
            throw new NfeException('CNPJ não encontrado na base da Receita.');
        }
        if (! $res->successful()) {
            throw new NfeException('Serviço de consulta de CNPJ indisponível (HTTP '.$res->status().').');
        }

        $d = $res->json();

        return [
            'cnpj' => $cnpj,
            'razao_social' => $d['razao_social'] ?? null,
            'nome_fantasia' => $d['nome_fantasia'] ?: null,
            'situacao_cadastral' => $d['descricao_situacao_cadastral'] ?? null,
            'logradouro' => $this->montaLogradouro($d),
            'numero' => $d['numero'] ?: 'S/N',
            'complemento' => $d['complemento'] ?: null,
            'bairro' => $d['bairro'] ?? null,
            'municipio' => $d['municipio'] ?? null,
            'uf' => $d['uf'] ?? null,
            'cmun' => isset($d['codigo_municipio_ibge']) ? (string) $d['codigo_municipio_ibge'] : null,
            'cep' => isset($d['cep']) ? preg_replace('/\D/', '', (string) $d['cep']) : null,
            'fone' => isset($d['ddd_telefone_1']) ? preg_replace('/\D/', '', (string) $d['ddd_telefone_1']) : null,
        ];
    }

    private function montaLogradouro(array $d): ?string
    {
        $tipo = trim((string) ($d['descricao_tipo_de_logradouro'] ?? ''));
        $lgr = trim((string) ($d['logradouro'] ?? ''));
        $full = trim($tipo.' '.$lgr);

        return $full !== '' ? $full : null;
    }
}
