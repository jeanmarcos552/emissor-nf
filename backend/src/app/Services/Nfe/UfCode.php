<?php

namespace App\Services\Nfe;

/**
 * Mapeamento sigla da UF -> código IBGE (cUF), usado nos campos cUF/cMunFG do
 * grupo <ide> da NF-e.
 */
class UfCode
{
    private const CODES = [
        'RO' => 11, 'AC' => 12, 'AM' => 13, 'RR' => 14, 'PA' => 15, 'AP' => 16, 'TO' => 17,
        'MA' => 21, 'PI' => 22, 'CE' => 23, 'RN' => 24, 'PB' => 25, 'PE' => 26, 'AL' => 27,
        'SE' => 28, 'BA' => 29, 'MG' => 31, 'ES' => 32, 'RJ' => 33, 'SP' => 35,
        'PR' => 41, 'SC' => 42, 'RS' => 43,
        'MS' => 50, 'MT' => 51, 'GO' => 52, 'DF' => 53,
    ];

    public static function of(string $uf): int
    {
        $uf = strtoupper(trim($uf));

        if (! isset(self::CODES[$uf])) {
            throw new NfeException("UF inválida: {$uf}");
        }

        return self::CODES[$uf];
    }
}
