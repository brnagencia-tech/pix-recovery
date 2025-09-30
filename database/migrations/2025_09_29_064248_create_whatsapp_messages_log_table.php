<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('whatsapp_messages_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->nullable()->constrained('cart_recovery_jobs')->nullOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->string('to_phone', 20);
            $table->string('message_type');
            $table->json('payload');
            $table->json('meta_response')->nullable();
            $table->string('status')->default('sent');
            $table->timestamps();

            $table->index(['client_id', 'created_at']);
            $table->index(['cart_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages_log');
    }
};
