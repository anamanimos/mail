<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mail_domains', function (Blueprint $table) {
            $table->string('resend_domain_id', 128)->nullable()->after('notes');
            $table->string('resend_status', 32)->nullable()->after('resend_domain_id');
            $table->timestamp('resend_synced_at')->nullable()->after('resend_status');
        });
    }

    public function down(): void
    {
        Schema::table('mail_domains', function (Blueprint $table) {
            $table->dropColumn(['resend_domain_id', 'resend_status', 'resend_synced_at']);
        });
    }
};
