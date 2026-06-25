<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_ref', 191)->unique();
            $table->string('channel', 32);
            $table->string('external_order_id', 150);
            $table->string('customer_name')->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 32)->index();
            $table->timestamp('ordered_at')->index();
            $table->timestamp('processed_at')->nullable();
            $table->string('raw_payload_checksum', 64);
            $table->timestamps();

            $table->unique(['channel', 'external_order_id']);
            $table->index(['channel', 'ordered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
