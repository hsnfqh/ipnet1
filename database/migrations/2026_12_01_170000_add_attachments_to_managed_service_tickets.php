<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('managed_service_tickets')) {
            Schema::table('managed_service_tickets', function (Blueprint $table) {
                if (!Schema::hasColumn('managed_service_tickets', 'attachments')) {
                    $table->longText('attachments')->nullable()->after('attachment_path');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('managed_service_tickets') && Schema::hasColumn('managed_service_tickets', 'attachments')) {
            Schema::table('managed_service_tickets', function (Blueprint $table) {
                $table->dropColumn('attachments');
            });
        }
    }
};
