<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('shopify_product_id');
            $table->string('title')->nullable();
            $table->string('handle')->nullable();
            $table->string('status', 64)->nullable();
            $table->string('vendor')->nullable();
            $table->string('product_type')->nullable();
            $table->text('tags')->nullable();
            $table->longText('body_html')->nullable();
            $table->json('variants_json')->nullable();
            $table->json('images_json')->nullable();
            $table->longText('full_json');
            $table->string('source_event', 64);
            $table->string('shopify_webhook_id')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'product_id', 'created_at']);
            $table->index(['store_id', 'created_at']);
            $table->index('shopify_product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_snapshots');
    }
};
