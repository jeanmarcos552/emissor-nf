<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CertificadoController;
use App\Http\Controllers\Api\DistribuicaoController;
use App\Http\Controllers\Api\EmpresaController;
use App\Http\Controllers\Api\EventoController;
use App\Http\Controllers\Api\InutilizacaoController;
use App\Http\Controllers\Api\NfeController;
use App\Http\Controllers\Api\SefazController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API do Emissor de NF-e (multi-tenant)
|--------------------------------------------------------------------------
| Fluxo: registro -> login -> buscar CNPJ -> cadastrar empresa ->
| upload de certificado -> emitir nota. Tudo escopado por conta/empresa.
*/

// Público
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Autenticado (token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // Busca de CNPJ (pré-preenchimento)
    Route::get('cnpj/{cnpj}', [EmpresaController::class, 'buscarCnpj']);

    // Empresas da conta
    Route::get('empresas', [EmpresaController::class, 'index']);
    Route::post('empresas', [EmpresaController::class, 'store']);

    // Recursos de uma empresa específica (checagem de dono via middleware)
    Route::middleware('empresa.owner')->group(function () {
        Route::get('empresas/{empresa}', [EmpresaController::class, 'show']);
        Route::put('empresas/{empresa}', [EmpresaController::class, 'update']);
        Route::delete('empresas/{empresa}', [EmpresaController::class, 'destroy']);

        // Certificado A1
        Route::post('empresas/{empresa}/certificado', [CertificadoController::class, 'store']);
        Route::get('empresas/{empresa}/certificado', [CertificadoController::class, 'show']);
        Route::delete('empresas/{empresa}/certificado', [CertificadoController::class, 'destroy']);

        // Infraestrutura SEFAZ por empresa
        Route::get('empresas/{empresa}/sefaz/status', [SefazController::class, 'status']);
        Route::get('empresas/{empresa}/distribuicao', [DistribuicaoController::class, 'index']);
        Route::post('empresas/{empresa}/inutilizacao', [InutilizacaoController::class, 'store']);

        // NF-e — scopeBindings garante que {nfe} pertence a {empresa}
        Route::scopeBindings()->group(function () {
            Route::get('empresas/{empresa}/nfe', [NfeController::class, 'index']);
            Route::post('empresas/{empresa}/nfe', [NfeController::class, 'store']);
            Route::get('empresas/{empresa}/nfe/{nfe}', [NfeController::class, 'show']);
            Route::post('empresas/{empresa}/nfe/{nfe}/emitir', [NfeController::class, 'emitir']);
            Route::get('empresas/{empresa}/nfe/{nfe}/consultar', [NfeController::class, 'consultar']);
            Route::get('empresas/{empresa}/nfe/{nfe}/danfe', [NfeController::class, 'danfe']);
            Route::get('empresas/{empresa}/nfe/{nfe}/xml', [NfeController::class, 'xml']);
            Route::post('empresas/{empresa}/nfe/{nfe}/cancelar', [EventoController::class, 'cancelar']);
            Route::post('empresas/{empresa}/nfe/{nfe}/cce', [EventoController::class, 'cartaCorrecao']);
        });
    });
});
