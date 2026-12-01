<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla 'api_clients' para aplicaciones consumidoras autenticadas por API Key (Proyecto 4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_clients', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('key_prefix', 16);
            $table->string('key_hash', 64)->unique();
            $table->enum('estado', ['activa', 'inactiva'])->default('activa');
            $table->unsignedBigInteger('solicitudes_totales')->default(0);
            $table->timestamp('ultimo_uso_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_clients');
    }
};
