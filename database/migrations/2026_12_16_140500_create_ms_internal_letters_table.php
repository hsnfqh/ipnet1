<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ms_internal_letters')) {
            Schema::create('ms_internal_letters', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('bulan');
                $table->date('tanggal_surat');
                $table->string('tipe_surat', 50);
                $table->string('no_surat', 150);
                $table->text('keperluan_surat');
                $table->string('user_client', 255);
                $table->string('nama_request', 100);
                $table->string('file_path', 500)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_internal_letters');
    }
};
