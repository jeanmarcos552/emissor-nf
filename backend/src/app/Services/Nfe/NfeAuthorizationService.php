<?php

namespace App\Services\Nfe;

use App\Models\Nfe;
use NFePHP\Common\Standardize;
use NFePHP\NFe\Complements;
use Throwable;

/**
 * Fluxo de autorização de uma NF-e:
 *   1. monta o XML (NfeXmlBuilder)
 *   2. assina digitalmente (XML-DSig, C14N, SHA-256) via sped-nfe
 *   3. envia o lote (NFeAutorizacao) em modo síncrono
 *   4. se a SEFAZ responder recibo (assíncrono), consulta o retorno
 *      (NFeRetAutorizacao)
 *   5. anexa o protocolo ao XML (procNFe) e persiste o resultado
 */
class NfeAuthorizationService
{
    public function __construct(
        private readonly SpedToolsFactory $factory,
        private readonly NfeXmlBuilder $builder,
    ) {
    }

    /**
     * @throws NfeException
     */
    public function authorize(Nfe $nfe): Nfe
    {
        if ($nfe->isAutorizada()) {
            throw new NfeException('Esta NF-e já está autorizada.');
        }

        $nfe->loadMissing('empresa');
        $tools = $this->factory->make($nfe->empresa);

        // 1 + 2: montar e assinar
        $xml = $this->builder->build($nfe);

        try {
            $signed = $tools->signNFe($xml);
        } catch (Throwable $e) {
            throw new NfeException('Falha ao assinar a NF-e: '.$e->getMessage(), previous: $e);
        }

        $nfe->xml_assinado = $signed;
        $nfe->chave = $this->extractChave($signed);
        $nfe->status = Nfe::STATUS_ASSINADA;
        $nfe->save();

        // 3: enviar lote (síncrono)
        try {
            $idLote = str_pad((string) $nfe->id, 15, '0', STR_PAD_LEFT);
            $response = $tools->sefazEnviaLote([$signed], $idLote, 1); // indSinc=1
        } catch (Throwable $e) {
            $nfe->status = Nfe::STATUS_ERRO;
            $nfe->save();
            throw new NfeException('Falha no envio à SEFAZ: '.$e->getMessage(), previous: $e);
        }

        $std = (new Standardize($response))->toStd();

        // 4: se veio recibo (lote recebido, cStat 103), consultar retorno
        if (isset($std->infRec->nRec)) {
            $nfe->lote_recibo = (string) $std->infRec->nRec;
            $nfe->status = Nfe::STATUS_ENVIADA;
            $nfe->save();

            $response = $this->consultarRecibo($tools, (string) $std->infRec->nRec);
            $std = (new Standardize($response))->toStd();
        }

        return $this->processarProtocolo($nfe, $signed, $response, $std);
    }

    /**
     * Consulta o retorno do processamento (NFeRetAutorizacao) com algumas
     * tentativas, respeitando o tempo médio informado pela SEFAZ.
     */
    private function consultarRecibo($tools, string $recibo): string
    {
        $ultima = '';
        for ($tentativa = 0; $tentativa < 5; $tentativa++) {
            usleep(($tentativa === 0 ? 2 : 3) * 1_000_000); // 2s, depois 3s
            $ultima = $tools->sefazConsultaRecibo($recibo);
            $std = (new Standardize($ultima))->toStd();

            // 105 = lote em processamento; qualquer outro cStat encerra o loop
            if ((string) ($std->cStat ?? '') !== '105') {
                return $ultima;
            }
        }

        return $ultima;
    }

    /**
     * Interpreta o protocolo e persiste o desfecho na nota.
     */
    private function processarProtocolo(Nfe $nfe, string $signed, string $response, \stdClass $std): Nfe
    {
        $prot = $std->protNFe->infProt ?? null;

        if (! $prot) {
            // Rejeição de lote (schema, certificado, etc.) sem protocolo por nota
            $nfe->status = Nfe::STATUS_REJEITADA;
            $nfe->cstat = (string) ($std->cStat ?? '');
            $nfe->motivo = (string) ($std->xMotivo ?? 'Rejeição sem protocolo');
            $nfe->save();

            throw new NfeException("NF-e rejeitada [{$nfe->cstat}]: {$nfe->motivo}");
        }

        $cStat = (string) $prot->cStat;
        $nfe->cstat = $cStat;
        $nfe->motivo = (string) $prot->xMotivo;
        $nfe->protocolo = isset($prot->nProt) ? (string) $prot->nProt : null;

        // 100 = Autorizado o uso da NF-e ; 150 = autorizado fora de prazo
        if (in_array($cStat, ['100', '150'], true)) {
            $nfe->xml_protocolado = Complements::toAuthorize($signed, $response);
            $nfe->status = Nfe::STATUS_AUTORIZADA;
            $nfe->data_autorizacao = isset($prot->dhRecbto) ? (string) $prot->dhRecbto : now();
            $nfe->save();

            return $nfe;
        }

        // 110/301/302 = denegada ; demais = rejeitada
        $nfe->status = in_array($cStat, ['110', '301', '302'], true)
            ? Nfe::STATUS_DENEGADA
            : Nfe::STATUS_REJEITADA;
        $nfe->save();

        throw new NfeException("NF-e não autorizada [{$cStat}]: {$nfe->motivo}");
    }

    private function extractChave(string $signedXml): ?string
    {
        if (preg_match('/Id="NFe(\d{44})"/', $signedXml, $m)) {
            return $m[1];
        }

        return null;
    }
}
