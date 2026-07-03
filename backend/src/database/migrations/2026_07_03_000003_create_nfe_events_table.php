<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfe_events', function (Blueprint $table) {
            $table->id();
            // Escopo multi-tenant (inclusive p/ inutilização, que não tem nfe_id)
            $table->foreignId('empresa_id')->nullable()->constrained('empresas')->cascadeOnDelete();
            // Inutilização não referencia uma NF-e existente
            $table->foreignId('nfe_id')->nullable()->constrained('nfes')->nullOnDelete();

            $table->string('tipo'); // cancelamento|cce|inutilizacao
            $table->unsignedSmallInteger('sequencia')->default(1);

            $table->char('chave', 44)->nullable();
            $table->string('protocolo_origem')->nullable(); // nProt da nota (p/ cancelamento)

            $table->text('justificativa')->nullable();      // cancelamento/inutilização
            $table->text('correcao')->nullable();           // carta de correção

            // Faixa de inutilização
            $table->unsignedInteger('numero_inicial')->nullable();
            $table->unsignedInteger('numero_final')->nullable();

            // Retorno SEFAZ
            $table->string('cstat')->nullable();
            $table->string('motivo')->nullable();
            $table->string('protocolo')->nullable();
            $table->longText('xml')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfe_events');
    }
};
