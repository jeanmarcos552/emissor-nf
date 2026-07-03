<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nfe_id')->constrained('nfes')->cascadeOnDelete();
            $table->unsignedInteger('item'); // nItem sequencial dentro da nota

            // Produto
            $table->string('codigo');                 // cProd
            $table->string('ean')->default('SEM GTIN'); // cEAN
            $table->string('descricao');
            $table->char('ncm', 8);
            $table->string('cest')->nullable();
            $table->string('cfop', 4);
            $table->string('unidade')->default('UN');
            $table->decimal('quantidade', 15, 4)->default(1);
            $table->decimal('valor_unitario', 15, 6)->default(0);
            $table->decimal('valor_total', 15, 2)->default(0);
            $table->unsignedTinyInteger('origem')->default(0); // 0=Nacional

            // ICMS — regime normal (CST) OU Simples Nacional (CSOSN)
            $table->string('icms_cst')->nullable();
            $table->string('icms_csosn')->nullable()->default('102');
            $table->decimal('icms_base', 15, 2)->default(0);
            $table->decimal('icms_aliquota', 5, 2)->default(0);
            $table->decimal('icms_valor', 15, 2)->default(0);

            // PIS/COFINS (simplificado)
            $table->string('pis_cst')->default('07');    // 07=Isenta
            $table->decimal('pis_aliquota', 7, 4)->default(0);
            $table->decimal('pis_valor', 15, 2)->default(0);
            $table->string('cofins_cst')->default('07');
            $table->decimal('cofins_aliquota', 7, 4)->default(0);
            $table->decimal('cofins_valor', 15, 2)->default(0);

            $table->timestamps();

            $table->unique(['nfe_id', 'item']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfe_items');
    }
};
