<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name'); // snapshot of product name
            $table->decimal('unit_price', 15, 2); // unit price at time of sale
            $table->integer('quantity')->default(1);
            $table->decimal('discount', 15, 2)->default(0); // item discount absolute
            $table->decimal('tax', 15, 2)->default(0); // item tax absolute
            $table->decimal('line_total', 15, 2); // (unit_price * qty) - discount + tax
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['sale_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
