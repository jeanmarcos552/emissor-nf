<?php

namespace App\Services\Nfe;

use App\Models\Empresa;
use App\Models\Nfe;
use App\Models\NfeItem;
use NFePHP\NFe\Make;
use stdClass;
use Throwable;

/**
 * Converte uma NF-e do domínio (Nfe + itens + Empresa emitente) no XML do
 * layout 4.00, usando o Make do sped-nfe.
 *
 * Escopo: venda simples, ICMS por Simples Nacional (CSOSN) ou Regime Normal
 * (CST básico), PIS/COFINS simples e um pagamento. Tributação complexa (ST,
 * IPI, DIFAL) e os grupos IBS/CBS/IS da Reforma entram em iterações seguintes.
 */
class NfeXmlBuilder
{
    /**
     * @throws NfeException
     */
    public function build(Nfe $nfe): string
    {
        $nfe->loadMissing(['items', 'empresa']);
        $empresa = $nfe->empresa;

        if (! $empresa) {
            throw new NfeException('NF-e sem empresa emitente vinculada.');
        }
        if ($nfe->items->isEmpty()) {
            throw new NfeException('NF-e sem itens: adicione ao menos um produto antes de emitir.');
        }

        $make = new Make();

        try {
            $this->buildInfNFe($make);
            $this->buildIde($make, $nfe, $empresa);
            $this->buildEmit($make, $empresa);
            $this->buildDest($make, $nfe, $empresa);
            $this->buildItems($make, $nfe, $empresa);
            $this->buildTotais($make, $nfe);
            $this->buildTransp($make, $nfe);
            $this->buildPagamento($make, $nfe);
            $this->buildInfAdic($make, $nfe);

            $xml = $make->montaNFe();
        } catch (Throwable $e) {
            $errors = implode(' | ', $make->getErrors());
            $detalhe = $errors !== '' ? ' Detalhes: '.$errors : '';
            throw new NfeException('Erro ao montar o XML da NF-e: '.$e->getMessage().$detalhe, previous: $e);
        }

        if ($xml === '') {
            throw new NfeException('XML inválido segundo o layout 4.00: '.implode(' | ', $make->getErrors()));
        }

        return $xml;
    }

    private function buildInfNFe(Make $make): void
    {
        $std = new stdClass();
        $std->versao = config('nfe.versao');
        $std->Id = null;
        $std->pk_nItem = '';
        $make->taginfNFe($std);
    }

    private function buildIde(Make $make, Nfe $nfe, Empresa $empresa): void
    {
        $ufEmit = strtoupper((string) $empresa->uf);
        $ufDest = strtoupper((string) ($nfe->dest_uf ?: $ufEmit));

        $std = new stdClass();
        $std->cUF = UfCode::of($ufEmit);
        $std->cNF = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $std->natOp = $nfe->natureza_operacao;
        $std->mod = 55;
        $std->serie = $nfe->serie;
        $std->nNF = $nfe->numero;
        $std->dhEmi = now()->format('Y-m-d\TH:i:sP');
        $std->dhSaiEnt = null;
        $std->tpNF = $nfe->tipo_operacao;
        $std->idDest = $ufDest === $ufEmit ? 1 : 2; // 1=interna 2=interestadual
        $std->cMunFG = $empresa->cmun;
        $std->tpImp = 1;
        $std->tpEmis = 1;
        $std->cDV = null;
        $std->tpAmb = (int) $empresa->ambiente;
        $std->finNFe = $nfe->finalidade;
        $std->indFinal = $nfe->consumidor_final ? 1 : 0;
        $std->indPres = $nfe->presenca;
        $std->procEmi = 0;
        $std->verProc = 'EmissorNFe-1.0';
        $make->tagide($std);
    }

    private function buildEmit(Make $make, Empresa $empresa): void
    {
        $std = new stdClass();
        $std->xNome = $empresa->razao_social;
        $std->xFant = $empresa->nome_fantasia ?: null;
        $std->IE = preg_replace('/\D/', '', (string) $empresa->ie);
        $std->CRT = $empresa->crt;
        $std->CNPJ = preg_replace('/\D/', '', (string) $empresa->cnpj);
        $make->tagemit($std);

        $stdEnd = new stdClass();
        $stdEnd->xLgr = $empresa->logradouro;
        $stdEnd->nro = $empresa->numero ?: 'S/N';
        $stdEnd->xCpl = $empresa->complemento ?: null;
        $stdEnd->xBairro = $empresa->bairro;
        $stdEnd->cMun = $empresa->cmun;
        $stdEnd->xMun = $empresa->municipio;
        $stdEnd->UF = strtoupper((string) $empresa->uf);
        $stdEnd->CEP = preg_replace('/\D/', '', (string) $empresa->cep);
        $stdEnd->cPais = '1058';
        $stdEnd->xPais = 'BRASIL';
        $stdEnd->fone = $empresa->fone ? preg_replace('/\D/', '', (string) $empresa->fone) : null;
        $make->tagenderEmit($stdEnd);
    }

    private function buildDest(Make $make, Nfe $nfe, Empresa $empresa): void
    {
        $ambiente = (int) $empresa->ambiente;

        $std = new stdClass();
        // Em homologação o nome do destinatário é fixo por regra da SEFAZ.
        $std->xNome = $ambiente === 2
            ? 'NF-E EMITIDA EM AMBIENTE DE HOMOLOGACAO - SEM VALOR FISCAL'
            : $nfe->dest_nome;

        $doc = preg_replace('/\D/', '', (string) $nfe->dest_documento);
        switch ($nfe->dest_tipo_documento) {
            case 'cpf':
                $std->CPF = $doc;
                break;
            case 'idestrangeiro':
                $std->idEstrangeiro = $nfe->dest_documento;
                break;
            default:
                $std->CNPJ = $doc;
        }

        $std->indIEDest = $nfe->dest_indicador_ie;
        if ($nfe->dest_indicador_ie == 1 && $nfe->dest_ie) {
            $std->IE = preg_replace('/\D/', '', (string) $nfe->dest_ie);
        }
        $std->email = $nfe->dest_email ?: null;
        $make->tagdest($std);

        if ($nfe->dest_logradouro) {
            $stdEnd = new stdClass();
            $stdEnd->xLgr = $nfe->dest_logradouro;
            $stdEnd->nro = $nfe->dest_numero ?: 'S/N';
            $stdEnd->xCpl = $nfe->dest_complemento ?: null;
            $stdEnd->xBairro = $nfe->dest_bairro;
            $stdEnd->cMun = $nfe->dest_cmun;
            $stdEnd->xMun = $nfe->dest_municipio;
            $stdEnd->UF = strtoupper((string) $nfe->dest_uf);
            $stdEnd->CEP = preg_replace('/\D/', '', (string) $nfe->dest_cep);
            $stdEnd->cPais = '1058';
            $stdEnd->xPais = 'BRASIL';
            $stdEnd->fone = $nfe->dest_fone ? preg_replace('/\D/', '', (string) $nfe->dest_fone) : null;
            $make->tagenderDest($stdEnd);
        }
    }

    private function buildItems(Make $make, Nfe $nfe, Empresa $empresa): void
    {
        foreach ($nfe->items as $item) {
            $this->buildProduto($make, $item);
            $this->buildImposto($make, $item, (int) $empresa->crt);
        }
    }

    private function buildProduto(Make $make, NfeItem $item): void
    {
        $std = new stdClass();
        $std->item = $item->item;
        $std->cProd = $item->codigo;
        $std->cEAN = $item->ean ?: 'SEM GTIN';
        $std->xProd = $item->descricao;
        $std->NCM = $item->ncm;
        $std->CEST = $item->cest ?: null;
        $std->CFOP = $item->cfop;
        $std->uCom = $item->unidade;
        $std->qCom = number_format((float) $item->quantidade, 4, '.', '');
        $std->vUnCom = number_format((float) $item->valor_unitario, 6, '.', '');
        $std->vProd = number_format((float) $item->valor_total, 2, '.', '');
        $std->cEANTrib = $item->ean ?: 'SEM GTIN';
        $std->uTrib = $item->unidade;
        $std->qTrib = number_format((float) $item->quantidade, 4, '.', '');
        $std->vUnTrib = number_format((float) $item->valor_unitario, 6, '.', '');
        $std->indTot = 1;
        $make->tagprod($std);
    }

    private function buildImposto(Make $make, NfeItem $item, int $crt): void
    {
        $std = new stdClass();
        $std->item = $item->item;
        $make->tagimposto($std);

        if ($crt === 1 || $crt === 2) {
            $icms = new stdClass();
            $icms->item = $item->item;
            $icms->orig = $item->origem;
            $icms->CSOSN = $item->icms_csosn ?: '102';
            $make->tagICMSSN($icms);
        } else {
            $icms = new stdClass();
            $icms->item = $item->item;
            $icms->orig = $item->origem;
            $icms->CST = $item->icms_cst ?: '00';
            $icms->modBC = 3;
            $icms->vBC = number_format((float) $item->icms_base, 2, '.', '');
            $icms->pICMS = number_format((float) $item->icms_aliquota, 2, '.', '');
            $icms->vICMS = number_format((float) $item->icms_valor, 2, '.', '');
            $make->tagICMS($icms);
        }

        $pis = new stdClass();
        $pis->item = $item->item;
        $pis->CST = $item->pis_cst ?: '07';
        if (in_array($pis->CST, ['01', '02'], true)) {
            $pis->vBC = number_format((float) $item->valor_total, 2, '.', '');
            $pis->pPIS = number_format((float) $item->pis_aliquota, 4, '.', '');
            $pis->vPIS = number_format((float) $item->pis_valor, 2, '.', '');
        }
        $make->tagPIS($pis);

        $cofins = new stdClass();
        $cofins->item = $item->item;
        $cofins->CST = $item->cofins_cst ?: '07';
        if (in_array($cofins->CST, ['01', '02'], true)) {
            $cofins->vBC = number_format((float) $item->valor_total, 2, '.', '');
            $cofins->pCOFINS = number_format((float) $item->cofins_aliquota, 4, '.', '');
            $cofins->vCOFINS = number_format((float) $item->cofins_valor, 2, '.', '');
        }
        $make->tagCOFINS($cofins);
    }

    private function buildTotais(Make $make, Nfe $nfe): void
    {
        $vProd = (float) $nfe->items->sum('valor_total');
        $vICMS = (float) $nfe->items->sum('icms_valor');
        $vBC = (float) $nfe->items->sum('icms_base');
        $vPIS = (float) $nfe->items->sum('pis_valor');
        $vCOFINS = (float) $nfe->items->sum('cofins_valor');

        $std = new stdClass();
        $std->vBC = number_format($vBC, 2, '.', '');
        $std->vICMS = number_format($vICMS, 2, '.', '');
        $std->vICMSDeson = '0.00';
        $std->vFCP = '0.00';
        $std->vBCST = '0.00';
        $std->vST = '0.00';
        $std->vFCPST = '0.00';
        $std->vFCPSTRet = '0.00';
        $std->vProd = number_format($vProd, 2, '.', '');
        $std->vFrete = '0.00';
        $std->vSeg = '0.00';
        $std->vDesc = '0.00';
        $std->vII = '0.00';
        $std->vIPI = '0.00';
        $std->vIPIDevol = '0.00';
        $std->vPIS = number_format($vPIS, 2, '.', '');
        $std->vCOFINS = number_format($vCOFINS, 2, '.', '');
        $std->vOutro = '0.00';
        $std->vNF = number_format($vProd, 2, '.', '');
        $std->vTotTrib = '0.00';
        $make->tagICMSTot($std);
    }

    private function buildTransp(Make $make, Nfe $nfe): void
    {
        $std = new stdClass();
        $std->modFrete = $nfe->modalidade_frete;
        $make->tagtransp($std);
    }

    private function buildPagamento(Make $make, Nfe $nfe): void
    {
        $valor = (float) ($nfe->valor_pagamento ?: $nfe->items->sum('valor_total'));

        $pag = new stdClass();
        $pag->vTroco = null;
        $make->tagpag($pag);

        $detPag = new stdClass();
        $detPag->indPag = 0;
        $detPag->tPag = $nfe->forma_pagamento;
        $detPag->vPag = number_format($valor, 2, '.', '');
        $make->tagdetPag($detPag);
    }

    private function buildInfAdic(Make $make, Nfe $nfe): void
    {
        if (! $nfe->info_adicional) {
            return;
        }

        $std = new stdClass();
        $std->infCpl = $nfe->info_adicional;
        $make->taginfAdic($std);
    }
}
