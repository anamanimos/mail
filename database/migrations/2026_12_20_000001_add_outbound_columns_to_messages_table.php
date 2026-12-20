<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('direction', 16)->default('inbound')->after('address_id');
            $table->string('to_addr', 320)->nullable()->after('from_addr');
            $table->timestamp('sent_at')->nullable()->after('received_at');
            $table->string('provider_message_id', 128)->nullable()->after('message_id');

            $table->index(['address_id', 'direction', 'received_at'], 'messages_addr_dir_recv_idx');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_addr_dir_recv_idx');
            $table->dropColumn(['direction', 'to_addr', 'sent_at', 'provider_message_id']);
        });
    }
};
