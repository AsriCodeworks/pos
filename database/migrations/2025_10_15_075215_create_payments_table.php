<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who processed the payment
            $table->enum('method', ['cash', 'card', 'qr', 'bank_transfer', 'voucher', 'other']);
            $table->decimal('amount', 15, 2);
            $table->string('reference')->nullable(); // transaction reference (card/qr ref)
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['sale_id', 'method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
