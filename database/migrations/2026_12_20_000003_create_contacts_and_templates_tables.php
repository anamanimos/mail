<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 100);
            $table->string('color', 20)->default('orange');
            $table->timestamps();

            $table->index(['user_id', 'name']);
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 320);
            $table->string('name', 150)->nullable();
            $table->string('organization', 150)->nullable();
            $table->string('position', 120)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'email']);
        });

        Schema::create('contact_contact_category', function (Blueprint $table) {
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->foreignId('contact_category_id')->constrained('contact_categories')->cascadeOnDelete();

            $table->primary(['contact_id', 'contact_category_id'], 'contact_cat_primary');
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 150);
            $table->string('subject', 512);
            $table->longText('body');
            $table->timestamps();

            $table->index(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('contact_contact_category');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('contact_categories');
    }
};
