<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ProjectBoqItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'item_no',
        'brand',
        'item',
        'description',
        'qty',
        'unit',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
        'qty'        => 'float',
        'sort_order' => 'integer',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function formatQty($value): string
    {
        $num = (float) ($value ?? 0);
        if (abs($num - round($num)) < 0.00001) {
            return number_format($num, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
    }

    /**
     * Pastikan tabel project_boq_items tersedia tanpa mengganggu data yang sudah ada.
     */
    public static function ensureSchemaReady(): void
    {
        try {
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
        } catch (\Throwable $e) {
            // Abaikan error jika database belum siap atau keterbatasan privilege DDL;
            // controller memiliki fallback aman pada handover_data JSON.
        }
    }
}
