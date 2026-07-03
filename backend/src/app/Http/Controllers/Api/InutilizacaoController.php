<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\Nfe\InutilizacaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InutilizacaoController extends Controller
{
    /**
     * POST /api/empresas/{empresa}/inutilizacao — inutiliza uma faixa de numeração.
     */
    public function store(Request $request, Empresa $empresa, InutilizacaoService $service): JsonResponse
    {
        $data = $request->validate([
            'serie' => ['required', 'integer', 'min:0'],
            'numero_inicial' => ['required', 'integer', 'min:1'],
            'numero_final' => ['required', 'integer', 'gte:numero_inicial'],
            'justificativa' => ['required', 'string', 'min:15', 'max:255'],
            'ano' => ['nullable', 'integer'],
        ]);

        $event = $service->inutilizar(
            $empresa,
            $data['serie'],
            $data['numero_inicial'],
            $data['numero_final'],
            $data['justificativa'],
            $data['ano'] ?? null,
        );

        return response()->json([
            'mensagem' => 'Faixa de numeração inutilizada.',
            'evento' => $event,
        ]);
    }
}
