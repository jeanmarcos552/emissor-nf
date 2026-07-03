<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use App\Models\Nfe;
use Illuminate\Support\Facades\DB;

/**
 * Cria um rascunho de NF-e a partir dos dados validados, resolvendo a próxima
 * numeração sequencial da série/ambiente de forma atômica.
 */
class NfeFactory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function criarRascunho(Empresa $empresa, array $data): Nfe
    {
        $serie = (int) ($data['serie'] ?? $empresa->serie_padrao);
        $ambiente = (int) $empresa->ambiente;
        $dest = $data['destinatario'];
        $end = $dest['endereco'] ?? [];

        return DB::transaction(function () use ($empresa, $data, $serie, $ambiente, $dest, $end) {
            $numero = $this->proximoNumero($empresa->id, $serie, $ambiente);

            $nfe = Nfe::create([
                'empresa_id' => $empresa->id,
                'numero' => $numero,
                'serie' => $serie,
                'ambiente' => $ambiente,
                'natureza_operacao' => $data['natureza_operacao'] ?? 'Venda de mercadoria',
                'finalidade' => $data['finalidade'] ?? 1,
                'tipo_operacao' => $data['tipo_operacao'] ?? 1,
                'consumidor_final' => $data['consumidor_final'] ?? true,
                'presenca' => $data['presenca'] ?? 1,
                'status' => Nfe::STATUS_RASCUNHO,

                'dest_tipo_documento' => $dest['tipo_documento'],
                'dest_documento' => $dest['documento'] ?? null,
                'dest_indicador_ie' => $dest['indicador_ie'] ?? 9,
                'dest_ie' => $dest['ie'] ?? null,
                'dest_nome' => $dest['nome'],
                'dest_email' => $dest['email'] ?? null,
                'dest_logradouro' => $end['logradouro'] ?? null,
                'dest_numero' => $end['numero'] ?? null,
                'dest_complemento' => $end['complemento'] ?? null,
                'dest_bairro' => $end['bairro'] ?? null,
                'dest_cmun' => $end['cmun'] ?? null,
                'dest_municipio' => $end['municipio'] ?? null,
                'dest_uf' => $end['uf'] ?? null,
                'dest_cep' => $end['cep'] ?? null,
                'dest_fone' => $end['fone'] ?? null,

                'modalidade_frete' => $data['modalidade_frete'] ?? 9,
                'forma_pagamento' => $data['pagamento']['forma'] ?? '01',
                'info_adicional' => $data['info_adicional'] ?? null,
            ]);

            $totalProdutos = 0.0;
            foreach ($data['itens'] as $i => $item) {
                $valorTotal = round(((float) $item['quantidade']) * ((float) $item['valor_unitario']), 2);
                $totalProdutos += $valorTotal;

                $nfe->items()->create([
                    'item' => $i + 1,
                    'codigo' => $item['codigo'],
                    'ean' => $item['ean'] ?? 'SEM GTIN',
                    'descricao' => $item['descricao'],
                    'ncm' => $item['ncm'],
                    'cest' => $item['cest'] ?? null,
                    'cfop' => $item['cfop'],
                    'unidade' => $item['unidade'] ?? 'UN',
                    'quantidade' => $item['quantidade'],
                    'valor_unitario' => $item['valor_unitario'],
                    'valor_total' => $valorTotal,
                    'origem' => $item['origem'] ?? 0,
                    'icms_cst' => $item['icms_cst'] ?? null,
                    'icms_csosn' => $item['icms_csosn'] ?? ($empresa->crt == 3 ? null : '102'),
                    'icms_base' => $item['icms_base'] ?? 0,
                    'icms_aliquota' => $item['icms_aliquota'] ?? 0,
                    'icms_valor' => $item['icms_valor'] ?? 0,
                    'pis_cst' => $item['pis_cst'] ?? '07',
                    'cofins_cst' => $item['cofins_cst'] ?? '07',
                ]);
            }

            $valorPagamento = $data['pagamento']['valor'] ?? $totalProdutos;
            $nfe->update([
                'valor_produtos' => $totalProdutos,
                'valor_total' => $totalProdutos,
                'valor_pagamento' => $valorPagamento,
            ]);

            return $nfe->load('items');
        });
    }

    private function proximoNumero(int $empresaId, int $serie, int $ambiente): int
    {
        $ultimo = Nfe::query()
            ->where('empresa_id', $empresaId)
            ->where('serie', $serie)
            ->where('ambiente', $ambiente)
            ->lockForUpdate()
            ->max('numero');

        return ((int) $ultimo) + 1;
    }
}
