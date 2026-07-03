<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use App\Models\NfeEvent;
use NFePHP\Common\Standardize;
use Throwable;

/**
 * NFeInutilizacao — inutiliza uma faixa de numeração que, por algum motivo
 * (salto/quebra de sequência), não será usada. Não confundir com cancelamento.
 */
class InutilizacaoService
{
    public function __construct(private readonly SpedToolsFactory $factory)
    {
    }

    /**
     * @throws NfeException
     */
    public function inutilizar(Empresa $empresa, int $serie, int $inicial, int $final, string $justificativa, ?int $ano = null): NfeEvent
    {
        if (mb_strlen(trim($justificativa)) < 15) {
            throw new NfeException('A justificativa deve ter no mínimo 15 caracteres.');
        }
        if ($final < $inicial) {
            throw new NfeException('Número final não pode ser menor que o inicial.');
        }

        $tools = $this->factory->make($empresa);

        try {
            $response = $tools->sefazInutiliza($serie, $inicial, $final, $justificativa, null, $ano);
        } catch (Throwable $e) {
            throw new NfeException('Falha na inutilização junto à SEFAZ: '.$e->getMessage(), previous: $e);
        }

        $std = (new Standardize($response))->toStd();
        $inf = $std->infInut ?? $std;
        $cStat = (string) ($inf->cStat ?? '');

        $event = new NfeEvent([
            'empresa_id' => $empresa->id,
            'tipo' => NfeEvent::TIPO_INUTILIZACAO,
            'justificativa' => $justificativa,
            'numero_inicial' => $inicial,
            'numero_final' => $final,
            'cstat' => $cStat,
            'motivo' => (string) ($inf->xMotivo ?? ''),
            'protocolo' => isset($inf->nProt) ? (string) $inf->nProt : null,
            'xml' => $response,
        ]);
        $event->save();

        // 102 = Inutilização homologada
        if ($cStat !== '102') {
            throw new NfeException("Inutilização não homologada [{$cStat}]: ".($inf->xMotivo ?? ''));
        }

        return $event;
    }
}
