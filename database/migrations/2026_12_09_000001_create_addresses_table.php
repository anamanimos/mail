<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('local_part', 64);
            $table->string('domain', 255);
            $table->string('label', 255)->nullable();
            $table->boolean('permanent')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['local_part', 'domain']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
