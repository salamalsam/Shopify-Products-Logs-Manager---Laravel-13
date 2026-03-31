<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('shopify_product_id');
            $table->string('title')->nullable();
            $table->string('handle')->nullable();
            $table->string('status', 64)->nullable();
            $table->json('current_payload')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['store_id', 'shopify_product_id']);
            $table->index(['store_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
