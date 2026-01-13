<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('route', 255);
            $table->string('method', 10);
            $table->string('key', 255);
            $table->string('request_hash', 64); // SHA256 hash of request body
            $table->integer('response_status');
            $table->longText('response_body');
            $table->json('response_headers')->nullable();
            $table->timestamp('created_at');
            $table->timestamp('expires_at');

            // Composite unique index: user + route + method + key
            $table->unique(['user_id', 'route', 'method', 'key'], 'idempotency_unique');

            // Index for cleanup queries
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
