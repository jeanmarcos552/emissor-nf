<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\Nfe\CertificateManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CertificadoController extends Controller
{
    public function __construct(private readonly CertificateManager $certificates)
    {
    }

    /**
     * POST /api/empresas/{empresa}/certificado — upload do .pfx + senha.
     */
    public function store(Request $request, Empresa $empresa): JsonResponse
    {
        $this->authorize('update', $empresa);

        $request->validate([
            'certificado' => ['required', 'file', 'max:10240'], // até 10MB
            'senha' => ['required', 'string'],
        ], [], ['certificado' => 'arquivo do certificado']);

        // .pfx/.p12 muitas vezes não têm mime detectável; valida por extensão.
        $ext = strtolower($request->file('certificado')->getClientOriginalExtension());
        abort_unless(in_array($ext, ['pfx', 'p12'], true), 422, 'Envie um arquivo .pfx ou .p12.');

        $empresa = $this->certificates->store($empresa, $request->file('certificado'), $request->input('senha'));

        return response()->json([
            'mensagem' => 'Certificado cadastrado com sucesso.',
            'certificado' => $this->certificates->info($empresa),
        ]);
    }

    /**
     * GET /api/empresas/{empresa}/certificado — status/validade.
     */
    public function show(Empresa $empresa): JsonResponse
    {
        $this->authorize('view', $empresa);

        return response()->json($this->certificates->info($empresa));
    }

    /**
     * DELETE /api/empresas/{empresa}/certificado
     */
    public function destroy(Empresa $empresa): JsonResponse
    {
        $this->authorize('update', $empresa);
        $this->certificates->delete($empresa);

        return response()->json(['mensagem' => 'Certificado removido.']);
    }
}
