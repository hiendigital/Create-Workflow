<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_code', 100)->unique(); // e.g. "NAP12345"
            $table->decimal('amount', 15, 2);
            $table->string('status', 50)->default('pending'); // pending|completed|failed
            $table->string('payment_gateway', 50)->default('sepay');
            $table->text('raw_response')->nullable(); // webhook payload log
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
