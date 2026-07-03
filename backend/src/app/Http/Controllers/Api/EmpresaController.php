<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\Nfe\CnpjLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class EmpresaController extends Controller
{
    /**
     * GET /api/cnpj/{cnpj} — consulta dados cadastrais (pré-preenchimento).
     */
    public function buscarCnpj(string $cnpj, CnpjLookupService $lookup): JsonResponse
    {
        return response()->json($lookup->buscar($cnpj));
    }

    /**
     * GET /api/empresas — lista as empresas (CNPJs) da conta.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->empresas()->latest()->get()
        );
    }

    /**
     * POST /api/empresas — cadastra um CNPJ para a conta.
     *
     * Se razão social/endereço não vierem no corpo, tenta preencher via BrasilAPI.
     */
    public function store(Request $request, CnpjLookupService $lookup): JsonResponse
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'cnpj' => [
                'required', 'string',
                Rule::unique('empresas', 'cnpj')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'ie' => ['nullable', 'string', 'max:20'],
            'crt' => ['nullable', 'integer', 'in:1,2,3'],
            'ambiente' => ['nullable', 'integer', 'in:1,2'],
            'serie_padrao' => ['nullable', 'integer', 'min:1'],
            // Overrides opcionais do cadastro
            'razao_social' => ['nullable', 'string', 'max:120'],
            'nome_fantasia' => ['nullable', 'string', 'max:120'],
            'logradouro' => ['nullable', 'string', 'max:120'],
            'numero' => ['nullable', 'string', 'max:60'],
            'complemento' => ['nullable', 'string', 'max:60'],
            'bairro' => ['nullable', 'string', 'max:60'],
            'municipio' => ['nullable', 'string', 'max:60'],
            'uf' => ['nullable', 'string', 'size:2'],
            'cmun' => ['nullable', 'string', 'max:7'],
            'cep' => ['nullable', 'string', 'max:9'],
            'fone' => ['nullable', 'string', 'max:14'],
            'csc' => ['nullable', 'string', 'max:60'],
            'csc_id' => ['nullable', 'string', 'max:10'],
        ]);

        $cnpj = preg_replace('/\D/', '', $data['cnpj']);

        // Preenche o que faltar consultando a Receita (BrasilAPI)
        $consulta = [];
        if (empty($data['razao_social']) || empty($data['logradouro']) || empty($data['cmun'])) {
            $consulta = $lookup->buscar($cnpj);
        }

        $merge = fn (string $k) => $data[$k] ?? ($consulta[$k] ?? null);

        $empresa = $request->user()->empresas()->create([
            'cnpj' => $cnpj,
            'razao_social' => $merge('razao_social') ?? 'EMPRESA '.$cnpj,
            'nome_fantasia' => $merge('nome_fantasia'),
            'ie' => $data['ie'] ?? null,
            'crt' => $data['crt'] ?? 1,
            'situacao_cadastral' => $consulta['situacao_cadastral'] ?? null,
            'ambiente' => $data['ambiente'] ?? (int) config('nfe.ambiente', 2),
            'serie_padrao' => $data['serie_padrao'] ?? 1,
            'logradouro' => $merge('logradouro'),
            'numero' => $merge('numero') ?? 'S/N',
            'complemento' => $merge('complemento'),
            'bairro' => $merge('bairro'),
            'municipio' => $merge('municipio'),
            'uf' => $merge('uf'),
            'cmun' => $merge('cmun'),
            'cep' => $merge('cep'),
            'fone' => $merge('fone'),
            'csc' => $data['csc'] ?? null,
            'csc_id' => $data['csc_id'] ?? null,
        ]);

        return response()->json($empresa, Response::HTTP_CREATED);
    }

    /**
     * GET /api/empresas/{empresa}
     */
    public function show(Empresa $empresa): JsonResponse
    {
        $this->authorize('view', $empresa);

        return response()->json($empresa->loadCount('nfes'));
    }

    /**
     * PUT /api/empresas/{empresa} — atualiza dados fiscais/endereço.
     */
    public function update(Request $request, Empresa $empresa): JsonResponse
    {
        $this->authorize('update', $empresa);

        $data = $request->validate([
            'razao_social' => ['sometimes', 'string', 'max:120'],
            'nome_fantasia' => ['nullable', 'string', 'max:120'],
            'ie' => ['nullable', 'string', 'max:20'],
            'crt' => ['sometimes', 'integer', 'in:1,2,3'],
            'ambiente' => ['sometimes', 'integer', 'in:1,2'],
            'serie_padrao' => ['sometimes', 'integer', 'min:1'],
            'logradouro' => ['nullable', 'string', 'max:120'],
            'numero' => ['nullable', 'string', 'max:60'],
            'complemento' => ['nullable', 'string', 'max:60'],
            'bairro' => ['nullable', 'string', 'max:60'],
            'municipio' => ['nullable', 'string', 'max:60'],
            'uf' => ['nullable', 'string', 'size:2'],
            'cmun' => ['nullable', 'string', 'max:7'],
            'cep' => ['nullable', 'string', 'max:9'],
            'fone' => ['nullable', 'string', 'max:14'],
            'csc' => ['nullable', 'string', 'max:60'],
            'csc_id' => ['nullable', 'string', 'max:10'],
        ]);

        $empresa->update($data);

        return response()->json($empresa);
    }

    /**
     * DELETE /api/empresas/{empresa}
     */
    public function destroy(Empresa $empresa): JsonResponse
    {
        $this->authorize('delete', $empresa);
        $empresa->delete();

        return response()->json(['mensagem' => 'Empresa removida.']);
    }
}
