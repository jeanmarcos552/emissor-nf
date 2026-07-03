<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNfeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'natureza_operacao' => ['nullable', 'string', 'max:60'],
            'serie' => ['nullable', 'integer', 'min:1'],
            'finalidade' => ['nullable', 'integer', 'in:1,2,3,4'],
            'tipo_operacao' => ['nullable', 'integer', 'in:0,1'],
            'consumidor_final' => ['nullable', 'boolean'],
            'presenca' => ['nullable', 'integer', 'in:0,1,2,3,4,5,9'],
            'modalidade_frete' => ['nullable', 'integer', 'in:0,1,2,3,4,9'],
            'info_adicional' => ['nullable', 'string', 'max:5000'],

            // Destinatário
            'destinatario' => ['required', 'array'],
            'destinatario.nome' => ['required', 'string', 'max:60'],
            'destinatario.tipo_documento' => ['required', 'in:cpf,cnpj,idestrangeiro'],
            'destinatario.documento' => ['required_unless:destinatario.tipo_documento,idestrangeiro', 'nullable', 'string', 'max:20'],
            'destinatario.indicador_ie' => ['nullable', 'integer', 'in:1,2,9'],
            'destinatario.ie' => ['nullable', 'string', 'max:20'],
            'destinatario.email' => ['nullable', 'email', 'max:60'],
            'destinatario.endereco' => ['nullable', 'array'],
            'destinatario.endereco.logradouro' => ['nullable', 'string', 'max:60'],
            'destinatario.endereco.numero' => ['nullable', 'string', 'max:60'],
            'destinatario.endereco.complemento' => ['nullable', 'string', 'max:60'],
            'destinatario.endereco.bairro' => ['nullable', 'string', 'max:60'],
            'destinatario.endereco.cmun' => ['nullable', 'string', 'max:7'],
            'destinatario.endereco.municipio' => ['nullable', 'string', 'max:60'],
            'destinatario.endereco.uf' => ['nullable', 'string', 'size:2'],
            'destinatario.endereco.cep' => ['nullable', 'string', 'max:9'],
            'destinatario.endereco.fone' => ['nullable', 'string', 'max:14'],

            // Pagamento
            'pagamento' => ['nullable', 'array'],
            'pagamento.forma' => ['nullable', 'string', 'max:2'],
            'pagamento.valor' => ['nullable', 'numeric', 'min:0'],

            // Itens
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.codigo' => ['required', 'string', 'max:60'],
            'itens.*.ean' => ['nullable', 'string', 'max:14'],
            'itens.*.descricao' => ['required', 'string', 'max:120'],
            'itens.*.ncm' => ['required', 'string', 'size:8'],
            'itens.*.cest' => ['nullable', 'string', 'max:7'],
            'itens.*.cfop' => ['required', 'string', 'size:4'],
            'itens.*.unidade' => ['nullable', 'string', 'max:6'],
            'itens.*.quantidade' => ['required', 'numeric', 'gt:0'],
            'itens.*.valor_unitario' => ['required', 'numeric', 'min:0'],
            'itens.*.origem' => ['nullable', 'integer', 'in:0,1,2,3,4,5,6,7,8'],
            'itens.*.icms_cst' => ['nullable', 'string', 'max:3'],
            'itens.*.icms_csosn' => ['nullable', 'string', 'max:4'],
            'itens.*.icms_base' => ['nullable', 'numeric', 'min:0'],
            'itens.*.icms_aliquota' => ['nullable', 'numeric', 'min:0'],
            'itens.*.icms_valor' => ['nullable', 'numeric', 'min:0'],
            'itens.*.pis_cst' => ['nullable', 'string', 'max:2'],
            'itens.*.cofins_cst' => ['nullable', 'string', 'max:2'],
        ];
    }
}
