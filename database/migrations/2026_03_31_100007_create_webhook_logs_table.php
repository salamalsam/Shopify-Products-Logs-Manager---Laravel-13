<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('topic', 128);
            $table->string('shopify_webhook_id')->nullable();
            $table->longText('payload')->nullable();
            $table->string('status', 32);
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'created_at']);
            $table->index('status');
            $table->index('topic');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
    }
};
