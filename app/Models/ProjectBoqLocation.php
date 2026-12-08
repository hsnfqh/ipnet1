<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ProjectBoqLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'location_name',
        'address',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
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

    /**
     * Pastikan tabel project_boq_locations tersedia tanpa mengganggu data yang sudah ada.
     */
    public static function ensureSchemaReady(): void
    {
        try {
            if (!Schema::hasTable('project_boq_locations')) {
                Schema::create('project_boq_locations', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
                    $table->string('location_name', 255);
                    $table->text('address')->nullable();
                    $table->integer('sort_order')->default(0);
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Fallback aman ditangani di controller via handover_data JSON
        }
    }
}
