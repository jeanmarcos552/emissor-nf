<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Nfe;
use App\Services\Nfe\NfeEventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventoController extends Controller
{
    /**
     * POST /api/empresas/{empresa}/nfe/{nfe}/cancelar — cancela a NF-e autorizada.
     */
    public function cancelar(Request $request, Empresa $empresa, Nfe $nfe, NfeEventService $service): JsonResponse
    {
        $data = $request->validate([
            'justificativa' => ['required', 'string', 'min:15', 'max:255'],
        ]);

        $event = $service->cancelar($nfe, $data['justificativa']);

        return response()->json([
            'mensagem' => 'NF-e cancelada.',
            'evento' => $event,
        ]);
    }

    /**
     * POST /api/empresas/{empresa}/nfe/{nfe}/cce — registra Carta de Correção Eletrônica.
     */
    public function cartaCorrecao(Request $request, Empresa $empresa, Nfe $nfe, NfeEventService $service): JsonResponse
    {
        $data = $request->validate([
            'correcao' => ['required', 'string', 'min:15', 'max:1000'],
            'sequencia' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $event = $service->cartaCorrecao($nfe, $data['correcao'], $data['sequencia'] ?? 1);

        return response()->json([
            'mensagem' => 'Carta de correção registrada.',
            'evento' => $event,
        ]);
    }
}
