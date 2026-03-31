<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('snapshot_id')->constrained('product_snapshots')->cascadeOnDelete();
            $table->string('field_path', 512);
            $table->longText('old_value')->nullable();
            $table->longText('new_value')->nullable();
            $table->string('change_type', 32);
            $table->timestamp('changed_at');
            $table->foreignId('rollback_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_rollback')->default(false);
            $table->timestamps();

            $table->index(['store_id', 'product_id', 'changed_at']);
            $table->index(['store_id', 'changed_at']);
            $table->index('field_path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_activity_logs');
    }
};
