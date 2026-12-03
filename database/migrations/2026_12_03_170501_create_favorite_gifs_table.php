<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * GIFs favoritos de cada usuario.
     */
    public function up(): void
    {
        Schema::create('favorite_gifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('gif_id', 64);   // ID de GIPHY (alfanumérico)
            $table->string('alias', 100);
            $table->timestamps();

            // Un usuario no puede guardar dos veces el mismo GIF. La base de datos
            // lo garantiza incluso ante dos requests simultáneos.
            $table->unique(['user_id', 'gif_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favorite_gifs');
    }
};
