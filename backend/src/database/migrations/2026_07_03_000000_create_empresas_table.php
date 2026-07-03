<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            // Identificação fiscal
            $table->char('cnpj', 14);
            $table->string('razao_social');
            $table->string('nome_fantasia')->nullable();
            $table->string('ie')->nullable();               // Inscrição Estadual
            $table->string('im')->nullable();               // Inscrição Municipal
            $table->unsignedTinyInteger('crt')->default(1); // 1=Simples 2=SN excesso 3=Normal
            $table->string('situacao_cadastral')->nullable();

            // Endereço do emitente
            $table->string('logradouro')->nullable();
            $table->string('numero')->default('S/N');
            $table->string('complemento')->nullable();
            $table->string('bairro')->nullable();
            $table->string('cmun')->nullable();             // código IBGE do município
            $table->string('municipio')->nullable();
            $table->char('uf', 2)->nullable();
            $table->string('cep')->nullable();
            $table->string('fone')->nullable();

            // Parâmetros de emissão
            $table->unsignedTinyInteger('ambiente')->default(2); // 1=prod 2=homolog
            $table->unsignedSmallInteger('serie_padrao')->default(1);
            $table->string('csc')->nullable();
            $table->string('csc_id')->nullable();

            // Certificado A1 (senha criptografada; arquivo no storage)
            $table->string('cert_path')->nullable();
            $table->text('cert_password')->nullable();      // Crypt::encryptString
            $table->string('cert_titular')->nullable();
            $table->string('cert_cnpj')->nullable();
            $table->timestamp('cert_valid_from')->nullable();
            $table->timestamp('cert_valid_to')->nullable();
            $table->timestamp('cert_uploaded_at')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'cnpj']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
