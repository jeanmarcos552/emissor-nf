<?php

/*
|--------------------------------------------------------------------------
| Configuração global da NF-e (modelo 55, layout 4.00)
|--------------------------------------------------------------------------
|
| Dados de emitente, endereço, IE, CSC e o próprio certificado agora são
| POR EMPRESA (tabela `empresas`), configurados via API. Aqui ficam apenas
| os parâmetros globais do layout/ambiente.
|
*/

return [

    // Ambiente padrão para novas empresas: 1=Produção, 2=Homologação.
    'ambiente' => (int) env('NFE_AMBIENTE', 2),

    // Versão do layout e schema de validação usados pelo sped-nfe.
    'versao' => env('NFE_VERSAO', '4.00'),
    'schemes' => env('NFE_SCHEMES', 'PL_009_V4'),

    // Token IBPT (opcional) para cálculo de tributos aproximados.
    'token_ibpt' => env('NFE_TOKEN_IBPT', ''),

    /*
    |----------------------------------------------------------------------
    | Reforma Tributária (IBS/CBS/IS) — NTs 2026.002/003/004
    |----------------------------------------------------------------------
    | Liga a montagem dos novos grupos tributários quando a NT entrar em
    | vigor e o sped-nfe passar a emiti-los.
    */
    'reforma_tributaria' => (bool) env('NFE_REFORMA_TRIBUTARIA', false),
];
