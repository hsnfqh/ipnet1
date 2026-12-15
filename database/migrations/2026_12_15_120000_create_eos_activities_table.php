<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('eos_activities')) {
            Schema::create('eos_activities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->date('tanggal');
                $table->string('start_time', 10)->nullable();
                $table->string('finish_time', 10)->nullable();
                $table->string('activity');
                $table->json('identitas')->nullable();
                $table->json('rincian')->nullable();
                $table->json('evidence')->nullable();
                $table->text('notes')->nullable();
                $table->longText('signature')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('eos_activities');
    }
};
