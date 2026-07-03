<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNfeRequest;
use App\Models\Empresa;
use App\Models\Nfe;
use App\Services\Nfe\DanfeService;
use App\Services\Nfe\NfeAuthorizationService;
use App\Services\Nfe\NfeFactory;
use App\Services\Nfe\NfeQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NfeController extends Controller
{
    /**
     * GET /api/empresas/{empresa}/nfe
     */
    public function index(Request $request, Empresa $empresa): JsonResponse
    {
        $notas = $empresa->nfes()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return response()->json($notas);
    }

    /**
     * POST /api/empresas/{empresa}/nfe — cria rascunho.
     */
    public function store(StoreNfeRequest $request, Empresa $empresa, NfeFactory $factory): JsonResponse
    {
        $nfe = $factory->criarRascunho($empresa, $request->validated());

        return response()->json($nfe, Response::HTTP_CREATED);
    }

    /**
     * GET /api/empresas/{empresa}/nfe/{nfe}
     */
    public function show(Empresa $empresa, Nfe $nfe): JsonResponse
    {
        return response()->json($nfe->load(['items', 'events']));
    }

    /**
     * POST /api/empresas/{empresa}/nfe/{nfe}/emitir
     */
    public function emitir(Empresa $empresa, Nfe $nfe, NfeAuthorizationService $service): JsonResponse
    {
        $nfe = $service->authorize($nfe);

        return response()->json([
            'mensagem' => 'NF-e autorizada com sucesso.',
            'nfe' => $nfe->fresh('items'),
        ]);
    }

    /**
     * GET /api/empresas/{empresa}/nfe/{nfe}/consultar
     */
    public function consultar(Empresa $empresa, Nfe $nfe, NfeQueryService $service): JsonResponse
    {
        abort_unless($nfe->chave, Response::HTTP_UNPROCESSABLE_ENTITY, 'NF-e ainda não possui chave de acesso.');

        return response()->json($service->consultarChave($empresa, $nfe->chave));
    }

    /**
     * GET /api/empresas/{empresa}/nfe/{nfe}/danfe
     */
    public function danfe(Empresa $empresa, Nfe $nfe, DanfeService $service): Response
    {
        $pdf = $service->gerar($nfe);

        return response($pdf, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="danfe-'.$nfe->chave.'.pdf"',
        ]);
    }

    /**
     * GET /api/empresas/{empresa}/nfe/{nfe}/xml — XML autorizado (procNFe).
     */
    public function xml(Empresa $empresa, Nfe $nfe): Response
    {
        abort_unless($nfe->xml_protocolado, Response::HTTP_UNPROCESSABLE_ENTITY, 'XML autorizado indisponível.');

        return response($nfe->xml_protocolado, Response::HTTP_OK, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.$nfe->chave.'-procNFe.xml"',
        ]);
    }
}
