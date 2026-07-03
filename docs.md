# Plano: Emissor de NF-e Direto com a SEFAZ (sem intermediador)

> Objetivo: emitir Nota Fiscal Eletrônica (NF-e, modelo 55) integrando diretamente com os webservices da SEFAZ, sem depender de plataformas pagas (Focus NFe, NFe.io, Bling, etc.).
> Stack sugerida: Laravel/PHP, aproveitando SoapClient nativo + OpenSSL.

---

## 0. Contexto regulatório (atualizado 2026)

- Layout base: **NF-e versão 4.00**, dentro do Manual de Orientação do Contribuinte (MOC) v7.0.
- Manual oficial atualizado até a **NT 2024.003 v.1.10** (publicada em 11/05/2026).
- Notas técnicas em andamento (**NT 2026.002, 2026.003, 2026.004**) alteram o leiaute da NF-e/NFC-e para incluir campos e regras de validação da **Reforma Tributária do Consumo** (IBS, CBS, IS — Split Payment).
- Recomendação: já desenhar o XML pensando nos novos grupos tributários que estão entrando em vigor em 2026.

---

## 1. Pré-requisitos cadastrais (fora do código)

- [ ] CNPJ ativo
- [ ] Inscrição Estadual ativa
- [ ] Credenciamento como emissor de NF-e na SEFAZ do estado (verificar se é automático ou exige solicitação)
- [ ] Certificado digital ICP-Brasil e-CNPJ **modelo A1** (arquivo `.pfx`) — mais fácil de automatizar em servidor que A3 (token físico)
- [ ] Confirmar endpoint/webservice do estado (alguns usam SEFAZ própria, outros usam SVAN/SVRS como SEFAZ virtual)

---

## 2. Camada de geração do XML

Montar o XML seguindo os grupos principais do layout 4.00:

| Grupo | Conteúdo |
|---|---|
| `infNFe` | Identificação geral + versão do layout |
| `ide` | Dados de identificação da nota (série, número, natureza da operação, chave de acesso) |
| `emit` | Dados do emitente |
| `dest` | Dados do destinatário |
| `det` | Itens/produtos (um bloco por item) |
| `total` | Totais de valores e tributos |
| `transp` | Dados de transporte |
| `pag` | Formas de pagamento |
| `infAdic` | Informações adicionais |

- Chave de acesso: 44 dígitos, com dígito verificador em módulo 11.
- Atenção aos novos campos de IBS/CBS/IS conforme NTs 2026.

---

## 3. Assinatura digital do XML

- Padrão **XML-DSig**.
- Extrair chave privada + certificado do `.pfx` via `openssl_pkcs12_read` (PHP).
- Canonicalização **C14N**.
- Assinatura em **SHA-256**.
- Pode ser feito só com OpenSSL nativo, sem lib paga.

---

## 4. Comunicação com os webservices da SEFAZ

Autenticação via **mTLS** (certificado cliente na conexão HTTPS) — em PHP, `SoapClient` com `stream_context` (`local_cert`, `passphrase`).

Serviços principais:

| Webservice | Função |
|---|---|
| `NFeStatusServico` | Testar se o ambiente está no ar |
| `NFeAutorizacao` | Enviar XML para autorização |
| `NFeRetAutorizacao` | Consultar retorno (processamento assíncrono) |
| `NFeConsultaProtocolo` | Consultar situação de uma nota já enviada |
| `NFeInutilizacao` | Inutilizar numeração |
| `NFeRecepcaoEvento` | Cancelamento, Carta de Correção (CC-e), manifestação do destinatário |
| `NFeDistribuicaoDFe` | Distribuição de documentos fiscais eletrônicos |

- Sempre testar primeiro em **ambiente de homologação** antes de produção.
- Cada estado tem endpoint próprio (verificar se usa SEFAZ própria ou SVAN/SVRS).

---

## 5. Pós-autorização

- `cStat = 100` → nota autorizada.
- Anexar protocolo de autorização ao XML final (`procNFe`).
- Gerar o **DANFE** (PDF com código de barras Code128 da chave de acesso) — etapa apenas de formatação, não passa pela SEFAZ.

---

## 6. Contingência (obrigatório por lei)

Ter plano B para quedas de sistema/internet:
- **EPEC** (Evento Prévio de Emissão em Contingência)
- **SVC-AN** / **SVC-RS** (SEFAZ Virtual de Contingência)

---

## 7. Ordem sugerida de implementação

1. Ambiente de homologação + certificado A1 configurado
2. Chamada simples ao `NFeStatusServico` (validar conexão mTLS)
3. Geração do XML de uma nota simples (sem tributos complexos)
4. Assinatura digital do XML
5. Envio via `NFeAutorizacao` + consulta via `NFeRetAutorizacao`
6. Geração do DANFE
7. Eventos: cancelamento e carta de correção
8. Contingência (EPEC)
9. Testes com regras de tributação reais do seu ramo de atuação
10. Migração para produção

---

## Referências

- Portal Nacional da NF-e: https://www.nfe.fazenda.gov.br
- Portal SVRS (documentos e notas técnicas): https://dfe-portal.svrs.rs.gov.br/NFe/Documentos
- Manual de Orientação ao Contribuinte (MOC v7.0): consultar portal da SEFAZ do seu estado
