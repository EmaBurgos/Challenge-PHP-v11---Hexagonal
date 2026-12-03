<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interaction_logs', function (Blueprint $table) {
            $table->id();
            // nullable: el login y los 401 no tienen usuario autenticado.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('service', 100);
            $table->string('method', 10);
            $table->string('path');
            $table->json('request_body')->nullable();
            $table->json('response_body')->nullable();
            $table->unsignedSmallInteger('http_status');
            $table->string('ip', 45);
            $table->timestamp('created_at')->useCurrent();

            $table->index('user_id');
            $table->index('service');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interaction_logs');
    }
};
