<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_stocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('channel_name', 32);
            $table->string('channel_product_id')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->string('last_sync_status', 32)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'channel_name']);
            $table->index('channel_product_id');
            $table->index('synced_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_stocks');
    }
};
