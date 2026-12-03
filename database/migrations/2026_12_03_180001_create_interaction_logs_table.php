<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro de cada interacción con la API (auditoría).
     */
    public function up(): void
    {
        Schema::create('interaction_logs', function (Blueprint $table) {
            $table->id();
            // Nulo cuando la petición no está autenticada (login, 401...).
            // Si se borra el usuario, el registro se conserva sin usuario.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('service', 100);          // nombre de la ruta, p. ej. "gifs.search"
            $table->string('method', 10);
            $table->string('path');
            $table->json('request_body')->nullable();
            $table->json('response_body')->nullable();
            $table->unsignedSmallInteger('http_status');
            $table->string('ip', 45);                // 45 caracteres: alcanza para IPv6
            $table->timestamp('created_at')->useCurrent();

            // Consultas típicas de auditoría: por usuario, por servicio y por fecha.
            $table->index('user_id');
            $table->index('service');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interaction_logs');
    }
};
