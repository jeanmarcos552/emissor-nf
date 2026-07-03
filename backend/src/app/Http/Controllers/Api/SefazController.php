<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\Nfe\SefazService;
use Illuminate\Http\JsonResponse;

class SefazController extends Controller
{
    /**
     * GET /api/empresas/{empresa}/sefaz/status
     * Testa a conexão mTLS (certificado da empresa) e se o ambiente está no ar.
     */
    public function status(Empresa $empresa, SefazService $service): JsonResponse
    {
        return response()->json($service->status($empresa));
    }
}
