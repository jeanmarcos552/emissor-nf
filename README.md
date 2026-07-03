# Emissor de NF-e (modelo 55) — SaaS multi-tenant, integração direta com a SEFAZ

Plataforma de emissão de Nota Fiscal Eletrônica que fala **direto com os
webservices da SEFAZ** (sem intermediador pago), seguindo o [plano](docs.md).
Multi-tenant: cada conta gerencia **quantos CNPJs quiser** e emite por cada um.

Backend em **Laravel 12 / PHP 8.3** (Docker) com **[sped-nfe](https://github.com/nfephp-org/sped-nfe)**
(XML 4.00, assinatura XML-DSig, mTLS). Frontend em **Flutter**.

**Fluxo:** criar conta → login → buscar CNPJ → cadastrar empresa → upload do
certificado A1 → emitir nota.

```
emissos/
├── docs.md            # plano regulatório/técnico
├── backend/           # API Laravel + sped-nfe (Docker)
└── frontend/          # app Flutter (scaffold)
```

---

## 1. Backend

### Subir
```bash
cd backend
export UID=$(id -u) GID=$(id -g)
docker compose up -d --build
docker compose exec app php artisan migrate --force
```
API em **http://localhost:8080** (mude com `APP_PORT`). MySQL 8 sobe no serviço `db`.

> `SESSION/CACHE/QUEUE` usam o banco; `.env` já vem apontando para o MySQL do compose.
> O `.env` traz um bloco `NFE_*` de **defaults globais** (ambiente/série/schema).
> Os dados de emitente e o certificado agora são **por empresa**, via API — não
> ficam mais no `.env`.

### Autenticação
Token **Bearer (Sanctum)**. Registre-se, guarde o `token` e mande em todas as
chamadas: `Authorization: Bearer <token>`.

### Endpoints
| Método | Rota | Descrição |
|---|---|---|
| POST | `/api/auth/register` | Cria conta, devolve token |
| POST | `/api/auth/login` | Login, devolve token |
| GET | `/api/auth/me` | Usuário logado |
| POST | `/api/auth/logout` | Revoga o token |
| GET | `/api/cnpj/{cnpj}` | Consulta dados do CNPJ (BrasilAPI) |
| GET/POST | `/api/empresas` | Lista / cadastra empresa (CNPJ) |
| GET/PUT/DELETE | `/api/empresas/{e}` | Detalha / edita / remove empresa |
| POST | `/api/empresas/{e}/certificado` | **Upload do .pfx** (multipart: `certificado`, `senha`) |
| GET/DELETE | `/api/empresas/{e}/certificado` | Status / remove certificado |
| GET | `/api/empresas/{e}/sefaz/status` | Testa mTLS + ambiente (NFeStatusServico) |
| GET/POST | `/api/empresas/{e}/nfe` | Lista / cria rascunho |
| GET | `/api/empresas/{e}/nfe/{n}` | Detalhe (itens + eventos) |
| POST | `/api/empresas/{e}/nfe/{n}/emitir` | Assina + autoriza na SEFAZ |
| GET | `/api/empresas/{e}/nfe/{n}/consultar` | Consulta situação |
| GET | `/api/empresas/{e}/nfe/{n}/danfe` | PDF do DANFE |
| GET | `/api/empresas/{e}/nfe/{n}/xml` | XML autorizado (procNFe) |
| POST | `/api/empresas/{e}/nfe/{n}/cancelar` | Cancelamento |
| POST | `/api/empresas/{e}/nfe/{n}/cce` | Carta de Correção |
| GET | `/api/empresas/{e}/distribuicao` | NFeDistribuicaoDFe (por NSU) |
| POST | `/api/empresas/{e}/inutilizacao` | Inutiliza faixa de numeração |

Isolamento multi-tenant garantido: token ausente → **401**; acessar empresa de
outra conta → **403** (middleware `empresa.owner` + `scopeBindings`).

### Exemplo — do zero à emissão
```bash
B=http://localhost:8080/api

# 1) conta
TOKEN=$(curl -s -X POST $B/auth/register -H 'Content-Type: application/json' \
  -d '{"name":"Eu","email":"eu@x.com","password":"senha123","password_confirmation":"senha123"}' \
  | python3 -c "import sys,json;print(json.load(sys.stdin)['token'])")
H="-H \"Authorization: Bearer $TOKEN\""

# 2) empresa (dados extras vêm da BrasilAPI automaticamente)
curl -s -X POST $B/empresas -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"cnpj":"11222333000181","ie":"111111111111","crt":1,"ambiente":2}'

# 3) certificado A1 (multipart)
curl -X POST $B/empresas/1/certificado -H "Authorization: Bearer $TOKEN" \
  -F "certificado=@/caminho/empresa.pfx" -F "senha=SUA_SENHA"

# 4) status da SEFAZ (valida o mTLS)
curl -s $B/empresas/1/sefaz/status -H "Authorization: Bearer $TOKEN"

# 5) rascunho + emissão
curl -s -X POST $B/empresas/1/nfe -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"destinatario":{"nome":"CLIENTE","tipo_documento":"cnpj","documento":"11444777000161","indicador_ie":9},"itens":[{"codigo":"P1","descricao":"PRODUTO","ncm":"61091000","cfop":"5102","quantidade":2,"valor_unitario":50}]}'
curl -s -X POST $B/empresas/1/nfe/1/emitir -H "Authorization: Bearer $TOKEN"
```

### Arquitetura
- **Multi-tenant:** `User` → `Empresa` (N CNPJs) → `Nfe`. Certificado por empresa,
  senha criptografada no banco (cast `encrypted`), `.pfx` em `storage/app/certs`.
- **Núcleo fiscal** (`app/Services/Nfe/`): `CnpjLookupService` (BrasilAPI),
  `CertificateManager`, `SpedToolsFactory`, `NfeXmlBuilder`,
  `NfeAuthorizationService`, `SefazService`, `NfeQueryService`, `NfeEventService`,
  `InutilizacaoService`, `DistribuicaoService`, `DanfeService`.

---

## 2. Frontend (Flutter)

Scaffold em `frontend/` com o fluxo completo: **login/registro → lista de empresas
→ adicionar CNPJ (busca automática) → upload de certificado → status/notas**.
O SDK do Flutter **ainda não foi instalado** neste ambiente.

```bash
cd frontend
flutter pub get
flutter run --dart-define=API_BASE_URL=http://localhost:8080/api
# emulador Android: use http://10.0.2.2:8080/api
```

---

## 3. Status / próximos passos

**Validado via HTTP:** registro/login (Sanctum), isolamento por conta (401/403),
busca de CNPJ real (BrasilAPI), cadastro de empresa, criação de rascunho,
numeração por empresa, montagem do **XML 4.00 (XSD válido, chave com DV mód-11)**,
e validação do upload de certificado (`.pfx` inválido → 422).

**Pendente (precisa de um certificado A1 real):** assinatura, comunicação com a
SEFAZ (status/autorização/eventos) e DANFE.

**Roadmap** (ver `docs.md`): tributação complexa (ICMS-ST, IPI, DIFAL),
contingência (EPEC/SVC), grupos **IBS/CBS/IS** da Reforma, e endurecimento de
segurança para produção (rate limit, verificação de e-mail, política de senha).
