<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\Nfe\DistribuicaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DistribuicaoController extends Controller
{
    /**
     * GET /api/empresas/{empresa}/distribuicao?ult_nsu=0 — DF-e a partir do último NSU.
     */
    public function index(Request $request, Empresa $empresa, DistribuicaoService $service): JsonResponse
    {
        $data = $request->validate([
            'ult_nsu' => ['nullable', 'integer', 'min:0'],
        ]);

        return response()->json($service->porUltimoNSU($empresa, (int) ($data['ult_nsu'] ?? 0)));
    }
}
