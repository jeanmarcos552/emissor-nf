<?php

namespace App\Services\Nfe;

use App\Models\Nfe;
use App\Models\NfeEvent;
use NFePHP\Common\Standardize;
use NFePHP\NFe\Complements;
use Throwable;

/**
 * Eventos da NF-e (NFeRecepcaoEvento):
 *   - Cancelamento
 *   - Carta de Correção Eletrônica (CC-e)
 */
class NfeEventService
{
    public function __construct(private readonly SpedToolsFactory $factory)
    {
    }

    /**
     * Cancela uma NF-e autorizada.
     *
     * @throws NfeException
     */
    public function cancelar(Nfe $nfe, string $justificativa): NfeEvent
    {
        $this->validarJustificativa($justificativa);

        if (! $nfe->isAutorizada()) {
            throw new NfeException('Só é possível cancelar uma NF-e autorizada.');
        }
        if (! $nfe->chave || ! $nfe->protocolo) {
            throw new NfeException('NF-e sem chave/protocolo de autorização; não é possível cancelar.');
        }

        $nfe->loadMissing('empresa');
        $tools = $this->factory->make($nfe->empresa);

        try {
            $response = $tools->sefazCancela($nfe->chave, $justificativa, $nfe->protocolo);
        } catch (Throwable $e) {
            throw new NfeException('Falha ao cancelar na SEFAZ: '.$e->getMessage(), previous: $e);
        }

        $ret = $this->infEvento($response);
        $cStat = (string) ($ret->cStat ?? '');

        $event = new NfeEvent([
            'empresa_id' => $nfe->empresa_id,
            'nfe_id' => $nfe->id,
            'tipo' => NfeEvent::TIPO_CANCELAMENTO,
            'sequencia' => 1,
            'chave' => $nfe->chave,
            'protocolo_origem' => $nfe->protocolo,
            'justificativa' => $justificativa,
            'cstat' => $cStat,
            'motivo' => (string) ($ret->xMotivo ?? ''),
            'protocolo' => isset($ret->nProt) ? (string) $ret->nProt : null,
        ]);

        // 135 = registrado e vinculado ; 155 = cancelado fora de prazo
        if (in_array($cStat, ['135', '155'], true)) {
            try {
                $event->xml = Complements::toAuthorize($tools->lastRequest, $response);
            } catch (Throwable) {
                $event->xml = $response;
            }
            $event->save();

            $nfe->status = Nfe::STATUS_CANCELADA;
            $nfe->save();

            return $event;
        }

        $event->xml = $response;
        $event->save();

        throw new NfeException("Cancelamento não homologado [{$cStat}]: ".($ret->xMotivo ?? ''));
    }

    /**
     * Registra uma Carta de Correção Eletrônica (CC-e).
     *
     * @throws NfeException
     */
    public function cartaCorrecao(Nfe $nfe, string $correcao, int $sequencia = 1): NfeEvent
    {
        if (mb_strlen(trim($correcao)) < 15) {
            throw new NfeException('O texto da correção deve ter no mínimo 15 caracteres.');
        }
        if (! $nfe->isAutorizada() || ! $nfe->chave) {
            throw new NfeException('Só é possível emitir CC-e para NF-e autorizada.');
        }

        $nfe->loadMissing('empresa');
        $tools = $this->factory->make($nfe->empresa);

        try {
            $response = $tools->sefazCCe($nfe->chave, $correcao, $sequencia);
        } catch (Throwable $e) {
            throw new NfeException('Falha ao registrar CC-e na SEFAZ: '.$e->getMessage(), previous: $e);
        }

        $ret = $this->infEvento($response);
        $cStat = (string) ($ret->cStat ?? '');

        $event = new NfeEvent([
            'empresa_id' => $nfe->empresa_id,
            'nfe_id' => $nfe->id,
            'tipo' => NfeEvent::TIPO_CCE,
            'sequencia' => $sequencia,
            'chave' => $nfe->chave,
            'correcao' => $correcao,
            'cstat' => $cStat,
            'motivo' => (string) ($ret->xMotivo ?? ''),
            'protocolo' => isset($ret->nProt) ? (string) $ret->nProt : null,
        ]);

        if (in_array($cStat, ['135', '136'], true)) {
            try {
                $event->xml = Complements::toAuthorize($tools->lastRequest, $response);
            } catch (Throwable) {
                $event->xml = $response;
            }
            $event->save();

            return $event;
        }

        $event->xml = $response;
        $event->save();

        throw new NfeException("CC-e não registrada [{$cStat}]: ".($ret->xMotivo ?? ''));
    }

    /**
     * Extrai o nó infEvento do retorno, tolerando retEvento como objeto ou array.
     */
    private function infEvento(string $response): \stdClass
    {
        $std = (new Standardize($response))->toStd();

        $retEvento = $std->retEvento ?? null;
        if (is_array($retEvento)) {
            $retEvento = $retEvento[0] ?? null;
        }

        if ($retEvento && isset($retEvento->infEvento)) {
            return $retEvento->infEvento;
        }

        // Rejeição no envelope (sem retEvento)
        return $std;
    }

    private function validarJustificativa(string $justificativa): void
    {
        if (mb_strlen(trim($justificativa)) < 15) {
            throw new NfeException('A justificativa deve ter no mínimo 15 caracteres.');
        }
    }
}
