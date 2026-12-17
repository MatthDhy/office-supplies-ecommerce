<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('order_code', 50)->nullable()->index();
            $table->string('sepay_id', 100)->nullable()->index();
            $table->string('transaction_id', 120)->nullable();
            $table->string('transfer_type', 20)->default('in');
            $table->unsignedBigInteger('amount')->default(0);
            $table->unsignedBigInteger('expected_amount')->nullable();
            $table->string('account_number', 50)->nullable();
            $table->text('content')->nullable();
            $table->string('status', 40)->index();
            $table->string('note', 255)->nullable();
            $table->longText('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};
