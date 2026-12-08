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
        if (!Schema::hasTable('project_boq_items')) {
            Schema::create('project_boq_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
                $table->string('item_no', 50)->nullable();
                $table->string('brand', 150)->nullable();
                $table->string('item', 255);
                $table->text('description')->nullable();
                $table->decimal('qty', 12, 2)->default(1);
                $table->string('unit', 50)->default('pcs');
                $table->integer('sort_order')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_boq_items');
    }
};
