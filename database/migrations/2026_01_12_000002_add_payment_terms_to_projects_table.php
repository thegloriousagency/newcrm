<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->decimal('contract_price', 15, 2)->nullable()->after('budget');
            $table->decimal('deposit_amount', 15, 2)->nullable()->after('contract_price');
            $table->integer('deposit_percentage')->nullable()->after('deposit_amount');
            $table->text('payment_terms')->nullable()->after('deposit_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['contract_price', 'deposit_amount', 'deposit_percentage', 'payment_terms']);
        });
    }
};
