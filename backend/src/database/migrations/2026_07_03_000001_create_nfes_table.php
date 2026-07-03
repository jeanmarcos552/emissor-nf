<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();

            // Identificação
            $table->unsignedInteger('numero');
            $table->unsignedSmallInteger('serie')->default(1);
            $table->unsignedSmallInteger('modelo')->default(55);
            $table->unsignedTinyInteger('ambiente')->default(2); // 1=prod 2=homolog
            $table->string('natureza_operacao')->default('Venda de mercadoria');
            $table->char('chave', 44)->nullable()->unique('nfes_chave_unique');

            // ide complementar
            $table->unsignedTinyInteger('finalidade')->default(1);      // 1=Normal
            $table->unsignedTinyInteger('tipo_operacao')->default(1);   // 0=Entrada 1=Saída
            $table->boolean('consumidor_final')->default(true);
            $table->unsignedTinyInteger('presenca')->default(1);        // 1=Presencial

            // Status do ciclo de vida
            $table->string('status')->default('rascunho');
            // rascunho|assinada|enviada|autorizada|rejeitada|cancelada|denegada|erro

            // Destinatário
            $table->string('dest_tipo_documento')->default('cnpj');     // cpf|cnpj|idestrangeiro
            $table->string('dest_documento')->nullable();
            $table->unsignedTinyInteger('dest_indicador_ie')->default(9); // 1=Contrib 2=Isento 9=Não contrib
            $table->string('dest_ie')->nullable();
            $table->string('dest_nome');
            $table->string('dest_email')->nullable();
            $table->string('dest_logradouro')->nullable();
            $table->string('dest_numero')->nullable();
            $table->string('dest_complemento')->nullable();
            $table->string('dest_bairro')->nullable();
            $table->string('dest_cmun')->nullable();       // código IBGE município
            $table->string('dest_municipio')->nullable();
            $table->char('dest_uf', 2)->nullable();
            $table->string('dest_cep')->nullable();
            $table->string('dest_fone')->nullable();

            // Transporte / pagamento (simplificado)
            $table->unsignedTinyInteger('modalidade_frete')->default(9); // 9=Sem frete
            $table->string('forma_pagamento')->default('01');            // 01=Dinheiro
            $table->decimal('valor_pagamento', 15, 2)->default(0);

            // Totais
            $table->decimal('valor_produtos', 15, 2)->default(0);
            $table->decimal('valor_total', 15, 2)->default(0);

            // Informações adicionais
            $table->text('info_adicional')->nullable();

            // Retorno SEFAZ
            $table->string('lote_recibo')->nullable();
            $table->string('protocolo')->nullable();
            $table->string('cstat')->nullable();
            $table->string('motivo')->nullable();
            $table->timestamp('data_autorizacao')->nullable();

            // Artefatos XML/PDF
            $table->longText('xml_assinado')->nullable();
            $table->longText('xml_protocolado')->nullable();
            $table->string('danfe_path')->nullable();

            $table->timestamps();

            // Numeração é única por empresa/série/ambiente
            $table->unique(['empresa_id', 'modelo', 'serie', 'numero', 'ambiente']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfes');
    }
};
