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
        Schema::create('invoice_documents', function (Blueprint $table) {
            $table->id();
            
            // Foreign key to the invoice
            $table->foreignId('invoice_id')
                ->constrained('invoices')
                ->onDelete('cascade');
            
            // Document type (currently only 'pdf', but extensible)
            $table->string('type')->default('pdf');
            
            // Version number for versioned artifacts
            $table->unsignedInteger('version');
            
            // Storage information
            $table->string('disk');
            $table->string('path');
            
            // Checksum for integrity verification
            $table->string('sha256', 64);
            
            // Generation metadata
            $table->foreignId('generated_by')
                ->nullable()
                ->constrained('users')
                ->onDelete('set null');
            
            $table->timestamp('generated_at');
            
            // Timestamps
            $table->timestamps();
            
            // Unique constraint to prevent duplicate versions
            $table->unique(['invoice_id', 'type', 'version']);
            
            // Indexes for common queries
            $table->index(['invoice_id', 'type']);
            $table->index(['generated_by']);
            $table->index(['generated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_documents');
    }
};