<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Schedule;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Http\Requests\ScheduleRequest;
use App\Services\ScheduleExportService;
use App\Helpers\ScopeHelper;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ScheduleController extends Controller
{
    /**
     * Cek apakah user login adalah Susanto / Head Division (Kepala Divisi Delivery & Operation).
     */
    protected function isHeadDivisionUser($user): bool
    {
        if (!$user) {
            return false;
        }

        return (
            str_contains(strtolower($user->name ?? ''), 'susanto') ||
            $user->hasAnyRole(['Division Head', 'Kepala Divisi', 'Head of Division', 'Head Divisi', 'Group Leader', 'Group Leader Delivery & Operation'])
        ) && !$user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']);
    }

    /**
     * Display a listing of the schedules.
     */
    public function index()
    {
        $user         = auth()->user();
        $isMaintenance = ScopeHelper::isMaintenance($user);
        $isHeadDivision = $this->isHeadDivisionUser($user);
        $isHariyadi   = str_contains(strtolower($user->name ?? ''), 'hariyadi') || $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']);
        $isDirectorExecutive = !$isHeadDivision && ($isHariyadi || ScopeHelper::isExecutive($user) || ScopeHelper::isGroupLeader($user));
        $isExecutive  = $isHeadDivision || $isDirectorExecutive;
        $isArchitect  = $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA']);
        $isCommercial = $isDirectorExecutive || $user->hasAnyRole(['Sales', 'Account Manager', 'BusDev', 'BDM', 'Business Development', 'CRO', 'Customer Relation Officer']);
        $isCommercialOrSolution = $isArchitect || $isCommercial || $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA', 'Presales', 'Pre-Sales', 'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'CRO', 'Customer Relation Officer']);
        $isLead       = ((ScopeHelper::isManagerial($user) || $isCommercial || $isMaintenance) && !$isArchitect);
        $canManageSchedule = !$isExecutive && (ScopeHelper::canManageSchedules($user) || $isArchitect || $isCommercialOrSolution || $isMaintenance);
        $scopeIds     = $isExecutive ? null : ScopeHelper::getScopeUserIds($user);
        $hasScheduleUser = Schema::hasTable('schedule_user');

        $maintenanceRoles = ['Lead Maintenance', 'Maintenance', 'Managed Service', 'Field Support', 'Field Support (EOS)'];
        $maintenanceUsers = User::where(function($q) use ($maintenanceRoles) {
            $q->where('division_id', 3)
              ->orWhereHas('roles', fn($r) => $r->whereIn('name', $maintenanceRoles))
              ->orWhereIn('name', ['Doris', 'Mario', 'Eris']);
        })->active()->orderBy('name')->get();
        $maintenanceUserIds = $maintenanceUsers->pluck('id')->toArray();

        $commercialRoles = [
            'Presales', 'Pre-Sales',
            'Sales', 'Account Manager',
            'BDM', 'BusDev', 'Business Development',
            'PMO', 'Project Manager',
            'Solution Architect', 'Solutions Architect', 'SA', 'Tech Develop',
            'CRO', 'Customer Relation Officer'
        ];

        $validSalesNames = [
            'Raiza', 'Nabylla Berlianita', 'Akbar', 'Aris', 'Kurnijanto Edy',
            'Novan Pudjirachmanto', 'M. Kipsriyanto', 'Armen Yuldi', 'Hasan'
        ];

        $executiveTeamUsers = User::where(function($q) use ($commercialRoles) {
            $q->whereHas('roles', fn($r) => $r->whereIn('name', $commercialRoles))
              ->orWhereIn('name', ['Raiza', 'Nabylla Berlianita', 'Akbar', 'Aris', 'Kurnijanto Edy', 'Novan Pudjirachmanto', 'M. Kipsriyanto', 'Armen Yuldi', 'Hasan'])
              ->orWhere('position', 'like', '%Sales%')
              ->orWhere('position', 'like', '%Presales%')
              ->orWhere('position', 'like', '%Business Development%')
              ->orWhere('position', 'like', '%BDM%')
              ->orWhere('position', 'like', '%PMO%')
              ->orWhere('position', 'like', '%Project Manager%')
              ->orWhere('position', 'like', '%Solution Architect%');
        })
        ->whereDoesntHave('roles', function($r) {
            $r->whereIn('name', ['Engineer', 'Field Engineer', 'Lead Maintenance', 'Maintenance', 'Lead Engineer', 'Network Engineer', 'Security Engineer', 'Managed Service', 'Field Support']);
        })
        ->whereNotIn('name', [
            'Eka Kurnia', 'Ardiansyah', 'Dafa Rizqullah', 'Rorik', 'Helmi Shiamsyah', 'Doris', 'Mario', 'Eris',
            'Ignatius Rizky', 'Syaiful Amin', 'Raihan Ghiffary', 'Panca Pangga Ramadhan', 'Dedy Suryana', 'Nugraha Pratama',
            'Shiamsyah Azis', 'Agus Prasetyo'
        ])
        ->orderBy('name')
        ->get();
        $executiveTeamUserIds = $executiveTeamUsers->pluck('id')->toArray();

        // Auto-cleanup sinkronisasi: Hapus jadwal berkategori 'Task' / 'Kegiatan' jika task pasangannya di Penugasan Tim sudah dihapus oleh user
        try {
            $activeTaskTitles = Task::pluck('title')->map(fn($t) => strtolower(trim($t)))->filter()->unique()->toArray();
            
            $orphanTaskSchedules = Schedule::whereIn('category', ['Task', 'Kegiatan'])
                ->get()
                ->filter(function($s) use ($activeTaskTitles) {
                    return !in_array(strtolower(trim($s->title)), $activeTaskTitles);
                });

            if ($orphanTaskSchedules->isNotEmpty()) {
                $orphanIds = $orphanTaskSchedules->pluck('id')->toArray();
                if ($hasScheduleUser) {
                    \Illuminate\Support\Facades\DB::table('schedule_user')->whereIn('schedule_id', $orphanIds)->delete();
                }
                Schedule::whereIn('id', $orphanIds)->forceDelete();
                
                try {
                    $idList = implode(',', $orphanIds);
                    \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.schedule_user WHERE schedule_id IN ($idList)");
                    \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.schedules WHERE id IN ($idList)");
                } catch (\Exception $e) {}
            }
        } catch (\Exception $e) {}

        // Hapus HANYA jadwal auto-generate dari serah terima proyek (Implementasi Teknis)
        try {
            Schedule::where('title', 'like', '%Implementasi Teknis%')->forceDelete();
        } catch (\Exception $e) {}

        // Auto-cleanup: Bersihkan judul yang memiliki prefiks dobel PM PM di database
        try {
            Schedule::where('title', 'like', 'PM PM %')->get()->each(function($s) {
                $s->update(['title' => preg_replace('/^PM\s+PM\s+/i', 'PM ', $s->title)]);
            });
            if (Schema::hasTable('tasks')) {
                Task::where('title', 'like', 'PM PM %')->get()->each(function($t) {
                    $t->update(['title' => preg_replace('/^PM\s+PM\s+/i', 'PM ', $t->title)]);
                });
            }
        } catch (\Exception $e) {}

        // Auto-deduplikasi data ganda di database berdasarkan judul dan tanggal yang sama persis
        try {
            $duplicates = Schedule::select('title', 'date')
                ->whereNotNull('title')
                ->whereNotNull('date')
                ->groupBy('title', 'date')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $dup) {
                $dupDateStr = $dup->date instanceof \Carbon\Carbon ? $dup->date->format('Y-m-d') : substr($dup->date, 0, 10);
                $dupRecords = Schedule::where('title', $dup->title)
                    ->whereDate('date', $dupDateStr)
                    ->orderBy('id', 'asc')
                    ->get();

                if ($dupRecords->count() > 1) {
                    // Jika ada jadwal tiket berlabel Preventive Maintenance / Meeting, prioritaskan simpan jadwal tersebut
                    $pmMatch = $dupRecords->firstWhere('category', 'Preventive Maintenance') ?? $dupRecords->firstWhere('category', 'Meeting');
                    $keepId = $pmMatch ? $pmMatch->id : $dupRecords->first()->id;
                    $deleteIds = $dupRecords->where('id', '!=', $keepId)->pluck('id')->all();
                    Schedule::whereIn('id', $deleteIds)->delete();
                }
            }
        } catch (\Exception $e) {
            // Abaikan jika query grup gagal
        }

        // Auto-cleanup: Bersihkan teks boilerplate auto-generated jadwal dari tasks dan schedules jika ada di database
        try {
            $dirtyTasks = Task::where('description', 'like', '%Dibuat otomatis dari Jadwal%')
                ->orWhere('description', 'like', '%Task dibuat dari jadwal:%')
                ->get();
            foreach ($dirtyTasks as $dt) {
                $cleaned = trim(preg_replace('/(\[Dibuat otomatis dari Jadwal[^\]]*\]|Task dibuat dari jadwal:[^\n\r]*)/i', '', $dt->description));
                $dt->update(['description' => $cleaned !== '' ? $cleaned : null]);
            }
            $dirtySchedules = Schedule::where('description', 'like', '%Dibuat otomatis dari Jadwal%')
                ->orWhere('description', 'like', '%Task dibuat dari jadwal:%')
                ->get();
            foreach ($dirtySchedules as $ds) {
                $cleaned = trim(preg_replace('/(\[Dibuat otomatis dari Jadwal[^\]]*\]|Task dibuat dari jadwal:[^\n\r]*)/i', '', $ds->description));
                $ds->update(['description' => $cleaned !== '' ? $cleaned : null]);
            }
        } catch (\Exception $e) {}

        $withRelations = ['project', 'engineer', 'creator'];
        if ($hasScheduleUser) {
            $withRelations[] = 'engineers';
        }

        $schedulesQuery = Schedule::with($withRelations)
            ->where('title', 'not like', '%Implementasi Teknis%');
        if ($isDirectorExecutive) {
            // Executive Komersial / Direktur (Hariyadi): Hanya terhubung ke jadwal Presales, Sales, BD/BDM, dan PMO
            // Putus total dari jadwal maintenance/troubleshooting lapangan yang melibatkan tim engineer delivery
            $deliveryEngineerIds = User::where(function($q) {
                $q->whereHas('roles', fn($r) => $r->whereIn('name', [
                    'Engineer', 'Field Engineer', 'Lead Maintenance', 'Maintenance', 'Lead Engineer', 
                    'Network Engineer', 'Security Engineer', 'Managed Service', 'Field Support', 'Field Support (EOS)'
                ]))
                ->orWhereIn('name', [
                    'Eka Kurnia', 'Ardiansyah', 'Dafa Rizqullah', 'Rorik', 'Helmi Shiamsyah', 'Doris', 'Mario', 'Eris',
                    'Ignatius Rizky', 'Syaiful Amin', 'Raihan Ghiffary', 'Panca Pangga Ramadhan', 'Dedy Suryana', 'Nugraha Pratama',
                    'Shiamsyah Azis', 'Agus Prasetyo'
                ]);
            })->pluck('id')->toArray();

            $schedulesQuery->where(function($q) use ($executiveTeamUserIds, $hasScheduleUser) {
                $q->whereIn('engineer_id', $executiveTeamUserIds);
                if ($hasScheduleUser) {
                    $q->orWhereHas('engineers', fn($eq) => $eq->whereIn('users.id', $executiveTeamUserIds));
                }
            })
            ->whereNotIn('engineer_id', $deliveryEngineerIds);

            if ($hasScheduleUser) {
                $schedulesQuery->whereDoesntHave('engineers', fn($eq) => $eq->whereIn('users.id', $deliveryEngineerIds));
            }

            $schedulesQuery->whereNotIn('category', ['Task', 'Preventive Maintenance', 'Corrective Maintenance', 'Troubleshoot', 'Ticket', 'Kegiatan']);
        } elseif ($isArchitect) {
            // Solution Architect mengelola jadwal/agenda kerja mandiri (diary SA)
            $schedulesQuery->where(function($q) use ($user, $hasScheduleUser) {
                $q->where('created_by', $user->id)
                  ->orWhere('engineer_id', $user->id);
                if ($hasScheduleUser) {
                    $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $user->id));
                }
            });
        } elseif ($isCommercial) {
            // Sales / Commercial: dapat melihat jadwal Presales, Solution Architect, tim Commercial, serta jadwal yang dibuat oleh user atau melibatkan mereka
            $presalesUserIds = \App\Models\User::role([
                'Presales', 'Pre-Sales', 'Solution Architect', 'Solutions Architect',
                'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'CRO'
            ])->pluck('id')->toArray();

            $schedulesQuery->where(function($q) use ($presalesUserIds, $user, $hasScheduleUser) {
                $q->whereIn('engineer_id', $presalesUserIds)
                  ->orWhere('created_by', $user->id)
                  ->orWhereHas('creator', fn($cq) => $cq->role(['Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'Presales', 'Solution Architect']));
                if ($hasScheduleUser) {
                    $q->orWhereHas('engineers', fn($sq) => $sq->whereIn('users.id', $presalesUserIds));
                }
            });
        } elseif ($isMaintenance) {
            // Khusus tim Maintenance (Doris, Mario, Eris): Tampilkan seluruh jadwal tim maintenance & proyek Managed Service
            $schedulesQuery->where(function($q) use ($maintenanceUserIds, $user, $hasScheduleUser) {
                $q->whereIn('engineer_id', $maintenanceUserIds)
                  ->orWhere('created_by', $user->id)
                  ->orWhereIn('created_by', $maintenanceUserIds);
                if ($hasScheduleUser) {
                    $q->orWhereHas('engineers', fn($eq) => $eq->whereIn('users.id', $maintenanceUserIds));
                }
                $q->orWhereHas('project', function($pq) {
                    $pq->where('project_type', 'like', '%Managed Service%')
                       ->orWhere('division_id', 3);
                });
                $q->orWhereIn('category', ['Preventive Maintenance', 'Corrective Maintenance', 'Ticket']);
            });
        } elseif ($scopeIds !== null) {
            // Engineer Delivery / Umum: Putus total dari jadwal internal maintenance.
            // Pembatasan ketat: Engineer biasa hanya melihat jadwal miliknya sendiri,
            // sedangkan jadwal belum bertuan (unassigned) hanya tampil untuk Lead Engineer / Manajerial.
            $canSeeUnassignedSchedules = $isLead || ScopeHelper::isTeamLeader($user) || ScopeHelper::isGlobal($user);
            $schedulesQuery->where(function($q) use ($scopeIds, $user, $hasScheduleUser, $canSeeUnassignedSchedules) {
                if (count($scopeIds) === 1 && !$canSeeUnassignedSchedules) {
                    $q->where('engineer_id', $user->id);
                    if ($hasScheduleUser) {
                        $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $user->id));
                    }
                } else {
                    if (count($scopeIds) === 1) {
                        $q->where('engineer_id', $scopeIds[0]);
                        if ($hasScheduleUser) {
                            $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $scopeIds[0]));
                        }
                    } else {
                        $q->whereIn('engineer_id', $scopeIds);
                        if ($hasScheduleUser) {
                            $q->orWhereHas('engineers', fn($sq) => $sq->whereIn('users.id', $scopeIds));
                        }
                    }
                    $q->orWhere('created_by', $user->id);
                    // Tampilkan jadwal PM atau task tanpa teknisi agar Lead Engineer dapat mendelegasikan
                    $q->orWhere(function($subQ) {
                        $subQ->whereNull('engineer_id')
                             ->whereIn('category', ['Task', 'Kegiatan']);
                    });
                }
            })
            ->where(function($mq) use ($maintenanceUserIds) {
                $mq->whereNull('engineer_id')->orWhereNotIn('engineer_id', $maintenanceUserIds);
            });

            if ($hasScheduleUser) {
                $schedulesQuery->whereDoesntHave('engineers', fn($eq) => $eq->whereIn('users.id', $maintenanceUserIds));
            }
        }

        $schedules = $schedulesQuery->get()
            ->map(function($schedule) use ($hasScheduleUser) {
                $engineerIds = $hasScheduleUser && $schedule->relationLoaded('engineers')
                    ? $schedule->engineers->pluck('id')->toArray()
                    : ($schedule->engineer_id ? [$schedule->engineer_id] : []);
                $engineersList = $hasScheduleUser && $schedule->relationLoaded('engineers')
                    ? $schedule->engineers->map(fn($e) => ['id' => $e->id, 'name' => $e->name, 'position' => $e->position ?? ''])->toArray()
                    : ($schedule->engineer ? [['id' => $schedule->engineer->id, 'name' => $schedule->engineer->name, 'position' => $schedule->engineer->position ?? '']] : []);

                $taskStatus = null;
                if (in_array($schedule->category, ['Task', 'Kegiatan'])) {
                    $matchingTask = Task::where(function($q) use ($schedule) {
                        $clean = trim($schedule->title);
                        $q->where('title', $schedule->title)
                          ->orWhere('title', $clean)
                          ->orWhereRaw('LOWER(TRIM(title)) = ?', [strtolower($clean)]);
                    })->first();

                    if (!$matchingTask) {
                        // Task di menu Penugasan Tim sudah dihapus, sembunyikan jadwal dari kalender
                        return null;
                    }
                    $taskStatus = $matchingTask->status;
                }

                $cleanDesc = $schedule->description ? trim(preg_replace('/(\[Dibuat otomatis dari Jadwal[^\]]*\]|Task dibuat dari jadwal:[^\n\r]*)/i', '', $schedule->description)) : null;
                $cleanDesc = $cleanDesc !== '' ? $cleanDesc : null;

                return [
                    'id'          => $schedule->id,
                    'title'       => $schedule->title,
                    'category'    => $schedule->category ?? 'Meeting',
                    'project_id'  => $schedule->project_id,
                    'engineer_id' => $schedule->engineer_id,
                    'engineer_ids'=> $engineerIds,
                    'date'        => $schedule->date ? $schedule->date->format('Y-m-d') : '',
                    'start_time'  => $schedule->start_time ? substr($schedule->start_time, 0, 5) : '',
                    'end_time'    => $schedule->end_time ? substr($schedule->end_time, 0, 5) : '',
                    'location'    => $schedule->location,
                    'description' => $cleanDesc,
                    'status'      => $taskStatus,
                    'task_status' => $taskStatus,
                    'project'     => $schedule->project ? [
                        'id'   => $schedule->project->id,
                        'name' => $schedule->project->name,
                    ] : null,
                    'engineer'    => $schedule->engineer ? [
                        'id'   => $schedule->engineer->id,
                        'name' => $schedule->engineer->name,
                    ] : null,
                    'engineers'   => $engineersList,
                    'creator'     => $schedule->creator ? [
                        'id'   => $schedule->creator->id,
                        'name' => $schedule->creator->name,
                    ] : null,
                ];
            })
            ->filter()
            ->values();

        $divisionId = $user->division_id;
        $isGlobal = ScopeHelper::isGlobal($user);
        if ($isHeadDivision) {
            // Head Division (Susanto): Melihat seluruh proyek & ketersediaan semua personel lintas tim
            $projects = Project::whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti'])
                ->orderBy('name')
                ->get();
            $rawEngineers = User::active()->with('roles')->orderBy('name')->get();
        } elseif ($isDirectorExecutive) {
            $projects = Project::whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti'])
                ->where('client', '!=', 'Internal / Umum')
                ->where('name', 'not like', '%Preventive Maintenance%')
                ->where('name', 'not like', '%Corrective Maintenance%')
                ->where('name', 'not like', '%SLA%')
                ->where('name', 'not like', '%Training%')
                ->where('name', 'not like', '%Meeting%')
                ->where('name', 'not like', '%On Going Project%')
                ->where('name', 'not like', '%Closed Project%')
                ->where('name', 'not like', '%Pengadaaan%')
                ->where('name', 'not like', '%Pengadaan%')
                ->where(function($q) use ($validSalesNames) {
                    $q->whereIn('sales_name', $validSalesNames)
                      ->orWhere('sales_name', 'like', '%Raiza%')
                      ->orWhere('sales_name', 'like', '%Nabylla%');
                })
                ->orderBy('name')
                ->get();
            $rawEngineers = $executiveTeamUsers;
        } elseif ($isMaintenance) {
            $projects = Project::where(function($q) {
                $q->where('project_type', 'like', '%Managed Service%')
                  ->orWhere('name', 'like', '%Maintenance%')
                  ->orWhere('name', 'like', '%SLA%')
                  ->orWhere('name', 'like', '%Perpanjangan%')
                  ->orWhere('division_id', 3);
            })
            ->whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti'])
            ->orderBy('name')
            ->get();
            $rawEngineers = $maintenanceUsers;
        } else {
            $projectsQuery = Project::query();
            if ($divisionId && !$isGlobal) {
                $projectsQuery->where(function($q) use ($divisionId, $user, $scopeIds) {
                    $q->where('division_id', $divisionId)
                      ->orWhereNull('division_id')
                      ->orWhere('created_by', $user->id);
                    if (!empty($scopeIds)) {
                        $teamTaskProjectIds = Task::whereIn('engineer_id', $scopeIds)->pluck('project_id')->filter()->unique();
                        if ($teamTaskProjectIds->isNotEmpty()) {
                            $q->orWhereIn('id', $teamTaskProjectIds);
                        }
                    }
                });
            }
            $projects = $projectsQuery
                ->whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti'])
                ->orderBy('name')
                ->get();
            $isCommercialOrSolution = $isArchitect || $isCommercial || $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA', 'Presales', 'Pre-Sales', 'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'CRO', 'Customer Relation Officer']);
            if ($isCommercialOrSolution) {
                $rawEngineers = $executiveTeamUsers;
                if (!$rawEngineers->contains('id', $user->id)) {
                    $rawEngineers = $rawEngineers->concat(collect([$user]));
                }
                // Urutkan Presales & Solution Architect di urutan teratas agar Sales langsung menemukan partner untuk POC / meeting
                $rawEngineers = $rawEngineers->sortByDesc(function($e) {
                    $isPresalesOrSA = method_exists($e, 'hasAnyRole') && $e->hasAnyRole(['Presales', 'Pre-Sales', 'Solution Architect', 'Solutions Architect', 'SA']);
                    return $isPresalesOrSA ? 2 : (method_exists($e, 'hasAnyRole') && $e->hasAnyRole(['Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development']) ? 1 : 0);
                })->values();
            } else {
                $rawEngineers = ScopeHelper::getAssignableEngineers($user);
            }
        }
        $engineers = $rawEngineers->map(function($e) {
            $isMaint = ($e->division_id == 3) || (method_exists($e, 'hasAnyRole') && $e->hasAnyRole(['Lead Maintenance', 'Maintenance', 'Managed Service', 'Field Support', 'Field Support (EOS)']));
            $roles = method_exists($e, 'getRoleNames') ? $e->getRoleNames()->toArray() : [];
            return [
                'id' => $e->id,
                'name' => $e->name,
                'position' => $e->position ?? '',
                'role' => implode(', ', $roles),
                'division_id' => $e->division_id,
                'is_maintenance' => (bool)$isMaint,
            ];
        });

        $hasTaskUser = Schema::hasTable('task_user');
        $withTaskRelations = ['project', 'engineer'];
        if ($hasTaskUser) {
            $withTaskRelations[] = 'engineers';
        }

        // Tasks kegiatan resmi tim engineer (dengan deadline) untuk ditampilkan di kalender Work Schedule
        if ($isArchitect || $isCommercial) {
            $tasks = collect([]);
        } elseif ($isHeadDivision) {
            $tasks = $this->buildMaintenanceCalendarTasks($schedules)
                ->concat($this->buildProjectDeadlineTasks(null, $hasTaskUser, $withTaskRelations))
                ->values();
        } elseif ($isMaintenance) {
            $tasks = $this->buildMaintenanceCalendarTasks($schedules);
        } else {
            $tasks = $this->buildProjectDeadlineTasks($scopeIds, $hasTaskUser, $withTaskRelations);
        }

        $calendarProjects = collect([]);

        $isMaintenance = ScopeHelper::isMaintenance($user);
        $msTickets = collect([]);
        if ($isHeadDivision || (!$isExecutive && ($isMaintenance || ScopeHelper::isGlobal($user)))) {
            $msTickets = \App\Models\ManagedServiceTicket::with(['assignedEngineer', 'asset', 'project'])
                ->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])
                ->latest()
                ->get();
        }

        $allUsers = User::active()->with('roles')->get()->map(function($u) {
            $roles = method_exists($u, 'getRoleNames') ? $u->getRoleNames()->toArray() : [];
            return [
                'id' => $u->id,
                'name' => $u->name,
                'position' => $u->position ?? '',
                'role' => implode(', ', $roles),
                'division_id' => $u->division_id,
            ];
        });

        // Khusus Tambah Jadwal Kategori Meeting: Menyediakan pilihan peserta mencakup Tim Maintenance + Engineer Teknis + Tim Sales / Presales / BDM
        $meetingRoles = [
            'Lead Engineer', 'Engineer', 'Field Engineer', 'Network Engineer', 'Security Engineer',
            'Senior Network Engineer', 'Senior Security Engineer', 'Field Support', 'Field Support (EOS)',
            'Maintenance', 'Lead Maintenance', 'Managed Service', 'Engineer L1', 'Engineer L2',
            'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development',
            'Presales', 'Pre-Sales', 'Solution Architect', 'Solutions Architect', 'SA', 'PMO', 'Project Manager',
            'Tech Develop', 'Tech.Develp (R&D)', 'CRO', 'Customer Relation Officer'
        ];

        $meetingUsersQuery = User::active()
            ->where(function($q) use ($meetingRoles, $validSalesNames) {
                $q->whereHas('roles', fn($rq) => $rq->whereIn('name', $meetingRoles))
                  ->orWhereIn('name', array_merge($validSalesNames, [
                      'Doris', 'Mario', 'Eris', 'Eka Kurnia', 'Ardiansyah', 'Dafa Rizqullah', 'Rorik',
                      'Helmi Shiamsyah', 'Ignatius Rizky', 'Syaiful Amin', 'Raihan Ghiffary',
                      'Panca Pangga Ramadhan', 'Dedy Suryana', 'Nugraha Pratama', 'Shiamsyah Azis', 'Agus Prasetyo'
                  ]))
                  ->orWhere('position', 'like', '%Engineer%')
                  ->orWhere('position', 'like', '%Sales%')
                  ->orWhere('position', 'like', '%Presales%')
                  ->orWhere('position', 'like', '%Account Manager%')
                  ->orWhere('position', 'like', '%Maintenance%')
                  ->orWhere('position', 'like', '%Solution Architect%')
                  ->orWhere('division_id', 3);
            })
            ->with('roles')
            ->orderBy('name')
            ->get();

        $meetingEngineers = $meetingUsersQuery->map(function($e) {
            $isMaint = ($e->division_id == 3) || (method_exists($e, 'hasAnyRole') && $e->hasAnyRole(['Lead Maintenance', 'Maintenance', 'Managed Service', 'Field Support', 'Field Support (EOS)']));
            $roles = method_exists($e, 'getRoleNames') ? $e->getRoleNames()->toArray() : [];
            return [
                'id' => $e->id,
                'name' => $e->name,
                'position' => $e->position ?? '',
                'role' => implode(', ', $roles),
                'division_id' => $e->division_id,
                'is_maintenance' => (bool)$isMaint,
            ];
        })->sortBy(function($e) {
            $roleStr = strtolower(($e['role'] ?? '') . ' ' . ($e['position'] ?? ''));
            if ($e['is_maintenance'] || str_contains($roleStr, 'maintenance')) return 1;
            if (str_contains($roleStr, 'lead engineer') || str_contains($roleStr, 'engineer')) return 2;
            if (str_contains($roleStr, 'sales') || str_contains($roleStr, 'account manager') || str_contains($roleStr, 'presales') || str_contains($roleStr, 'bdm')) return 3;
            return 4;
        })->values();

        return view('schedules.index', compact('schedules', 'projects', 'engineers', 'meetingEngineers', 'allUsers', 'tasks', 'calendarProjects', 'isLead', 'canManageSchedule', 'isArchitect', 'isMaintenance', 'msTickets', 'isCommercial', 'isCommercialOrSolution', 'isExecutive', 'isHeadDivision'));
    }

    /**
     * Ambil daftar agenda Preventive Maintenance (PM Cycles) & Tiket Corrective Maintenance (CM) untuk kalender.
     */
    protected function buildMaintenanceCalendarTasks($schedules)
    {
        $pmTasks = collect([]);
        if (Schema::hasTable('managed_service_pm_cycles')) {
            $pmCycles = \App\Models\ManagedServicePmCycle::with(['project.creator', 'assignedEngineer', 'picMs', 'leadEngineer'])
                ->where(function($q) {
                    $q->whereNotNull('scheduled_date')
                      ->orWhereNotNull('actual_date');
                })
                ->get();

            foreach ($pmCycles as $cycle) {
                $proj = $cycle->project;
                if (!$proj || in_array($proj->name, \App\Http\Controllers\ManagedServiceController::getDummyProjectNames()) || stripos($proj->name, 'Network & Security') !== false) {
                    continue;
                }

                $targetDate = $cycle->scheduled_date ?: $cycle->actual_date;
                $targetDateStr = $targetDate ? ($targetDate instanceof \Carbon\Carbon ? $targetDate->format('Y-m-d') : substr((string)$targetDate, 0, 10)) : null;
                if (!$targetDateStr) {
                    continue;
                }

                $cleanCycleLabel = preg_replace('/^PM\s+/i', '', trim((string)$cycle->cycle_label));
                $cleanCycleTitle = 'PM ' . $cleanCycleLabel . ': ' . $proj->name;

                // Hindari duplikasi jika agenda siklus PM ini sudah ada di daftar $schedules
                $existsInSchedules = $schedules->contains(function($s) use ($proj, $targetDateStr, $cleanCycleLabel) {
                    $sDate = $s['date'] ?? '';
                    if ($sDate !== $targetDateStr) {
                        return false;
                    }
                    $sProjId = $s['project']['id'] ?? ($s['project_id'] ?? null);
                    if ($sProjId && (int)$sProjId === (int)$proj->id) {
                        $sTitle = (string)($s['title'] ?? '');
                        if (stripos($sTitle, 'PM ' . $cleanCycleLabel) !== false || stripos($sTitle, $cleanCycleLabel) !== false) {
                            return true;
                        }
                    }
                    return false;
                });
                if ($existsInSchedules) {
                    continue;
                }

                $creator = $cycle->picMs ?: ($cycle->leadEngineer ?: ($proj->creator ?: null));
                $creatorName = $creator ? $creator->name : ($proj->sales_name ?: 'Koordinator MS / PMO');

                $assignedEng = $cycle->assignedEngineer;
                $assignedList = [];
                if (!empty($cycle->assigned_engineers) && is_array($cycle->assigned_engineers)) {
                    $assignedList = $cycle->assigned_engineers;
                } elseif ($assignedEng) {
                    $assignedList = [['id' => $assignedEng->id, 'name' => $assignedEng->name, 'position' => $assignedEng->position ?? '']];
                }

                $assignedIds = !empty($assignedList) ? array_column($assignedList, 'id') : ($cycle->assigned_engineer_id ? [$cycle->assigned_engineer_id] : []);

                $pmTasks->push([
                    'id'            => 'pm_' . $cycle->id,
                    'title'         => $cleanCycleTitle,
                    'cycle_label'   => 'PM ' . $cleanCycleLabel,
                    'cycle_number'  => $cycle->cycle_number,
                    'deadline'      => $targetDateStr,
                    'deadline_time' => '09:00',
                    'priority'      => 'High',
                    'status'        => $cycle->activity_status ?: 'Scheduled',
                    'engineer_id'   => $cycle->assigned_engineer_id,
                    'engineer_ids'  => $assignedIds,
                    'engineers'     => $assignedList,
                    'project_id'    => $proj->id,
                    'project'       => [
                        'id'       => $proj->id,
                        'name'     => $proj->name,
                        'client'   => $proj->client,
                        'location' => $proj->location ?: $proj->client,
                    ],
                    'engineer'      => $assignedEng ? ['id' => $assignedEng->id, 'name' => $assignedEng->name, 'position' => $assignedEng->position ?? ''] : null,
                    'creator'       => $creator ? ['id' => $creator->id, 'name' => $creatorName] : ['id' => 0, 'name' => $creatorName],
                    'creator_name'  => $creatorName,
                    'description'   => "Jadwal Kunjungan Preventive Maintenance (PM {$cleanCycleLabel}) proyek '{$proj->name}' ({$proj->client}). Inisiator/Dibuat oleh: {$creatorName}. Target Realisasi: {$targetDateStr}. " . ($cycle->activity_notes ?: 'Pemeriksaan rutin perangkat, backup konfigurasi & uji performa jaringan.'),
                    'is_pm'         => true,
                ]);
            }
        }

        if (Schema::hasTable('managed_service_tickets')) {
            $tickets = \App\Models\ManagedServiceTicket::with(['project', 'assignedEngineer'])
                ->whereNotNull('created_at')
                ->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])
                ->get();
            foreach ($tickets as $t) {
                $tDate = $t->scheduled_date ?: ($t->target_date ?: $t->created_at->format('Y-m-d'));
                $tDateStr = $tDate instanceof \Carbon\Carbon ? $tDate->format('Y-m-d') : substr((string)$tDate, 0, 10);
                $pmTasks->push([
                    'id'            => 'ticket_' . $t->id,
                    'title'         => 'Tiket CM #' . $t->ticket_number . ': ' . ($t->subject ?: $t->title),
                    'deadline'      => $tDateStr,
                    'deadline_time' => '10:00',
                    'priority'      => $t->severity ?: 'High',
                    'status'        => $t->status,
                    'engineer_id'   => $t->assigned_engineer_id,
                    'engineer_ids'  => $t->assigned_engineer_id ? [$t->assigned_engineer_id] : [],
                    'engineers'     => $t->assignedEngineer ? [['id' => $t->assignedEngineer->id, 'name' => $t->assignedEngineer->name, 'position' => $t->assignedEngineer->position ?? '']] : [],
                    'project_id'    => $t->project_id,
                    'project'       => $t->project ? ['id' => $t->project->id, 'name' => $t->project->name, 'client' => $t->project->client, 'location' => $t->project->location ?: $t->project->client] : null,
                    'engineer'      => $t->assignedEngineer ? ['id' => $t->assignedEngineer->id, 'name' => $t->assignedEngineer->name] : null,
                    'creator'       => ['id' => 0, 'name' => 'Helpdesk / Pelanggan'],
                    'creator_name'  => 'Helpdesk / Pelanggan',
                    'description'   => "Tiket Corrective Maintenance #{$t->ticket_number}. Masalah: " . ($t->description ?: ''),
                    'is_pm'         => false,
                ]);
            }
        }

        return $pmTasks;
    }

    /**
     * Ambil daftar Task proyek bertarget deadline yang belum duplikat di jadwal untuk kalender.
     */
    protected function buildProjectDeadlineTasks(?array $scopeIds, bool $hasTaskUser, array $withTaskRelations)
    {
        $existingScheduleTitles = Schedule::pluck('title')->map(fn($t) => strtolower(trim($t)))->toArray();

        return Task::with($withTaskRelations)
            ->where('title', 'not like', '%Implementasi Teknis%')
            ->where('title', 'not like', '%Preventive Maintenance%')
            ->when(Schema::hasColumn('tasks', 'category'), fn($q) => $q->where('category', '!=', 'Preventive Maintenance'))
            ->when($scopeIds !== null, function($query) use ($scopeIds, $hasTaskUser) {
                return $query->where(function($q) use ($scopeIds, $hasTaskUser) {
                    if (count($scopeIds) === 1) {
                        $q->where('engineer_id', $scopeIds[0]);
                        if ($hasTaskUser) {
                            $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $scopeIds[0]));
                        }
                    } else {
                        $q->whereIn('engineer_id', $scopeIds);
                        if ($hasTaskUser) {
                            $q->orWhereHas('engineers', fn($sq) => $sq->whereIn('users.id', $scopeIds));
                        }
                    }
                });
            })
            ->whereNotNull('deadline')
            ->get()
            ->filter(function($task) use ($existingScheduleTitles) {
                return !in_array(strtolower(trim($task->title)), $existingScheduleTitles)
                    && !str_contains(strtolower($task->title ?? ''), 'implementasi teknis');
            })
            ->values()
            ->map(function($task) use ($hasTaskUser) {
                $engineerIds = $hasTaskUser && $task->relationLoaded('engineers') && $task->engineers->isNotEmpty()
                    ? $task->engineers->pluck('id')->toArray()
                    : ($task->engineer_id ? [$task->engineer_id] : []);
                $engineersList = $hasTaskUser && $task->relationLoaded('engineers') && $task->engineers->isNotEmpty()
                    ? $task->engineers->map(fn($e) => ['id' => $e->id, 'name' => $e->name, 'position' => $e->position ?? ''])->toArray()
                    : ($task->engineer ? [['id' => $task->engineer->id, 'name' => $task->engineer->name, 'position' => $task->engineer->position ?? '']] : []);

                return [
                    'id'            => $task->id,
                    'title'         => $task->title,
                    'deadline'      => $task->deadline ? $task->deadline->format('Y-m-d') : null,
                    'deadline_time' => $task->deadline_time ? substr($task->deadline_time, 0, 5) : '',
                    'priority'      => $task->priority,
                    'status'        => $task->status,
                    'engineer_id'   => $task->engineer_id,
                    'engineer_ids'  => $engineerIds,
                    'engineers'     => $engineersList,
                    'project_id'    => $task->project_id,
                    'project'       => $task->project ? ['id' => $task->project->id, 'name' => $task->project->name] : null,
                    'engineer'      => $task->engineer ? ['id' => $task->engineer->id, 'name' => $task->engineer->name, 'position' => $task->engineer->position ?? ''] : null,
                ];
            });
    }

    /**
     * Store a newly created schedule.
     */
    public function store(ScheduleRequest $request)
    {
        try {
            $user = auth()->user();
            $isMaintenance = ScopeHelper::isMaintenance($user);
            $isSusanto    = str_contains(strtolower($user->name ?? ''), 'susanto') || $user->hasAnyRole(['Division Head', 'Head Divisi', 'Group Leader', 'HD / Direktur', 'Group Leader Delivery & Operation', 'Group Leader Commercial & Solution']);
            $isHariyadi   = str_contains(strtolower($user->name ?? ''), 'hariyadi') || $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']);
            $isExecutive  = $isSusanto || $isHariyadi || ScopeHelper::isExecutive($user) || ScopeHelper::isGroupLeader($user);
            $isArchitect  = $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA']);
            $canManageSchedule = !$isExecutive && ($isMaintenance || ScopeHelper::canManageSchedules($user) || $isArchitect || $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA', 'Presales', 'Pre-Sales', 'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development']));

            if (!$canManageSchedule) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['message' => 'Anda tidak memiliki hak akses untuk membuat jadwal. Hanya Lead Engineer / Manajerial yang dapat mengatur jadwal.'], 403);
                }
                return redirect()->route('schedules.index')->with('error', 'Anda tidak memiliki hak akses untuk membuat jadwal.');
            }

            $data = $request->validated();
            $data['created_by'] = auth()->id();
            $hasScheduleUser = Schema::hasTable('schedule_user');

            // Kelola category & project 'other' / Day Off / Meeting (Meeting internal tidak dimasukkan ke tabel projects)
            $data['category'] = $request->input('category', 'Meeting');
            if ($data['category'] === 'Day Off' || $data['category'] === 'Meeting' || in_array(strtoupper(trim($request->input('new_project_name', ''))), ['DAY OFF', 'DAY OFF / CUTI', 'CUTI'])) {
                $data['project_id'] = null;
                if (!empty($request->input('new_project_name')) && empty($data['title'])) {
                    $data['title'] = trim($request->input('new_project_name'));
                }
            } elseif ($request->input('project_id') === 'other' || !empty($request->input('new_project_name'))) {
                $projectName = trim($request->input('new_project_name'));
                if (!empty($projectName)) {
                    $project = Project::firstOrCreate(
                        ['name' => $projectName],
                        [
                            'client'       => 'Internal / Lainnya',
                            'location'     => $data['location'] ?? 'On-Site / Lapangan',
                            'start_date'   => now()->toDateString(),
                            'deadline'     => now()->addMonth()->toDateString(),
                            'status'       => 'Planning',
                            'project_type' => 'One-Time Project',
                            'created_by'   => auth()->id(),
                        ]
                    );
                    $data['project_id'] = $project->id;
                    if (empty($data['title'])) {
                        $data['title'] = $projectName;
                    }
                } else {
                    $data['project_id'] = null;
                }
            }
            $catLower = strtolower($data['category'] ?? '');
            $titleLower = strtolower($data['title'] ?? '');
            $isMeetingOrDayOff = in_array($data['category'] ?? '', ['Meeting', 'Day Off', 'Meeting Klien / Principal', 'Sesi PoC & Lab', 'PoC & Demo', 'Cuti'])
                || str_contains($catLower, 'meeting')
                || str_contains($catLower, 'day off')
                || str_contains($catLower, 'cuti')
                || str_contains($catLower, 'libur')
                || str_contains($catLower, 'rapat')
                || str_contains($titleLower, 'day off')
                || str_contains($titleLower, 'dayoff')
                || str_contains($titleLower, 'cuti')
                || str_contains($titleLower, 'meeting');

            $createTask = !$isMeetingOrDayOff && ($request->boolean('create_task') || $request->input('create_task') === '1' || $request->input('create_task') === 1 || $request->input('create_task') === true || in_array($data['category'] ?? '', ['Task', 'Kegiatan']));
            $taskPriority = $request->input('task_priority', 'High');
            if (!in_array($taskPriority, ['Low', 'Medium', 'High', 'Urgent'])) {
                $taskPriority = 'High';
            }
            unset($data['create_task'], $data['task_priority']);

            $rawEngineerIds = $request->input('engineer_ids', []);
            if (empty($rawEngineerIds) && !empty($data['engineer_id'])) {
                $rawEngineerIds = [$data['engineer_id']];
            }
            $engineerIds = array_values(array_unique(array_filter(array_map('intval', (array) $rawEngineerIds))));
            if (!empty($engineerIds)) {
                $data['engineer_id'] = $engineerIds[0];
            }
            unset($data['engineer_ids']);

            // Parse multiple sessions atau Date Range (Rentang Tanggal Proyek Panjang)
            $dateMode = $request->input('date_mode', 'sessions');
            $startDateStr = $request->input('start_date');
            $endDateStr = $request->input('end_date');
            $excludeSundays = $request->boolean('exclude_sundays', true);
            $excludeSaturdays = $request->boolean('exclude_saturdays', false);
            $includeSundays = $request->boolean('include_sundays', false);
            if ($includeSundays) {
                $excludeSundays = false;
            }

            $rawSessions = $request->input('sessions', []);
            $sessions = [];

            if ($dateMode === 'range' && !empty($startDateStr) && !empty($endDateStr)) {
                $startTime = !empty($data['start_time']) ? $data['start_time'] : null;
                $endTime   = !empty($data['end_time']) ? $data['end_time'] : $startTime;
                $location  = $data['location'] ?? null;

                $currentDate = \Carbon\Carbon::parse($startDateStr);
                $endDate = \Carbon\Carbon::parse($endDateStr);

                if ($currentDate->gt($endDate)) {
                    $temp = $currentDate;
                    $currentDate = $endDate;
                    $endDate = $temp;
                }

                while ($currentDate->lte($endDate)) {
                    $isSunday = $currentDate->isSunday();
                    $isSaturday = $currentDate->isSaturday();

                    $skip = false;
                    if ($isSunday && $excludeSundays) {
                        $skip = true;
                    }
                    if ($isSaturday && $excludeSaturdays) {
                        $skip = true;
                    }

                    if (!$skip) {
                        $sessions[] = [
                            'date'       => $currentDate->toDateString(),
                            'start_time' => $startTime,
                            'end_time'   => $endTime,
                            'location'   => $location,
                        ];
                    }

                    $currentDate->addDay();
                }
            } elseif (!empty($rawSessions) && is_array($rawSessions)) {
                foreach ($rawSessions as $s) {
                    if (!empty($s['date'])) {
                        $startTime = !empty($s['start_time']) ? $s['start_time'] : null;
                        $endTime   = !empty($s['end_time']) ? $s['end_time'] : $startTime;
                        $sessions[] = [
                            'date'       => $s['date'],
                            'start_time' => $startTime,
                            'end_time'   => $endTime,
                            'location'   => isset($s['location']) && trim($s['location']) !== '' ? trim($s['location']) : ($data['location'] ?? null),
                        ];
                    }
                }
            }

            // Fallback single session
            if (empty($sessions)) {
                $startTime = !empty($data['start_time']) ? $data['start_time'] : null;
                $endTime   = !empty($data['end_time']) ? $data['end_time'] : $startTime;
                $fallbackDate = !empty($startDateStr) ? $startDateStr : ($data['date'] ?? now()->toDateString());
                $sessions[] = [
                    'date'       => $fallbackDate,
                    'start_time' => $startTime,
                    'end_time'   => $endTime,
                    'location'   => $data['location'] ?? null,
                ];
            }

            $createdSchedules = [];
            $creator = auth()->user();
            $creatorName = $creator ? $creator->name : 'Team Leader';

            $allDates = array_column($sessions, 'date');
            sort($allDates);
            $firstDate = !empty($allDates) ? reset($allDates) : ($data['date'] ?? now()->toDateString());
            $lastDate  = !empty($allDates) ? end($allDates) : $firstDate;
            $isMultiDate = count($allDates) > 1;

            foreach ($sessions as $session) {
                $scheduleData = $data;
                $scheduleData['date']       = $session['date'];
                $scheduleData['start_time'] = $session['start_time'];
                $scheduleData['end_time']   = $session['end_time'];
                $scheduleData['location']   = $session['location'];
                unset($scheduleData['sessions']);

                $schedule = Schedule::create($scheduleData);
                if ($hasScheduleUser && !empty($engineerIds)) {
                    $schedule->engineers()->sync($engineerIds);
                }

                // Sync personil ke ManagedServicePmCycle jika kategori Preventive Maintenance
                if ($schedule->category === 'Preventive Maintenance' && !empty($schedule->project_id)) {
                    $engId = $schedule->engineer_id ?: (!empty($engineerIds) ? $engineerIds[0] : null);
                    if ($engId && Schema::hasTable('managed_service_pm_cycles')) {
                        $cycle = null;
                        if ($schedule->date) {
                            $cycle = \App\Models\ManagedServicePmCycle::where('project_id', $schedule->project_id)
                                ->where('scheduled_date', $schedule->date->toDateString())
                                ->first();
                        }
                        if (!$cycle) {
                            $cycle = \App\Models\ManagedServicePmCycle::where('project_id', $schedule->project_id)
                                ->where('cycle_label', 'like', "%{$schedule->title}%")
                                ->first();
                        }
                        if (!$cycle) {
                            $cycle = \App\Models\ManagedServicePmCycle::where('project_id', $schedule->project_id)
                                ->where('activity_status', '!=', 'Completed')
                                ->whereNull('assigned_engineer_id')
                                ->first();
                        }
                        if ($cycle) {
                            $cycle->update(['assigned_engineer_id' => $engId]);
                        }
                    }
                }
                $withRelations = ['project', 'engineer', 'creator'];
                if ($hasScheduleUser) {
                    $withRelations[] = 'engineers';
                }
                $schedule->load($withRelations);

                $engineerIdsList = $hasScheduleUser && $schedule->relationLoaded('engineers')
                    ? $schedule->engineers->pluck('id')->toArray()
                    : ($schedule->engineer_id ? [$schedule->engineer_id] : []);
                $engineersList = $hasScheduleUser && $schedule->relationLoaded('engineers')
                    ? $schedule->engineers->map(fn($e) => ['id' => $e->id, 'name' => $e->name])->toArray()
                    : ($schedule->engineer ? [['id' => $schedule->engineer->id, 'name' => $schedule->engineer->name]] : []);

                $createdSchedules[] = [
                    'id'          => $schedule->id,
                    'title'       => $schedule->title,
                    'category'    => $schedule->category ?? 'Meeting',
                    'project_id'  => $schedule->project_id,
                    'engineer_id' => $schedule->engineer_id,
                    'engineer_ids'=> $engineerIdsList,
                    'date'        => $schedule->date ? $schedule->date->format('Y-m-d') : '',
                    'start_time'  => $schedule->start_time ? substr($schedule->start_time, 0, 5) : '',
                    'end_time'    => $schedule->end_time ? substr($schedule->end_time, 0, 5) : '',
                    'location'    => $schedule->location,
                    'description' => $schedule->description,
                    'project'     => $schedule->project ? [
                        'id'   => $schedule->project->id,
                        'name' => $schedule->project->name,
                    ] : null,
                    'engineer'    => $schedule->engineer ? [
                        'id'   => $schedule->engineer->id,
                        'name' => $schedule->engineer->name,
                    ] : null,
                    'engineers'   => $engineersList,
                ];
            }

            // Dapatkan daftar unik seluruh engineer yang ditugaskan
            $allAssignedEngineerIds = array_values(array_unique(array_filter(array_map('intval', (array) $engineerIds))));
            if (empty($allAssignedEngineerIds) && !empty($data['engineer_id'])) {
                $allAssignedEngineerIds = [(int) $data['engineer_id']];
            }

            $firstSessionTime = !empty($sessions[0]['start_time']) ? $sessions[0]['start_time'] : (!empty($data['start_time']) ? $data['start_time'] : null);
            $deadlineTime = $firstSessionTime ? substr($firstSessionTime, 0, 5) . ':00' : '23:59:00';

            // Format label rentang tanggal untuk keterangan task & notifikasi
            $dateRangeLabel = $isMultiDate
                ? (\Carbon\Carbon::parse($firstDate)->translatedFormat('d M Y') . ' s/d ' . \Carbon\Carbon::parse($lastDate)->translatedFormat('d M Y') . ' (' . count($sessions) . ' hari kerja)')
                : (\Carbon\Carbon::parse($firstDate)->translatedFormat('d/m/Y') . ($firstSessionTime ? ' Pukul ' . substr($firstSessionTime, 0, 5) . ' WIB' : ''));

            // 1. Buat HANYA 1 TASK di Penugasan Tim jika opsi dicentang (mencegah spam tiket per hari)
            if ($createTask && !empty($data['project_id'])) {
                $taskDesc = !empty($data['description']) ? trim(preg_replace('/(\[Dibuat otomatis dari Jadwal[^\]]*\]|Task dibuat dari jadwal:[^\n\r]*)/i', '', $data['description'])) : null;
                $taskDesc = $taskDesc !== '' ? $taskDesc : null;

                $task = Task::create([
                    'title'         => $data['title'],
                    'project_id'    => $data['project_id'],
                    'engineer_id'   => !empty($allAssignedEngineerIds) ? $allAssignedEngineerIds[0] : null,
                    'priority'      => $taskPriority,
                    'status'        => 'Assigned',
                    'progress'      => 0,
                    'attachments'   => 0,
                    'start_date'    => $firstDate,
                    'deadline'      => $lastDate . ' ' . $deadlineTime,
                    'deadline_time' => $firstSessionTime ? substr($firstSessionTime, 0, 5) . ':00' : null,
                    'description'   => $taskDesc,
                    'created_by'    => auth()->id(),
                ]);

                if (Schema::hasTable('task_user') && !empty($allAssignedEngineerIds)) {
                    $task->engineers()->sync($allAssignedEngineerIds);
                }

                // Kirim 1 notifikasi penugasan task per engineer
                foreach ($allAssignedEngineerIds as $engId) {
                    \App\Models\Notification::create([
                        'user_id' => (int) $engId,
                        'title'   => 'Task Baru dari Jadwal: ' . $data['title'],
                        'message' => 'Tiket pekerjaan baru telah dibuat dari jadwal oleh ' . $creatorName . ' (Periode: ' . $dateRangeLabel . ', Prioritas: ' . $taskPriority . '). Silakan proses di menu Penugasan Tim.',
                        'url'     => route('tasks.index'),
                        'is_read' => false,
                    ]);
                }
            }

            // 2. Kirim 1 notifikasi agenda jadwal per engineer
            $notifTitle = ($data['category'] ?? '') === 'Day Off' 
                ? 'Jadwal Day Off / Cuti: ' . $data['title'] 
                : 'Agenda Jadwal Baru: ' . $data['title'];
            
            $notifMsg = 'Anda dijadwalkan oleh ' . $creatorName . ' pada: "' . $data['title'] . '" (' . $dateRangeLabel . ').';

            foreach ($allAssignedEngineerIds as $engId) {
                \App\Models\Notification::create([
                    'user_id' => (int) $engId,
                    'title'   => $notifTitle,
                    'message' => $notifMsg,
                    'url'     => route('schedules.index'),
                    'is_read' => false,
                ]);
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'   => true,
                    'message'   => count($createdSchedules) . ' jadwal berhasil dibuat!',
                    'schedule'  => $createdSchedules[0] ?? null,
                    'schedules' => $createdSchedules,
                ], 201);
            }

            return redirect()->route('schedules.index')
                ->with('success', 'Jadwal tim berhasil ditambahkan!');
                
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Gagal menyimpan jadwal: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->route('schedules.index')
                ->with('error', 'Gagal menyimpan jadwal!');
        }
    }

    /**
     * Update the specified schedule.
     */
    public function update(ScheduleRequest $request, Schedule $schedule)
    {
        try {
            $user = auth()->user();
            $isMaintenance = ScopeHelper::isMaintenance($user);
            $isSusanto    = str_contains(strtolower($user->name ?? ''), 'susanto') || $user->hasAnyRole(['Division Head', 'Head Divisi', 'Group Leader', 'HD / Direktur', 'Group Leader Delivery & Operation', 'Group Leader Commercial & Solution']);
            $isHariyadi   = str_contains(strtolower($user->name ?? ''), 'hariyadi') || $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']);
            $isExecutive  = $isSusanto || $isHariyadi || ScopeHelper::isExecutive($user) || ScopeHelper::isGroupLeader($user);
            $isArchitect  = $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA']);
            $canManageSchedule = !$isExecutive && ($isMaintenance || ScopeHelper::canManageSchedules($user) || $isArchitect || $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA', 'Presales', 'Pre-Sales', 'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development']));

            if (!$canManageSchedule) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['message' => 'Anda tidak memiliki hak akses untuk mengubah jadwal. Hanya Lead Engineer / Manajerial yang dapat mengatur jadwal.'], 403);
                }
                return redirect()->route('schedules.index')->with('error', 'Anda tidak memiliki hak akses untuk mengubah jadwal.');
            }

            $data = $request->validated();
            $hasScheduleUser = Schema::hasTable('schedule_user');

            // Kelola category & project 'other' / Day Off jika diedit
            // Kelola category & project 'other' / Day Off / Meeting (Meeting internal tidak dimasukkan ke tabel projects)
            $data['category'] = $request->input('category', $schedule->category ?? 'Meeting');
            if ($data['category'] === 'Day Off' || $data['category'] === 'Meeting' || in_array(strtoupper(trim($request->input('new_project_name', ''))), ['DAY OFF', 'DAY OFF / CUTI', 'CUTI'])) {
                $data['project_id'] = null;
                if (!empty($request->input('new_project_name')) && empty($data['title'])) {
                    $data['title'] = trim($request->input('new_project_name'));
                }
            } elseif ($request->input('project_id') === 'other' || !empty($request->input('new_project_name'))) {
                $data['project_id'] = null;
                if (!empty($request->input('new_project_name')) && empty($data['title'])) {
                    $data['title'] = trim($request->input('new_project_name'));
                }
            }
            unset($data['new_project_name']);

            if (empty($data['end_time']) && !empty($data['start_time'])) {
                $data['end_time'] = $data['start_time'];
            }

            $rawEngineerIds = $request->input('engineer_ids', []);
            if (empty($rawEngineerIds) && !empty($data['engineer_id'])) {
                $rawEngineerIds = [$data['engineer_id']];
            }
            $engineerIds = array_values(array_unique(array_filter(array_map('intval', (array) $rawEngineerIds))));
            if (!empty($engineerIds)) {
                $data['engineer_id'] = $engineerIds[0];
                if ($hasScheduleUser) {
                    $schedule->engineers()->sync($engineerIds);
                }
            }
            unset($data['engineer_ids']);

            $oldTitle = $schedule->getOriginal('title');
            $oldProjectId = $schedule->getOriginal('project_id');

            $schedule->update($data);
            $withRelations = ['project', 'engineer', 'creator'];
            if ($hasScheduleUser) {
                $withRelations[] = 'engineers';
            }
            $schedule->load($withRelations);

            $engineerIdsList = array_values(array_unique(array_filter(array_map('intval', (array) (
                $hasScheduleUser && $schedule->relationLoaded('engineers')
                    ? $schedule->engineers->pluck('id')->toArray()
                    : ($schedule->engineer_id ? [$schedule->engineer_id] : [])
            )))));
            $engineersList = $hasScheduleUser && $schedule->relationLoaded('engineers')
                ? $schedule->engineers->map(fn($e) => ['id' => $e->id, 'name' => $e->name, 'position' => $e->position ?? ''])->toArray()
                : ($schedule->engineer ? [['id' => $schedule->engineer->id, 'name' => $schedule->engineer->name, 'position' => $schedule->engineer->position ?? '']] : []);

            // Sync / Update Task jika agenda ini memiliki task terkait atau kategori Task/Kegiatan
            $deadlineTime = $schedule->start_time ? substr($schedule->start_time, 0, 5) . ':00' : '23:59:00';
            $dateStr = $schedule->date ? $schedule->date->format('Y-m-d') : now()->toDateString();
            
            // Cari task lama berdasarkan judul lama atau judul baru
            $task = null;
            if ($oldTitle) {
                $task = Task::where('title', $oldTitle)
                    ->where('project_id', $oldProjectId)
                    ->first();

                if (!$task) {
                    $task = Task::where('title', $oldTitle)->first();
                }
            }

            if (!$task) {
                $task = Task::where('title', $schedule->title)
                    ->where('project_id', $schedule->project_id)
                    ->first();
            }

            $catLower = strtolower($schedule->category ?? '');
            $titleLower = strtolower($schedule->title ?? '');
            $isMeetingOrDayOff = in_array($schedule->category, ['Meeting', 'Day Off', 'Meeting Klien / Principal', 'Sesi PoC & Lab', 'PoC & Demo', 'Cuti'])
                || str_contains($catLower, 'meeting')
                || str_contains($catLower, 'day off')
                || str_contains($catLower, 'cuti')
                || str_contains($catLower, 'libur')
                || str_contains($catLower, 'rapat')
                || str_contains($titleLower, 'day off')
                || str_contains($titleLower, 'dayoff')
                || str_contains($titleLower, 'cuti')
                || str_contains($titleLower, 'meeting');

            if ($isMeetingOrDayOff) {
                // Jika jadwal diubah menjadi Meeting atau Day Off, hapus task penugasan tim terkait agar tidak muncul lagi di menu Penugasan Tim
                if ($task) {
                    $task->delete();
                }
                Task::where('title', $schedule->title)
                    ->when(!empty($oldTitle), fn($q) => $q->orWhere('title', $oldTitle))
                    ->delete();
            } else {
                // Kategori adalah Task / Kegiatan / Preventive Maintenance
                $cleanScheduleDesc = $schedule->description ? trim(preg_replace('/(\[Dibuat otomatis dari Jadwal[^\]]*\]|Task dibuat dari jadwal:[^\n\r]*)/i', '', $schedule->description)) : null;
                $cleanScheduleDesc = $cleanScheduleDesc !== '' ? $cleanScheduleDesc : null;

                if ($task) {
                    $cleanTaskDesc = $task->description ? trim(preg_replace('/(\[Dibuat otomatis dari Jadwal[^\]]*\]|Task dibuat dari jadwal:[^\n\r]*)/i', '', $task->description)) : null;
                    $cleanTaskDesc = $cleanTaskDesc !== '' ? $cleanTaskDesc : null;

                    // Update task yang sudah ada (termasuk rename judul baru)
                    $taskUpdateData = [
                        'title'         => $schedule->title,
                        'deadline'      => $dateStr . ' ' . $deadlineTime,
                        'deadline_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) . ':00' : null,
                        'engineer_id'   => $schedule->engineer_id,
                        'description'   => $cleanScheduleDesc ?: ($cleanTaskDesc ?: null),
                    ];

                    if (!empty($schedule->project_id)) {
                        $taskUpdateData['project_id'] = $schedule->project_id;
                    }

                    $task->update($taskUpdateData);

                    if (Schema::hasTable('task_user') && !empty($engineerIdsList)) {
                        $task->engineers()->sync($engineerIdsList);
                    }
                } elseif ((in_array($schedule->category, ['Task', 'Kegiatan', 'Preventive Maintenance']) || $request->boolean('create_task')) && !empty($schedule->project_id)) {
                    // Buat task baru hanya jika memang belum pernah ada, kategori adalah Task, dan project_id tidak null
                    $task = Task::create([
                        'title'         => $schedule->title,
                        'project_id'    => $schedule->project_id,
                        'engineer_id'   => $schedule->engineer_id,
                        'priority'      => $request->input('task_priority', 'High'),
                        'status'        => 'Assigned',
                        'progress'      => 0,
                        'attachments'   => 0,
                        'deadline'      => $dateStr . ' ' . $deadlineTime,
                        'deadline_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) . ':00' : null,
                        'description'   => $cleanScheduleDesc ?: null,
                        'created_by'    => auth()->id(),
                    ]);

                    if (Schema::hasTable('task_user') && !empty($engineerIdsList)) {
                        $task->engineers()->sync($engineerIdsList);
                    }
                }
            }

            // Sync personil ke ManagedServicePmCycle jika kategori Preventive Maintenance
            if ($schedule->category === 'Preventive Maintenance' && !empty($schedule->project_id)) {
                $engId = $schedule->engineer_id ?: (!empty($engineerIdsList) ? $engineerIdsList[0] : null);
                if ($engId && Schema::hasTable('managed_service_pm_cycles')) {
                    $cycle = null;
                    if ($schedule->date) {
                        $cycle = \App\Models\ManagedServicePmCycle::where('project_id', $schedule->project_id)
                            ->where('scheduled_date', $schedule->date->toDateString())
                            ->first();
                    }
                    if (!$cycle) {
                        $cycle = \App\Models\ManagedServicePmCycle::where('project_id', $schedule->project_id)
                            ->where('cycle_label', 'like', "%{$schedule->title}%")
                            ->first();
                    }
                    if (!$cycle) {
                        $cycle = \App\Models\ManagedServicePmCycle::where('project_id', $schedule->project_id)
                            ->where('activity_status', '!=', 'Completed')
                            ->whereNull('assigned_engineer_id')
                            ->first();
                    }
                    if ($cycle) {
                        $cycle->update(['assigned_engineer_id' => $engId]);
                    }
                }
            }

            // Kirim notifikasi ke seluruh engineer jika agenda diperbarui
            $creator = auth()->user();
            $creatorName = $creator ? $creator->name : 'Team Leader';
            $notifTitle = $schedule->category === 'Day Off' ? 'Pembaruan Jadwal Day Off: ' . $schedule->title : 'Pembaruan Agenda: ' . $schedule->title;
            foreach ($engineerIdsList as $engId) {
                \App\Models\Notification::create([
                    'user_id' => (int) $engId,
                    'title'   => $notifTitle,
                    'message' => 'Agenda "' . $schedule->title . '" telah diperbarui oleh ' . $creatorName . ' (' . ($schedule->date ? $schedule->date->format('d/m/Y') : '-') . ($schedule->start_time ? ' pukul ' . substr($schedule->start_time, 0, 5) . ' WIB' : '') . ').',
                    'url'     => route('schedules.index'),
                    'is_read' => false,
                ]);
            }

            $response = [
                'id' => $schedule->id,
                'title' => $schedule->title,
                'category' => $schedule->category ?? 'Meeting',
                'project_id' => $schedule->project_id,
                'engineer_id' => $schedule->engineer_id,
                'engineer_ids' => $engineerIdsList,
                'date' => $schedule->date ? $schedule->date->format('Y-m-d') : '',
                'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : '',
                'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : '',
                'location' => $schedule->location,
                'description' => $schedule->description,
                'project' => $schedule->project ? [
                    'id' => $schedule->project->id,
                    'name' => $schedule->project->name,
                ] : null,
                'engineer' => $schedule->engineer ? [
                    'id' => $schedule->engineer->id,
                    'name' => $schedule->engineer->name,
                ] : null,
                'engineers' => $engineersList,
            ];

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json($response);
            }

            return redirect()->route('schedules.index')
                ->with('success', 'Jadwal berhasil diperbarui!');
                
        } catch (\Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Gagal memperbarui jadwal: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->route('schedules.index')
                ->with('error', 'Gagal memperbarui jadwal!');
        }
    }

    /**
     * Remove the specified schedule.
     */
    public function destroy(Schedule $schedule)
    {
        try {
            $user = auth()->user();
            $isMaintenance = ScopeHelper::isMaintenance($user);
            $isSusanto    = str_contains(strtolower($user->name ?? ''), 'susanto') || $user->hasAnyRole(['Division Head', 'Head Divisi', 'Group Leader', 'HD / Direktur', 'Group Leader Delivery & Operation', 'Group Leader Commercial & Solution']);
            $isHariyadi   = str_contains(strtolower($user->name ?? ''), 'hariyadi') || $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']);
            $isExecutive  = $isSusanto || $isHariyadi || ScopeHelper::isExecutive($user) || ScopeHelper::isGroupLeader($user);
            $isArchitect  = $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA']);
            $canManageSchedule = !$isExecutive && ($isMaintenance || ScopeHelper::canManageSchedules($user) || $isArchitect || $user->hasAnyRole(['Solution Architect', 'Solutions Architect', 'SA', 'Presales', 'Pre-Sales', 'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development']));

            if (!$canManageSchedule) {
                if (request()->wantsJson() || request()->ajax()) {
                    return response()->json(['message' => 'Anda tidak memiliki hak akses untuk menghapus jadwal. Hanya Lead Engineer / Manajerial yang dapat menghapus jadwal.'], 403);
                }
                return redirect()->route('schedules.index')->with('error', 'Anda tidak memiliki hak akses untuk menghapus jadwal.');
            }

            $title = $schedule->title;
            $cleanTitle = trim($title);
            $projectId = $schedule->project_id;
            $isTaskRelated = in_array($schedule->category, ['Task', 'Kegiatan', 'Preventive Maintenance', 'Ticket']);

            // 1. Cari task yang terkait dengan jadwal ini dan hapus permanen
            $taskQuery = Task::withTrashed()
                ->where(function($q) use ($title, $cleanTitle, $projectId) {
                    $q->where('title', $title)
                      ->orWhere('title', $cleanTitle)
                      ->orWhereRaw('LOWER(TRIM(title)) = ?', [strtolower($cleanTitle)]);
                    
                    if (!empty($projectId)) {
                        $q->orWhere(function($sq) use ($projectId, $cleanTitle) {
                            $sq->where('project_id', $projectId)
                               ->where(function($ssq) use ($cleanTitle) {
                                   $ssq->where('title', $cleanTitle)
                                       ->orWhereRaw('LOWER(TRIM(title)) = ?', [strtolower($cleanTitle)]);
                               });
                        });
                    }
                });

            $matchedTasks = $taskQuery->get();
            foreach ($matchedTasks as $t) {
                if (Schema::hasTable('task_user')) {
                    $t->engineers()->detach();
                }
                $t->forceDelete();
            }

            // Sinkronisasi hapus task di `ipnet-db` jika ada
            try {
                \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.task_user WHERE task_id IN (SELECT id FROM `ipnet-db`.tasks WHERE LOWER(TRIM(title)) = ?)", [strtolower($cleanTitle)]);
                \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.tasks WHERE LOWER(TRIM(title)) = ?", [strtolower($cleanTitle)]);
            } catch (\Exception $e) {}

            // 2. Hapus jadwal secara permanen (forceDelete)
            // Jika request meminta delete_all_series ATAU kategori adalah Task/Kegiatan, hapus seluruh rangkaian tanggal agenda ini
            $deleteAllSeries = request()->boolean('delete_all_series') || $isTaskRelated;

            $schedQuery = Schedule::withTrashed();
            if ($deleteAllSeries) {
                $schedQuery->where(function($q) use ($title, $cleanTitle, $projectId) {
                    $q->where('title', $title)
                      ->orWhere('title', $cleanTitle)
                      ->orWhereRaw('LOWER(TRIM(title)) = ?', [strtolower($cleanTitle)]);
                    if (!empty($projectId)) {
                        $q->where('project_id', $projectId);
                    }
                });
            } else {
                $schedQuery->where('id', $schedule->id);
            }

            if (Schema::hasTable('schedule_user')) {
                $sIds = (clone $schedQuery)->pluck('id')->toArray();
                if (!empty($sIds)) {
                    \Illuminate\Support\Facades\DB::table('schedule_user')->whereIn('schedule_id', $sIds)->delete();
                }
            }

            $schedQuery->forceDelete();

            // Sinkronisasi hapus schedule di `ipnet-db` jika ada
            try {
                if ($deleteAllSeries) {
                    \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.schedule_user WHERE schedule_id IN (SELECT id FROM `ipnet-db`.schedules WHERE LOWER(TRIM(title)) = ?)", [strtolower($cleanTitle)]);
                    \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.schedules WHERE LOWER(TRIM(title)) = ?", [strtolower($cleanTitle)]);
                } else {
                    \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.schedule_user WHERE schedule_id = ?", [$schedule->id]);
                    \Illuminate\Support\Facades\DB::statement("DELETE FROM `ipnet-db`.schedules WHERE id = ?", [$schedule->id]);
                }
            } catch (\Exception $e) {}

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Jadwal dan task penugasan terkait berhasil dihapus!'
                ]);
            }

            return redirect()->route('schedules.index')
                ->with('success', 'Jadwal dan task penugasan terkait berhasil dihapus!');
                
        } catch (\Exception $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus jadwal: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->route('schedules.index')
                ->with('error', 'Gagal menghapus jadwal!');
        }
    }

    /**
     * Get calendar data for FullCalendar.
     */
    public function getCalendarData(Request $request)
    {
        try {
            $user = auth()->user();
            $start = $request->get('start', now()->startOfWeek()->toDateString());
            $end = $request->get('end', now()->endOfWeek()->toDateString());
            
            $scopeIds = ScopeHelper::getScopeUserIds($user);
            $hasScheduleUser = Schema::hasTable('schedule_user');
            $canSeeUnassigned = ScopeHelper::isGlobal($user)
                || ScopeHelper::isManagerial($user)
                || ScopeHelper::isTeamLeader($user)
                || ScopeHelper::isMaintenance($user);
            
            $activeTaskTitles = Task::pluck('title')->map(fn($t) => strtolower(trim($t)))->filter()->unique()->toArray();

            $schedules = Schedule::with(['project', 'engineer'])
                ->when($scopeIds !== null, function($query) use ($scopeIds, $hasScheduleUser, $canSeeUnassigned) {
                    return $query->where(function($q) use ($scopeIds, $hasScheduleUser, $canSeeUnassigned) {
                        if (count($scopeIds) === 1) {
                            $q->where('engineer_id', $scopeIds[0]);
                            if ($hasScheduleUser) {
                                $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $scopeIds[0]));
                            }
                        } else {
                            $q->whereIn('engineer_id', $scopeIds);
                            if ($hasScheduleUser) {
                                $q->orWhereHas('engineers', fn($sq) => $sq->whereIn('users.id', $scopeIds));
                            }
                        }
                        if ($canSeeUnassigned) {
                            $q->orWhereNull('engineer_id');
                        }
                    });
                })
                ->whereBetween('date', [$start, $end])
                ->get()
                ->filter(function($schedule) use ($activeTaskTitles) {
                    if (in_array($schedule->category, ['Task', 'Kegiatan'])) {
                        return in_array(strtolower(trim($schedule->title)), $activeTaskTitles);
                    }
                    return true;
                })
                ->values()
                ->map(function($schedule) {
                    return [
                        'id' => $schedule->id,
                        'title' => $schedule->title,
                        'start' => $schedule->date . 'T' . $schedule->start_time,
                        'end' => $schedule->date . 'T' . $schedule->end_time,
                        'project' => $schedule->project->name ?? '',
                        'engineer' => $schedule->engineer->name ?? '',
                        'location' => $schedule->location,
                        'backgroundColor' => '#C81E2C',
                        'borderColor' => '#C81E2C',
                    ];
                });

            return response()->json($schedules);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal mengambil data kalender: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get schedules for a specific week.
     */
    public function getSchedulesForWeek(Request $request)
    {
        try {
            $user = auth()->user();
            $weekStart = $request->get('week_start', now()->startOfWeek()->toDateString());
            $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
            $scopeIds = ScopeHelper::getScopeUserIds($user);
            
            $activeTaskTitles = Task::pluck('title')->map(fn($t) => strtolower(trim($t)))->filter()->unique()->toArray();

            $schedules = Schedule::with(['project', 'engineer'])
                ->when($scopeIds !== null, function($query) use ($scopeIds) {
                    return count($scopeIds) === 1
                        ? $query->where('engineer_id', $scopeIds[0])
                        : $query->whereIn('engineer_id', $scopeIds);
                })
                ->whereBetween('date', [$weekStart, $weekEnd])
                ->get()
                ->filter(function($schedule) use ($activeTaskTitles) {
                    if (in_array($schedule->category, ['Task', 'Kegiatan'])) {
                        return in_array(strtolower(trim($schedule->title)), $activeTaskTitles);
                    }
                    return true;
                })
                ->values()
                ->map(function($schedule) {
                    return [
                        'id' => $schedule->id,
                        'title' => $schedule->title,
                        'date' => $schedule->date->format('Y-m-d'),
                        'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : '',
                        'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : '',
                        'location' => $schedule->location,
                        'project_id' => $schedule->project_id,
                        'engineer_id' => $schedule->engineer_id,
                        'project' => $schedule->project ? [
                            'id' => $schedule->project->id,
                            'name' => $schedule->project->name,
                        ] : null,
                        'engineer' => $schedule->engineer ? [
                            'id' => $schedule->engineer->id,
                            'name' => $schedule->engineer->name,
                        ] : null,
                    ];
                });

            return response()->json($schedules);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal mengambil data mingguan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export schedules to Excel with Daily, Weekly, and Monthly sheets.
     */
    public function exportExcel(Request $request, ScheduleExportService $exportService)
    {
        try {
            $user = auth()->user();
            $isCommercial = $user->hasAnyRole(['Sales', 'Account Manager', 'BusDev', 'BDM', 'Business Development', 'CRO', 'Customer Relation Officer']);
            $isLead = ScopeHelper::isManagerial($user) || $isCommercial;
            $scopeIds = ScopeHelper::getScopeUserIds($user);
            $engineerId = $request->get('engineer_id');

            $schedulesQuery = Schedule::with(['project', 'engineer', 'creator']);
            if ($isCommercial) {
                $presalesUserIds = \App\Models\User::role([
                    'Presales', 'Pre-Sales', 'Solution Architect', 'Solutions Architect',
                    'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'CRO'
                ])->pluck('id')->toArray();

                $schedulesQuery->where(function($q) use ($presalesUserIds, $user) {
                    $q->whereIn('engineer_id', $presalesUserIds)
                      ->orWhere('created_by', $user->id)
                      ->orWhereHas('creator', fn($cq) => $cq->role(['Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'Presales', 'Solution Architect']));
                    if (Schema::hasTable('schedule_user')) {
                        $q->orWhereHas('engineers', fn($sq) => $sq->whereIn('users.id', $presalesUserIds));
                    }
                });
            } elseif ($scopeIds !== null) {
                $schedulesQuery->when(count($scopeIds) === 1, fn($q) => $q->where('engineer_id', $scopeIds[0]), fn($q) => $q->whereIn('engineer_id', $scopeIds));
            }

            if ($isLead && $engineerId) {
                $schedulesQuery->where(function($q) use ($engineerId) {
                    $q->where('engineer_id', $engineerId);
                    if (Schema::hasTable('schedule_user')) {
                        $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $engineerId));
                    }
                });
            }
            $schedules = $schedulesQuery->get();

            $engineerFilterName = null;
            if ($engineerId) {
                $engUser = User::find($engineerId);
                if ($engUser) {
                    $engineerFilterName = $engUser->name;
                }
            }

            $spreadsheet = $exportService->generate($schedules, $engineerFilterName);

            $filename = 'Jadwal_Kerja_' . date('Y-m-d_H-i-s') . '.xlsx';

            $response = new StreamedResponse(function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            });

            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $response->headers->set('Content-Disposition', 'attachment;filename="' . $filename . '"');
            $response->headers->set('Cache-Control', 'max-age=0');

            return $response;

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengeksport data jadwal: ' . $e->getMessage());
        }
    }

    /**
     * Export schedules to PDF Document.
     */
    public function exportPdf(Request $request, ScheduleExportService $exportService)
    {
        try {
            $user = auth()->user();
            $isCommercial = $user->hasAnyRole(['Sales', 'Account Manager', 'BusDev', 'BDM', 'Business Development', 'CRO', 'Customer Relation Officer']);
            $isLead = ScopeHelper::isManagerial($user) || $isCommercial;
            $scopeIds = ScopeHelper::getScopeUserIds($user);
            $engineerId = $request->get('engineer_id');

            $schedulesQuery = Schedule::with(['project', 'engineer', 'creator']);
            if ($isCommercial) {
                $presalesUserIds = \App\Models\User::role([
                    'Presales', 'Pre-Sales', 'Solution Architect', 'Solutions Architect',
                    'Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'CRO'
                ])->pluck('id')->toArray();

                $schedulesQuery->where(function($q) use ($presalesUserIds, $user) {
                    $q->whereIn('engineer_id', $presalesUserIds)
                      ->orWhere('created_by', $user->id)
                      ->orWhereHas('creator', fn($cq) => $cq->role(['Sales', 'Account Manager', 'BDM', 'BusDev', 'Business Development', 'Presales', 'Solution Architect']));
                    if (Schema::hasTable('schedule_user')) {
                        $q->orWhereHas('engineers', fn($sq) => $sq->whereIn('users.id', $presalesUserIds));
                    }
                });
            } elseif ($scopeIds !== null) {
                $schedulesQuery->when(count($scopeIds) === 1, fn($q) => $q->where('engineer_id', $scopeIds[0]), fn($q) => $q->whereIn('engineer_id', $scopeIds));
            }

            if ($isLead && $engineerId) {
                $schedulesQuery->where(function($q) use ($engineerId) {
                    $q->where('engineer_id', $engineerId);
                    if (Schema::hasTable('schedule_user')) {
                        $q->orWhereHas('engineers', fn($sq) => $sq->where('users.id', $engineerId));
                    }
                });
            }
            $schedules = $schedulesQuery->get();

            $engineerFilterName = null;
            if ($engineerId) {
                $engUser = User::find($engineerId);
                if ($engUser) {
                    $engineerFilterName = $engUser->name;
                }
            }

            $pdf = $exportService->generatePdf($schedules, $engineerFilterName);
            $filename = 'Laporan_Jadwal_Kerja_' . date('Y-m-d_H-i-s') . '.pdf';

            return $pdf->download($filename);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengeksport PDF jadwal: ' . $e->getMessage());
        }
    }
}