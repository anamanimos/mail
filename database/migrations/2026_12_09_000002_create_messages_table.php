<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('address_id')->constrained('addresses')->cascadeOnDelete();
            $table->char('idempotency_key', 64)->unique();
            $table->string('message_id', 512)->nullable();
            $table->string('from_addr', 320);
            $table->string('subject', 512)->nullable();
            $table->timestamp('received_at');
            $table->longText('text_body')->nullable();
            $table->longText('html_body')->nullable();
            $table->unsignedInteger('raw_size')->nullable();
            $table->boolean('is_read')->default(false);
            $table->string('detected_otp', 32)->nullable();
            $table->timestamps();

            $table->index(['address_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
