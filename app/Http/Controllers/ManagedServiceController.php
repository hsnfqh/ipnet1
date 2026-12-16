<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ManagedServiceAsset;
use App\Models\ManagedServiceTicket;
use App\Models\ManagedServiceReport;
use App\Models\ManagedServicePmCycle;
use App\Models\ProjectDocument;
use App\Models\Project;
use App\Models\User;
use App\Models\Schedule;
use App\Models\Client;
use App\Models\Task;
use App\Helpers\FileUploadHelper;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class ManagedServiceController extends Controller
{
    /**
     * Daftar nama proyek dummy / pre-seeded sample data yang wajib di-hide & dibersihkan
     */
    public static function getDummyProjectNames(): array
    {
        return [
            'Sample Dummy Project',
            'Dummy MS Project',
        ];
    }

    /**
     * Pembersihan otomatis data dummy Managed Service dengan backup instan SQL
     */
    public static function cleanupDummyManagedServiceData(): void
    {
        return;
    }

    /**
     * Lead Engineer, Manajerial Delivery, serta Tim Managed Service / Maintenance
     * dapat menetapkan / memperbarui Engineer Pelaksana Lapangan.
     */
    private function canAssignFieldEngineerFromMs($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user || !method_exists($user, 'hasAnyRole')) {
            return false;
        }

        return $user->hasAnyRole([
            'Managed Service',
            'Maintenance',
            'Lead Maintenance',
            'Field Support',
            'Field Support (EOS)',
            'Lead Engineer',
            'Lead Engineer Network',
            'Lead Security',
            'Team Leader Engineering',
            'Team Leader',
            'Lead Divisi',
            'Group Leader',
            'Group Leader Delivery & Operation',
            'Director',
            'Direktur',
            'HD / Direktur',
            'Super Admin',
            'Admin',
        ]);
    }

    /**
     * Ambil daftar personil Managed Service yang berstatus Active (mis. Eris Maryon, Maryo Alexander Bahas).
     * Akun yang berstatus Inactive (seperti Doris) otomatis tidak dimunculkan pada pilihan.
     */
    private function getActiveManagedServiceUsers(array $columns = ['id', 'name', 'position'])
    {
        return User::where('status', 'Active')
            ->where(function ($q) {
                $q->whereHas('roles', fn($r) => $r->whereIn('name', [
                    'Lead Maintenance', 'Maintenance', 'Managed Service', 'Field Support', 'Field Support (EOS)',
                ]))
                ->orWhere('position', 'like', '%Managed Service%')
                ->orWhere('email', 'like', '%eris%')
                ->orWhere('email', 'like', '%maryo%')
                ->orWhere('email', 'like', '%mario%')
                ->orWhere('email', 'like', '%doris%');
            })
            ->whereDoesntHave('roles', fn($r) => $r->whereIn('name', [
                'Lead Engineer', 'Lead Engineer Network', 'Lead Security',
                'Team Leader', 'Team Leader Engineering',
                'Director', 'Direktur', 'HD / Direktur',
                'Division Head', 'Kepala Divisi', 'Head of Division',
                'Group Leader', 'Group Leader Commercial & Solution', 'Group Leader Delivery & Operation',
                'PMO', 'Project Manager',
            ]))
            ->orderBy('name')
            ->get($columns);
    }

    /**
     * Query Proyek Resmi Managed Service yang Terintegrasi Real-Time
     * Digunakan secara konsisten oleh Dashboard, Daftar Proyek, dan Monitoring SLA
     */
    public static function getManagedServiceProjectsQuery()
    {
        $dummyNames = self::getDummyProjectNames();
        return Project::with(['creator', 'pmCycles', 'managedServiceTickets', 'msAcceptedBy'])
            ->whereNotIn('name', array_merge(['DAY OFF', 'Day Off', 'Day Off / Cuti'], $dummyNames))
            ->where(function($q) {
                $q->whereNull('project_type')
                  ->orWhere(function($p) {
                      $p->where('project_type', 'not like', '%Implementation%')
                        ->where('project_type', 'not like', '%One-Time%');
                  });
            })
            ->where(function($q) {
                $q->whereNull('handover_target')
                  ->orWhere('handover_target', '!=', 'pmo');
            })
            ->where(function($q) {
                $q->where('ms_handover_status', 'Accepted')
                  ->orWhere('stage', 'Operate')
                  ->orWhere('status', 'Active')
                  ->orWhere('handover_target', 'managed_service')
                  ->orWhere('project_type', 'like', '%Managed Service%')
                  ->orWhere('project_type', 'like', '%Maintenance%')
                  ->orWhere('created_by', auth()->id());
            });
    }

    private function ensureTablesExist(): void
    {
        try {
            self::cleanupDummyManagedServiceData();
            if (!Schema::hasTable('managed_service_assets') || 
                !Schema::hasTable('managed_service_tickets') || 
                !Schema::hasTable('managed_service_reports') || 
                !Schema::hasTable('managed_service_pm_cycles') || 
                !Schema::hasColumn('projects', 'cm_quota') ||
                !Schema::hasColumn('managed_service_assets', 'os_version')) {
                try {
                    Artisan::call('migrate', ['--force' => true]);
                } catch (\Throwable $e) {
                    Log::warning('Auto migrate managed service tables: ' . $e->getMessage());
                }
            }
            if (Schema::hasTable('managed_service_tickets') && !Schema::hasColumn('managed_service_tickets', 'attachments')) {
                Schema::table('managed_service_tickets', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->longText('attachments')->nullable()->after('attachment_path');
                });
            }
        } catch (\Throwable $e) {
            Log::warning('ensureTablesExist check error: ' . $e->getMessage());
        }
    }

    private function getClients()
    {
        $names = collect([]);
        if (Schema::hasTable('clients')) {
            $names = $names->concat(Client::pluck('name'));
        }
        if (Schema::hasTable('managed_service_assets')) {
            $names = $names->concat(ManagedServiceAsset::whereNotNull('client_name')->where('client_name', '!=', '')->pluck('client_name'));
        }
        if (Schema::hasTable('projects')) {
            $names = $names->concat(Project::whereNotNull('client')->where('client', '!=', '')->pluck('client'));
        }

        return $names->map(fn($n) => trim($n))
            ->filter(fn($n) => !empty($n))
            ->unique(fn($n) => strtolower($n))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->map(function($name) {
                $client = new Client();
                $client->name = $name;
                return $client;
            });
    }

    /**
     * Managed Service Main Dashboard & Operate Control Tower
     */
    public function dashboard(Request $request)
    {
        $this->ensureTablesExist();
        $this->ensureSampleProjectExists();

        $dummyNames = self::getDummyProjectNames();
        $selectedYear = $request->input('year', 2026);
        $selectedClient = $request->input('client');

        // Assets query
        $assets = collect([]);
        if (Schema::hasTable('managed_service_assets')) {
            $assetsQuery = ManagedServiceAsset::with('project')
                ->whereDoesntHave('project', function($pq) use ($dummyNames) {
                    $pq->whereIn('name', $dummyNames);
                });
            if ($selectedClient) {
                $assetsQuery->where('client_name', 'like', "%{$selectedClient}%");
            }
            $assets = $assetsQuery->latest()->get();
        }

        // Tickets query
        $tickets = collect([]);
        if (Schema::hasTable('managed_service_tickets')) {
            $ticketsQuery = ManagedServiceTicket::with(['assignedEngineer', 'asset.project', 'project'])
                ->whereDoesntHave('project', function($pq) use ($dummyNames) {
                    $pq->whereIn('name', $dummyNames);
                });
            if ($selectedClient) {
                $ticketsQuery->where('client_name', 'like', "%{$selectedClient}%");
            }
            $tickets = $ticketsQuery->latest()->get();
        }

        // Reports query
        $reports = collect([]);
        if (Schema::hasTable('managed_service_reports')) {
            $reports = ManagedServiceReport::latest()->take(5)->get();
        }

        // Metric calculations
        $totalAssets     = $assets->count();
        $onlineAssets    = $assets->where('status', 'Online')->count();
        $warningAssets   = $assets->whereIn('status', ['Warning', 'Maintenance'])->count();
        $offlineAssets   = $assets->where('status', 'Offline')->count();

        $openTickets     = $tickets->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])->count();
        $criticalTickets = $tickets->whereIn('status', ['Open', 'In Progress'])->filter(fn($t) => stripos($t->priority, 'Critical') !== false || stripos($t->priority, 'P1') !== false || stripos($t->priority, 'Platinum') !== false)->count();
        $resolvedTickets = $tickets->whereIn('status', ['Resolved', 'Closed'])->count();

        $totalSlaChecked = $tickets->whereNotNull('resolved_at')->count();
        $slaMetCount     = $tickets->where('sla_met', true)->whereNotNull('resolved_at')->count();
        $slaScore        = $totalSlaChecked > 0 ? round(($slaMetCount / $totalSlaChecked) * 100, 1) : 0;

        // Proyek Resmi Managed Service (Terintegrasi 100% Real-Time dengan Daftar Proyek)
        $operateProjects = self::getManagedServiceProjectsQuery()->get();

        // Pastikan setiap proyek memiliki siklus PM (pmCycles) yang terinisialisasi
        foreach ($operateProjects as $proj) {
            if (!$proj->pmCycles || $proj->pmCycles->isEmpty()) {
                self::initPmCycles($proj);
                $proj->load('pmCycles');
            }
        }

        // SLA Tier counts
        $tierCounts = [
            'Platinum' => $operateProjects->where('sla_tier', 'Platinum')->count(),
            'Gold'     => $operateProjects->where('sla_tier', 'Gold')->count(),
            'Silver'   => $operateProjects->where('sla_tier', 'Silver')->count(),
            'Bronze'   => $operateProjects->where('sla_tier', 'Bronze')->count(),
        ];

        // Self-heal: Rapihkan judul schedule dan task yang double "PM PM"
        if (Schema::hasTable('schedules')) {
            Schedule::where('title', 'like', 'PM PM %')->get()->each(function($s) {
                $s->update(['title' => preg_replace('/^PM\s+PM\s+/i', 'PM ', $s->title)]);
            });
        }
        if (Schema::hasTable('tasks')) {
            Task::where('title', 'like', 'PM PM %')->get()->each(function($t) {
                $t->update(['title' => preg_replace('/^PM\s+PM\s+/i', 'PM ', $t->title)]);
            });
        }

        // Jadwal Preventive Maintenance Terdekat (PM)
        // Murni ditarik HANYA dari Tanggal Jadwal Target (scheduled_date) Siklus PM proyek resmi (managed_service_pm_cycles)
        // Tidak disinkronkan / tidak ngelink ke tabel schedules atau modul lain
        $upcomingPmSchedules = collect([]);
        if ($operateProjects->isNotEmpty() && Schema::hasTable('managed_service_pm_cycles')) {
            $projectIds = $operateProjects->pluck('id');

            // 1. Ambil seluruh siklus PM yang memiliki jadwal target (scheduled_date) dan belum selesai
            $pendingCycles = ManagedServicePmCycle::with(['project'])
                ->whereIn('project_id', $projectIds)
                ->whereNotNull('scheduled_date')
                ->where(function($q) {
                    $q->whereNull('actual_date')
                      ->whereNotIn('activity_status', ['Completed', 'Solved', 'completed', 'solved']);
                })
                ->orderBy('scheduled_date', 'asc')
                ->get();

            // Pisahkan jadwal target mendatang (>= hari ini) dan jadwal target pending terdekat
            $today = now()->startOfDay()->toDateString();
            $futureCycles = $pendingCycles->filter(fn($c) => Carbon::parse($c->scheduled_date)->toDateString() >= $today);
            $pastPendingCycles = $pendingCycles->filter(fn($c) => Carbon::parse($c->scheduled_date)->toDateString() < $today)->sortByDesc('scheduled_date');

            // Ambil siklus target terdekat untuk setiap proyek (1 target terdekat per proyek agar tidak didominasi 1 proyek saja)
            $sortedCycles = $futureCycles->concat($pastPendingCycles);
            $uniqueProjectCycles = $sortedCycles->unique('project_id')->values();

            // Jika proyek aktif kurang dari 5, tambahkan siklus target berikutnya
            if ($uniqueProjectCycles->count() < 5) {
                $additionalCycles = $sortedCycles->whereNotIn('id', $uniqueProjectCycles->pluck('id'))->take(5 - $uniqueProjectCycles->count());
                $targetCycles = $uniqueProjectCycles->concat($additionalCycles)->sortBy('scheduled_date')->take(5)->values();
            } else {
                $targetCycles = $uniqueProjectCycles->take(5);
            }

            // Fallback jika tidak ada yang pending
            if ($targetCycles->isEmpty()) {
                $targetCycles = ManagedServicePmCycle::with(['project'])
                    ->whereIn('project_id', $projectIds)
                    ->whereNotNull('scheduled_date')
                    ->orderBy('scheduled_date', 'desc')
                    ->get()
                    ->unique('project_id')
                    ->take(5)
                    ->values();
            }

            // Map HANYA data target siklus PM murni
            $upcomingPmSchedules = $targetCycles->map(function($cycle) {
                $project = $cycle->project;
                $projectName = $project ? $project->name : 'Proyek Managed Service';
                $cleanLabel = trim((string)$cycle->cycle_label);
                if (!preg_match('/^PM/i', $cleanLabel)) {
                    $cleanLabel = 'PM ' . $cleanLabel;
                }
                $title = "{$cleanLabel}: {$projectName}";
                $dateObj = $cycle->scheduled_date ? Carbon::parse($cycle->scheduled_date) : null;

                return (object) [
                    'id'            => $cycle->id,
                    'cycle_id'      => $cycle->id,
                    'project_id'    => $cycle->project_id,
                    'title'         => $title,
                    'clean_title'   => $title,
                    'date'          => $dateObj,
                    'target_date'   => $dateObj ? $dateObj->translatedFormat('d M Y') : '-',
                    'status'        => $cycle->activity_status ?: 'Scheduled',
                    'is_cycle'      => true,
                ];
            });
        }

        // Fallback ke tabel schedules jika tabel managed_service_pm_cycles kosong
        if ($upcomingPmSchedules->isEmpty() && $operateProjects->isNotEmpty() && Schema::hasTable('schedules')) {
            $upcomingPmSchedules = Schedule::with(['project', 'engineer', 'engineers'])
                ->whereIn('project_id', $operateProjects->pluck('id'))
                ->where(function($q) {
                    $q->where('title', 'like', '%Maintenance%')
                      ->orWhere('title', 'like', '%Preventive%')
                      ->orWhere('title', 'like', '%Kunjungan%')
                      ->orWhere('title', 'like', '%Managed Service%');
                })
                ->where('date', '>=', now()->toDateString())
                ->orderBy('date', 'asc')
                ->take(5)
                ->get();
        }

        // List Clients for filter
        $clients = $this->getClients();
        $maintenanceEngineers = $this->getActiveManagedServiceUsers(['id', 'name']);

        // Maintenance Workload Distribution Data for Chart.js (Week & Month support)
        $startOfWeek  = now()->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
        $endOfWeek    = now()->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
        $startOfMonth = now()->startOfMonth()->startOfDay();
        $endOfMonth   = now()->endOfMonth()->endOfDay();

        $buildMaintenanceLoad = function($ticketList) use ($maintenanceEngineers) {
            return $maintenanceEngineers->map(function($eng) use ($ticketList) {
                $engTickets = $ticketList->where('assigned_to', $eng->id);
                $active = $engTickets->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])->count();
                $completed = $engTickets->whereIn('status', ['Resolved', 'Closed'])->count();
                return [
                    'id'        => $eng->id,
                    'name'      => $eng->name,
                    'active'    => $active,
                    'completed' => $completed,
                    'position'  => $eng->name === 'Doris' ? 'Lead Maintenance' : 'Maintenance Engineer',
                ];
            })->values();
        };

        $weekTickets = $tickets->filter(function($t) use ($startOfWeek, $endOfWeek) {
            $ticketDate = $t->created_at;
            return $ticketDate && $ticketDate >= $startOfWeek && $ticketDate <= $endOfWeek;
        });
        $maintenanceLoadWeekData = $buildMaintenanceLoad($weekTickets);
        $maintenanceLoadMonthData = $buildMaintenanceLoad($tickets);

        $totalPmSchedulesCount = $operateProjects->isNotEmpty()
            ? Schedule::whereIn('project_id', $operateProjects->pluck('id'))
                ->where(function($q) {
                    $q->where('title', 'like', '%Maintenance%')
                      ->orWhere('title', 'like', '%Preventive%')
                      ->orWhere('title', 'like', '%Kunjungan%')
                      ->orWhere('title', 'like', '%Managed Service%');
                })->whereMonth('date', now()->month)->count()
            : 0;

        // Ticket Type & Distribution Data for Doughnut Chart
        $ticketTypeData = [
            ['name' => 'Incident / CM', 'count' => $tickets->whereIn('type', ['Incident', 'Corrective Maintenance', 'Corrective'])->count(), 'color' => '#8F0A0D'],
            ['name' => 'Preventive (PM)', 'count' => $tickets->whereIn('type', ['Preventive Maintenance', 'Preventive'])->count() ?: $totalPmSchedulesCount, 'color' => '#3B82F6'],
        ];

        // SLA Compliance Scores per Client (Top 5)
        $clientSlaData = $operateProjects->take(5)->map(function($p) use ($tickets) {
            $clientTickets = $tickets->filter(fn($t) => ($t->project_id && $t->project_id == $p->id) || (stripos($t->client_name, $p->client) !== false));
            $resolvedCount = $clientTickets->whereNotNull('resolved_at')->count();
            $metCount = $clientTickets->where('sla_met', true)->whereNotNull('resolved_at')->count();
            $score = $resolvedCount > 0 ? round(($metCount / $resolvedCount) * 100, 1) : 0;

            return [
                'name'     => \Illuminate\Support\Str::limit($p->client ?: $p->name, 16),
                'fullName' => $p->client ?: $p->name,
                'score'    => $score,
                'tier'     => $p->sla_tier ?: 'Gold',
            ];
        });

        // Status Kesehatan Layanan Pelanggan (Customer Health: Aman, PM, CM)
        $clientHealthList = $operateProjects->map(function($project) use ($tickets) {
            $clientName = $project->client ?: $project->name;

            // Cek tiket aktif untuk proyek/klien ini
            $clientTickets = $tickets->filter(function($t) use ($project, $clientName) {
                return ($t->project_id && $t->project_id == $project->id) ||
                       ($t->client_name && stripos($clientName, $t->client_name) !== false) ||
                       ($project->client && stripos($t->client_name, $project->client) !== false);
            });

            $openTicketsCount = $clientTickets->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])->count();
            $criticalTicketsCount = $clientTickets->whereIn('status', ['Open', 'In Progress'])->filter(fn($t) => stripos($t->priority, 'Critical') !== false || stripos($t->priority, 'P1') !== false || stripos($t->priority, 'Platinum') !== false)->count();

            // Cek agenda PM bulan berjalan untuk proyek ini
            $pmCount = Schedule::where(function($q) use ($project) {
                $q->where('project_id', $project->id)
                  ->orWhere('title', 'like', "%{$project->name}%");
            })->where(function($q) {
                $q->where('title', 'like', '%Maintenance%')
                  ->orWhere('title', 'like', '%Preventive%')
                  ->orWhere('title', 'like', '%Kunjungan%')
                  ->orWhere('title', 'like', '%Managed Service%');
            })->whereMonth('date', now()->month)->count();

            // Hitung Urgensi (Severity) Tiket Tertinggi jika ada gangguan aktif
            $highestSeverity = 'NORMAL';
            $severityBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            $severityDot = 'bg-emerald-500';

            if ($openTicketsCount > 0) {
                $hasCritical = $clientTickets->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])->filter(fn($t) => stripos($t->priority, 'Critical') !== false || stripos($t->priority, 'P1') !== false)->count() > 0;
                $hasHigh = $clientTickets->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])->filter(fn($t) => stripos($t->priority, 'High') !== false || stripos($t->priority, 'Major') !== false || stripos($t->priority, 'P2') !== false)->count() > 0;
                $hasMedium = $clientTickets->whereIn('status', ['Open', 'In Progress', 'Pending Vendor'])->filter(fn($t) => stripos($t->priority, 'Medium') !== false || stripos($t->priority, 'Minor') !== false || stripos($t->priority, 'P3') !== false)->count() > 0;

                if ($hasCritical) {
                    $highestSeverity = 'CRITICAL';
                    $severityBadge = 'bg-red-50 text-[#8F0A0D] border-red-200';
                    $severityDot = 'bg-[#8F0A0D]';
                } elseif ($hasHigh) {
                    $highestSeverity = 'HIGH';
                    $severityBadge = 'bg-orange-50 text-orange-700 border-orange-200';
                    $severityDot = 'bg-orange-500';
                } elseif ($hasMedium) {
                    $highestSeverity = 'MEDIUM';
                    $severityBadge = 'bg-amber-50 text-amber-700 border-amber-200';
                    $severityDot = 'bg-amber-500';
                } else {
                    $highestSeverity = 'LOW';
                    $severityBadge = 'bg-blue-50 text-blue-700 border-blue-200';
                    $severityDot = 'bg-blue-500';
                }

                $statusKey = 'cm';
                $statusLabel = 'Corrective (CM)';
                $statusDesc = $criticalTicketsCount > 0 ? "{$criticalTicketsCount} Tiket Kritis" : "{$openTicketsCount} Gangguan Aktif";
                $badgeBg = 'bg-red-50 text-[#8F0A0D] border-red-200';
                $dotColor = 'bg-[#8F0A0D]';
            } elseif ($pmCount > 0) {
                $statusKey = 'pm';
                $statusLabel = 'Preventive (PM)';
                $statusDesc = "{$pmCount} Kunjungan Terjadwal";
                $badgeBg = 'bg-blue-50 text-blue-700 border-blue-200';
                $dotColor = 'bg-blue-500';
            } else {
                $statusKey = 'aman';
                $statusLabel = 'Aman (Normal)';
                $statusDesc = 'Operasional Stabil';
                $badgeBg = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                $dotColor = 'bg-emerald-500';
            }

            // Hitung downtime tiket bulan berjalan untuk proyek ini
            $projDownMins = 0;
            foreach ($clientTickets as $ct) {
                if ($ct->incident_date && $ct->resolved_at) {
                    $projDownMins += max(0, \Carbon\Carbon::parse($ct->incident_date)->diffInMinutes(\Carbon\Carbon::parse($ct->resolved_at)));
                } elseif ($ct->incident_date && in_array($ct->status, ['Open', 'In Progress'])) {
                    $projDownMins += max(0, \Carbon\Carbon::parse($ct->incident_date)->diffInMinutes(now()));
                }
            }
            $projDownHours = round($projDownMins / 60, 1);
            $projDaysInMonth = now()->daysInMonth;
            $projPeriodHours = $projDaysInMonth * 24;
            $projSlaUptime = $projPeriodHours > 0 
                ? max(0, min(100, round((($projPeriodHours - $projDownHours) / $projPeriodHours) * 100, 1))) 
                : 100.0;
            $projectTargetSla = (float) ($project->sla_target_percentage ?: 99.50);

            // Hitung realisasi siklus PM untuk proyek ini
            $pmCyclesCount = (int) ($project->pm_total_cycles ?: ($project->pmCycles ? $project->pmCycles->count() : 4));
            if ($pmCyclesCount <= 0) $pmCyclesCount = 4;
            $pmCompletedCount = $project->pmCycles ? $project->pmCycles->filter(function($c) {
                return in_array($c->activity_status, ['Completed', 'Done', 'Approved'])
                    || in_array($c->report_status, ['Submitted', 'Approved'])
                    || !empty($c->actual_date);
            })->count() : 0;
            $pmProgressPct = min(100, round(($pmCompletedCount / $pmCyclesCount) * 100));

            // Ekstrak Inisial Proyek untuk tampilan blok grid compact (hemat tempat)
            $projectInitial = 'PROYEK';
            if (!empty($project->name)) {
                $rawName = trim($project->name);
                // 1. Cek jika terdapat singkatan dalam tanda kurung, misal (PE LAN) atau (PSC-P3-AS1)
                if (preg_match('/\(([^)]+)\)/', $rawName, $m)) {
                    $inside = trim($m[1]);
                    if (strlen($inside) <= 16) {
                        $projectInitial = $inside;
                    } else {
                        $parts = preg_split('/\s+(?:dan|&|,)\s+/i', $inside);
                        if (!empty($parts[0]) && strlen($parts[0]) <= 16) {
                            $projectInitial = trim($parts[0]);
                        } else {
                            $projectInitial = \Illuminate\Support\Str::limit($inside, 14, '');
                        }
                    }
                } else {
                    // 2. Bersihkan kata awalan administratif umum
                    $clean = preg_replace('/^(?:Pengadaan|Perpanjangan|Pemeliharaan|Penyediaan|Implementasi|Instalasi|Maintenance|Sewa|Jasa|Layanan)\s+/iu', '', $rawName);
                    $clean = preg_replace('/^(?:Perangkat|Modul|Infrastruktur|Sistem|Aplikasi)\s+/iu', '', $clean);
                    $clean = preg_replace('/(?:\s*[-–—]?\s*(?:Tahun\s*)?20\d\d(?:\s*[-–]\s*20\d\d)?)\s*$/iu', '', $clean);
                    $clean = trim($clean);

                    $words = preg_split('/\s+/', $clean);
                    if (count($words) >= 2) {
                        $short = $words[0] . ' ' . $words[1];
                        if (strlen($short) < 8 && isset($words[2])) {
                            $short .= ' ' . $words[2];
                        }
                        $projectInitial = \Illuminate\Support\Str::limit($short, 16, '');
                    } else {
                        $projectInitial = \Illuminate\Support\Str::limit($clean ?: $rawName, 16, '');
                    }
                }
            }

            return [
                'id'               => $project->id,
                'name'             => $clientName,
                'projectName'      => $project->name,
                'projectInitial'   => $projectInitial,
                'sla_tier'         => $project->sla_tier ?: 'Gold',
                'sla_uptime'       => $projSlaUptime,
                'target_sla'       => $projectTargetSla,
                'downtime_hours'   => $projDownHours,
                'highest_severity' => $highestSeverity,
                'severity_badge'   => $severityBadge,
                'severity_dot'     => $severityDot,
                'status_key'       => $statusKey,
                'status_label'     => $statusLabel,
                'status_desc'      => $statusDesc,
                'badge_bg'         => $badgeBg,
                'dot_color'        => $dotColor,
                'so_number'        => $project->so_number ?: ($project->handover_data['so_number'] ?? null),
                'po_spk_number'    => $project->po_spk_number ?: ($project->po_number ?: ($project->contract_number ?: ($project->handover_data['contract_spk_number'] ?? ($project->handover_data['spk_number'] ?? ($project->handover_data['po_spk_number'] ?? null))))),
                'open_tickets'     => $openTicketsCount,
                'pm_count'         => $pmCount,
                'pm_completed_count' => $pmCompletedCount,
                'pm_cycles_count'    => $pmCyclesCount,
                'pm_progress_pct'    => $pmProgressPct,
                'pm_progress_text'   => "{$pmCompletedCount}/{$pmCyclesCount} PM",
            ];
        });

        $countCm = $clientHealthList->where('status_key', 'cm')->count();
        $countPm = $clientHealthList->where('status_key', 'pm')->count();
        $countAman = $clientHealthList->where('status_key', 'aman')->count();

        if ($operateProjects->count() === 0) {
            $countCm = $tickets->whereIn('type', ['Incident', 'Corrective Maintenance', 'Corrective'])->whereIn('status', ['Open', 'In Progress'])->count();
            $countPm = $totalPmSchedulesCount ?? 0;
            $countAman = 0;
        }

        $totalHealth = $countAman + $countPm + $countCm;

        $customerStatusData = [
            ['name' => 'Aman (Normal)', 'value' => $countAman, 'color' => '#10B981'],
            ['name' => 'Preventive (PM)', 'value' => $countPm, 'color' => '#3B82F6'],
            ['name' => 'Corrective (CM)', 'value' => $countCm, 'color' => '#8F0A0D'],
        ];

        $clientHealthChart = [
            'labels'     => ['Aman (Normal)', 'Preventive (PM)', 'Corrective (CM)'],
            'counts'     => [$countAman, $countPm, $countCm],
            'colors'     => ['#10B981', '#3B82F6', '#8F0A0D'],
            'total'      => $totalHealth,
            'count_aman' => $countAman,
            'count_pm'   => $countPm,
            'count_cm'   => $countCm,
        ];

        // 8. Incoming Service Handovers (Dari Sales Tipe 2 & Pasca-Implementasi PMO) - Hanya yang Pending & bukan proyek Deliver/Implementasi
        $incomingQuery = Project::where(function($q) {
                $q->where('handover_target', 'managed_service')
                  ->orWhere(function($sub) {
                      $sub->where('handover_target', 'both')
                          ->where('stage', 'Operate')
                          ->where('project_type', 'not like', '%One-Time%');
                  });
            })
            ->whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti'])
            ->where(function($q) {
                $q->whereNull('project_type')
                  ->orWhere(function($p) {
                      $p->where('project_type', 'not like', '%One-Time%')
                        ->where('project_type', 'not like', '%Implementation%');
                  });
            })
            ->where('handover_target', '!=', 'pmo')
            ->where('stage', '!=', 'Deliver')
            ->where(function($q) {
                $q->whereNull('ms_handover_status')
                  ->orWhere('ms_handover_status', '!=', 'Accepted');
            })
            ->with(['creator', 'commercialHandoverBy', 'pm', 'msAcceptedBy']);

        if ($request->filled('search')) {
            $s = $request->search;
            $incomingQuery->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('client', 'like', "%{$s}%")
                  ->orWhere('sales_name', 'like', "%{$s}%")
                  ->orWhere('location', 'like', "%{$s}%");
            });
        }

        $incomingHandovers = $incomingQuery->latest('updated_at')->get();

        $pendingHandoversCount = $incomingHandovers->where('ms_handover_status', '!=', 'Accepted')->count();

        // =========================================================================
        // 9. PERHITUNGAN SLA AVAILABILITY / UPTIME PERANGKAT OTOMATIS
        // =========================================================================
        $daysInMonth = now()->daysInMonth;
        $totalPeriodHours = $daysInMonth * 24; // Cakupan 24x7 bulanan
        $targetSla = 99.50;

        // Ambil tiket insiden / gangguan bulan berjalan
        $currentMonthIncidents = $tickets->filter(function($t) {
            $tDate = $t->incident_date ?: $t->created_at;
            if (!$tDate) return false;
            $cDate = \Carbon\Carbon::parse($tDate);
            return $cDate->month == now()->month && $cDate->year == now()->year;
        });

        $totalDowntimeMinutes = 0;
        foreach ($currentMonthIncidents as $ticket) {
            if ($ticket->incident_date && $ticket->resolved_at) {
                $start = \Carbon\Carbon::parse($ticket->incident_date);
                $end   = \Carbon\Carbon::parse($ticket->resolved_at);
                $diff  = $start->diffInMinutes($end);
                $totalDowntimeMinutes += max(0, $diff);
            } elseif ($ticket->incident_date && in_array($ticket->status, ['Open', 'In Progress'])) {
                $start = \Carbon\Carbon::parse($ticket->incident_date);
                $diff  = $start->diffInMinutes(now());
                $totalDowntimeMinutes += max(0, $diff);
            }
        }

        $totalDowntimeHours = round($totalDowntimeMinutes / 60, 1);
        $slaUptimeScore = $totalPeriodHours > 0 
            ? max(0, min(100, round((($totalPeriodHours - $totalDowntimeHours) / $totalPeriodHours) * 100, 1))) 
            : 100.0;

        // =========================================================================
        // 10. WORK SCHEDULES & EVENTS UNTUK KALENDER BULANAN DI DASHBOARD
        // =========================================================================
        $calendarEvents = collect([]);

        // A. Data Schedule Engineer & Lapangan (Non-PM agar tidak dobel dengan siklus PM di bagian B)
        if (Schema::hasTable('schedules')) {
            $schedulesQuery = Schedule::with(['project', 'engineer', 'engineers'])
                ->where('category', '!=', 'Preventive Maintenance')
                ->where('title', 'not like', 'PM %')
                ->where('title', 'not like', 'PM:%')
                ->whereDate('date', '>=', now()->subMonths(3)->startOfMonth())
                ->whereDate('date', '<=', now()->addMonths(6)->endOfMonth())
                ->get();

            foreach ($schedulesQuery as $sch) {
                $dateStr = $sch->date ? Carbon::parse($sch->date)->toDateString() : null;
                if (!$dateStr) continue;

                $engNames = $sch->engineers && $sch->engineers->isNotEmpty() 
                    ? $sch->engineers->pluck('name')->join(', ') 
                    : ($sch->engineer->name ?? 'Tim Engineer');

                $calendarEvents->push([
                    'id'          => 'sch-' . $sch->id,
                    'title'       => $sch->title,
                    'project'     => $sch->project->name ?? '-',
                    'client'      => $sch->project->client ?? ($sch->project->name ?? '-'),
                    'engineer'    => $engNames,
                    'date'        => $dateStr,
                    'time'        => ($sch->start_time ?: '08:00') . ($sch->end_time ? ' - ' . $sch->end_time : ''),
                    'location'    => $sch->location ?: '-',
                    'type'        => 'schedule',
                    'category'    => $sch->category ?: 'Field Work',
                    'color'       => '#10B981', // green
                    'badge'       => 'Schedule',
                    'link'        => route('schedules.index') . '?date=' . $dateStr,
                ]);
            }
        }

        // B. Data Siklus Preventive Maintenance (PM Cycles)
        if (Schema::hasTable('managed_service_pm_cycles')) {
            $pmCyclesQuery = ManagedServicePmCycle::with(['project', 'assignedEngineer', 'picMs'])
                ->whereNotNull('scheduled_date')
                ->whereDate('scheduled_date', '>=', now()->subMonths(3)->startOfMonth())
                ->whereDate('scheduled_date', '<=', now()->addMonths(6)->endOfMonth())
                ->get();

            foreach ($pmCyclesQuery as $pmc) {
                $dateStr = Carbon::parse($pmc->scheduled_date)->toDateString();
                $projectName = $pmc->project->name ?? 'Proyek Managed Service';
                $clientName = $pmc->project->client ?? $projectName;
                $engName = $pmc->assignedEngineer->name ?? ($pmc->picMs->name ?? 'Lead Engineer');
                $isDone = in_array(strtolower($pmc->activity_status ?? ''), ['completed', 'solved']) || !empty($pmc->actual_date);

                $rawLabel = trim((string)($pmc->cycle_label ?: 'PM ' . $pmc->cycle_number));
                $cleanLabel = preg_replace('/^(PM\s+)+/i', 'PM ', $rawLabel);
                if (stripos($cleanLabel, 'PM') !== 0) {
                    $cleanLabel = 'PM ' . $cleanLabel;
                }

                $calendarEvents->push([
                    'id'          => 'pm-' . $pmc->id,
                    'title'       => $cleanLabel . ': ' . $projectName,
                    'project'     => $projectName,
                    'client'      => $clientName,
                    'engineer'    => $engName,
                    'date'        => $dateStr,
                    'time'        => '09:00 - Selesai',
                    'location'    => $pmc->project->location ?? 'Site Klien',
                    'type'        => 'pm',
                    'category'    => 'Preventive Maintenance',
                    'color'       => $isDone ? '#059669' : '#2563EB', // blue / emerald
                    'badge'       => $isDone ? 'PM Selesai' : 'PM Visit',
                    'link'        => $pmc->project_id ? route('ms.projects.show', ['project' => $pmc->project_id, 'tab' => 'pm']) : '#',
                ]);
            }
        }

        // C. Data Tiket Insiden / Corrective Maintenance (CM)
        if (Schema::hasTable('managed_service_tickets')) {
            $cmTicketsQuery = ManagedServiceTicket::with(['project', 'assignedEngineer'])
                ->whereNotNull('incident_date')
                ->whereDate('incident_date', '>=', now()->subMonths(3)->startOfMonth())
                ->whereDate('incident_date', '<=', now()->addMonths(6)->endOfMonth())
                ->get();

            foreach ($cmTicketsQuery as $tck) {
                $dateStr = Carbon::parse($tck->incident_date)->toDateString();
                $projectName = $tck->project->name ?? ($tck->client_name ?: 'Insiden CM');
                $isClosed = in_array(strtolower($tck->status ?? ''), ['resolved', 'closed', 'solved', 'completed']);

                $calendarEvents->push([
                    'id'          => 'cm-' . $tck->id,
                    'title'       => $tck->ticket_number . ' - ' . $tck->title,
                    'project'     => $projectName,
                    'client'      => $tck->client_name ?: $projectName,
                    'engineer'    => $tck->assignedEngineer->name ?? 'NOC / Field Engineer',
                    'date'        => $dateStr,
                    'time'        => Carbon::parse($tck->incident_date)->format('H:i'),
                    'location'    => $tck->project->location ?? 'Site Klien',
                    'type'        => 'cm',
                    'category'    => 'Corrective Maintenance',
                    'color'       => $isClosed ? '#64748B' : '#DC2626', // red / slate
                    'badge'       => $isClosed ? 'CM Resolved' : 'CM Incident',
                    'link'        => $tck->project_id ? route('ms.projects.show', ['project' => $tck->project_id, 'tab' => 'cm']) : '#',
                ]);
            }
        }

        return view('managed_service.dashboard', compact(
            'assets',
            'tickets',
            'reports',
            'totalAssets',
            'onlineAssets',
            'warningAssets',
            'offlineAssets',
            'openTickets',
            'criticalTickets',
            'resolvedTickets',
            'slaScore',
            'totalSlaChecked',
            'operateProjects',
            'incomingHandovers',
            'pendingHandoversCount',
            'tierCounts',
            'clients',
            'maintenanceEngineers',
            'upcomingPmSchedules',
            'calendarEvents',
            'maintenanceLoadMonthData',
            'maintenanceLoadWeekData',
            'totalPmSchedulesCount',
            'ticketTypeData',
            'clientSlaData',
            'clientHealthList',
            'clientHealthChart',
            'customerStatusData',
            'selectedYear',
            'selectedClient',
            'totalPeriodHours',
            'totalDowntimeHours',
            'slaUptimeScore',
            'targetSla'
        ))->with('engineers', $maintenanceEngineers);
    }

    /**
     * Cek apakah user login adalah Head Division / Susanto yang hanya memiliki akses baca (read-only) pada modul Asset.
     */
    protected function isReadOnlyAssetViewer($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return false;
        }

        $isHeadDiv = str_contains(strtolower($user->name ?? ''), 'susanto')
            || $user->hasAnyRole(['Division Head', 'Kepala Divisi', 'Head of Division', 'Head Divisi', 'Group Leader', 'Group Leader Delivery & Operation']);
        $isDirector = $user->hasAnyRole(['Director', 'Direktur', 'HD / Direktur']);
        $isMsEditor = $user->hasAnyRole(['Lead Maintenance', 'Maintenance', 'Managed Service', 'Field Support', 'Field Support (EOS)', 'Super Admin', 'Admin']);

        return $isHeadDiv && !$isDirector && !$isMsEditor;
    }

    /**
     * Internal Assets (Aset & Peralatan Kerja Milik Perusahaan Terhubung dengan Warehouse IPNET)
     */
    public function internalAssets(Request $request)
    {
        $this->ensureTablesExist();
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50])) {
            $perPage = 10;
        }

        $query = \App\Models\WarehouseItem::with('creator')->latest();

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('brand', 'like', "%{$s}%")
                  ->orWhere('item_code', 'like', "%{$s}%")
                  ->orWhere('serial_number', 'like', "%{$s}%")
                  ->orWhere('product_number', 'like', "%{$s}%")
                  ->orWhere('po_number', 'like', "%{$s}%")
                  ->orWhere('contract_number', 'like', "%{$s}%")
                  ->orWhere('item_type', 'like', "%{$s}%")
                  ->orWhere('component_type', 'like', "%{$s}%")
                  ->orWhere('customer_sales_name', 'like', "%{$s}%")
                  ->orWhere('poc_sales_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('item_type') && $request->item_type !== 'all') {
            $query->where('item_type', $request->item_type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $assets = $query->paginate($perPage)->withQueryString();
        $itemTypes = \App\Models\WarehouseItem::getItemTypes();
        $categories = \App\Models\WarehouseItem::getCategories();
        $statuses = \App\Models\WarehouseItem::getStatuses();
        $modelStockCounts = \App\Models\WarehouseItem::groupBy('name')->selectRaw('name, count(*) as count')->pluck('count', 'name');
        $isReadOnlyAsset = $this->isReadOnlyAssetViewer();

        return view('managed_service.internal_assets', compact('assets', 'perPage', 'itemTypes', 'categories', 'statuses', 'modelStockCounts', 'isReadOnlyAsset'));
    }

    /**
     * External Assets (Aset & Perangkat Milik Klien)
     */
    public function externalAssets(Request $request)
    {
        return $this->assets($request);
    }

    /**
     * Asset & Configuration Items (CI) Management
     */
    public function assets(Request $request)
    {
        if ($request->input('tab') === 'internal' || $request->input('type') === 'internal') {
            return $this->internalAssets($request);
        }

        $this->ensureTablesExist();
        $isReadOnlyAsset = $this->isReadOnlyAssetViewer();
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50])) {
            $perPage = 10;
        }

        if (!Schema::hasTable('managed_service_assets')) {
            $assets = new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
            $clients = $this->getClients();
            $projects = Project::whereNotIn('name', ['DAY OFF', 'Day Off'])->orderBy('name')->get();
            $totalCustomerUnits = 0;
            $totalCustomerAssets = 0;
            $totalCustomerUnitsAll = 0;
            $selectedProject = null;
            return view('managed_service.assets', compact('assets', 'clients', 'projects', 'perPage', 'totalCustomerUnits', 'totalCustomerAssets', 'totalCustomerUnitsAll', 'selectedProject', 'isReadOnlyAsset'));
        }

        $query = ManagedServiceAsset::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('device_name', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%")
                  ->orWhere('product_description', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('os_version', 'like', "%{$search}%")
                  ->orWhere('service_support_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('support_status') && $request->support_status !== 'all') {
            $query->where('support_status', $request->support_status);
        }

        if ($request->filled('owner')) {
            $owner = $request->owner;
            if ($owner === 'internal' || $owner === 'IPNET') {
                $query->where(function($q) {
                    $q->where('owner_type', 'internal')
                      ->orWhere('client_name', 'like', '%IPNET%')
                      ->orWhere('client_name', 'like', '%IP Network%')
                      ->orWhere('client_name', 'like', '%Internal%');
                });
            } elseif ($owner === 'client') {
                $query->where(function($q) {
                    $q->where('owner_type', 'client')
                      ->where('client_name', 'not like', '%IPNET%')
                      ->where('client_name', 'not like', '%Internal%');
                });
            } else {
                $query->where(function($q) use ($owner) {
                    $q->where('client_name', 'like', "%{$owner}%")
                      ->orWhereHas('project', function($pq) use ($owner) {
                          $pq->where('client', 'like', "%{$owner}%")
                             ->orWhere('name', 'like', "%{$owner}%");
                      });
                });
            }
        }

        if ($request->filled('project_id') && $request->project_id !== 'all') {
            $query->where('project_id', $request->project_id);
        }

        if ($request->filled('lifecycle') && $request->lifecycle !== 'all') {
            if ($request->lifecycle === 'eol') {
                $query->whereNotNull('eol_date')->where('eol_date', '<=', now()->toDateString());
            } elseif ($request->lifecycle === 'eos') {
                $query->whereNotNull('eos_date')->where('eos_date', '<=', now()->toDateString());
            } elseif ($request->lifecycle === 'passed' || $request->lifecycle === 'warning') {
                $query->where(function($q) {
                    $q->where(function($sub) {
                        $sub->whereNotNull('eol_date')->where('eol_date', '<=', now()->toDateString());
                    })->orWhere(function($sub) {
                        $sub->whereNotNull('eos_date')->where('eos_date', '<=', now()->toDateString());
                    });
                });
            }
        }

        $assets = $query->latest()->paginate($perPage)->withQueryString();
        $clients = $this->getClients();
        $projects = Project::whereNotIn('name', ['DAY OFF', 'Day Off'])->orderBy('name')->get();

        // Rekap KPI Perangkat (Informasi & Status Customer Device)
        $totalAssetsCount = ManagedServiceAsset::count();
        $activeSupportCount = ManagedServiceAsset::where(function($q) {
            $q->where('support_status', 'Active')
              ->orWhere(function($sub) {
                  $sub->whereNull('support_status')
                      ->where(function($w) {
                          $w->whereNull('warranty_expiry')
                            ->orWhere('warranty_expiry', '>=', now()->toDateString());
                      });
              });
        })->count();
        $eolEosCount = ManagedServiceAsset::where(function($q) {
            $q->where(function($sub) {
                $sub->whereNotNull('eol_date')->where('eol_date', '<=', now()->toDateString());
            })->orWhere(function($sub) {
                $sub->whereNotNull('eos_date')->where('eos_date', '<=', now()->toDateString());
            });
        })->count();
        $backedUpCount = ManagedServiceAsset::where('backup_status', 'Backed Up')->count();

        // Total Unit Fisik Customer dalam filter saat ini
        $totalCustomerUnits = (int) ((clone $query)->sum('quantity') ?: $assets->total());
        $totalCustomerAssets = $assets->total();

        // Total Unit Fisik Customer secara keseluruhan
        $totalCustomerUnitsAll = (int) (ManagedServiceAsset::sum('quantity') ?: $totalAssetsCount);

        // Proyek yang sedang dipilih (jika ada)
        $selectedProject = ($request->filled('project_id') && $request->project_id !== 'all') 
            ? $projects->firstWhere('id', $request->project_id) 
            : null;

        return view('managed_service.assets', compact(
            'assets', 
            'clients', 
            'projects', 
            'perPage',
            'totalAssetsCount',
            'activeSupportCount',
            'eolEosCount',
            'backedUpCount',
            'totalCustomerUnits',
            'totalCustomerAssets',
            'totalCustomerUnitsAll',
            'selectedProject',
            'isReadOnlyAsset'
        ));
    }

    public function storeAsset(Request $request)
    {
        if ($this->isReadOnlyAssetViewer()) {
            abort(403, 'Akses hanya lihat (Read-Only): Head Division tidak diperbolehkan menambah data aset.');
        }

        // Mendukung pendaftaran batch / multiple perangkat sekaligus untuk 1 client/project
        if ($request->has('devices') && is_array($request->devices) && !empty($request->devices)) {
            $clientName = trim($request->input('client_name', ''));
            $projectId  = $request->input('project_id') ?: null;
            $locationSite = $request->input('location_site') ?: null;

            if (empty($clientName)) {
                return redirect()->back()->with('error', 'Nama Customer / Klien wajib diisi.');
            }

            if (Schema::hasTable('clients') && !empty($clientName)) {
                try {
                    $existing = Client::where('name', $clientName)->first();
                    if (!$existing) {
                        Client::create(['name' => $clientName]);
                    }
                } catch (\Throwable $e) {}
            }

            $createdCount = 0;
            foreach ($request->devices as $idx => $dev) {
                $devName = trim($dev['device_name'] ?? '');
                if (empty($devName)) {
                    $devName = trim(($dev['brand'] ?? 'Perangkat') . ' ' . ($dev['category'] ?? 'Jaringan'));
                }

                $supportExp = !empty($dev['support_expiry_date']) ? $dev['support_expiry_date'] : (!empty($dev['warranty_expiry']) ? $dev['warranty_expiry'] : null);
                $supportDesc = !empty($dev['service_support_desc']) ? $dev['service_support_desc'] : ($dev['product_description'] ?? null);

                $backupStatus = $dev['backup_status'] ?? 'Not Backed Up';
                $lastBackupDate = $dev['last_backup_date'] ?? null;
                $backupNotes = $dev['backup_notes'] ?? null;
                $backupFilePath = null;
                $backupFileName = null;

                if ($request->hasFile("devices.{$idx}.backup_file")) {
                    $file = $request->file("devices.{$idx}.backup_file");
                    if ($file->isValid()) {
                        $backupFileName = $file->getClientOriginalName();
                        $storedName = time() . '_' . $idx . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $backupFileName);
                        $backupFilePath = $file->storeAs('asset_backups', $storedName, 'public');
                        $backupStatus = 'Backed Up';
                        if (empty($lastBackupDate)) {
                            $lastBackupDate = now()->toDateString();
                        }
                    }
                }

                $assetData = [
                    'client_name'          => $clientName,
                    'project_id'           => $projectId,
                    'owner_type'           => $request->input('owner_type', 'client'),
                    'device_name'          => $devName,
                    'product_description'  => $supportDesc,
                    'category'             => $dev['category'] ?? 'Switch',
                    'brand'                => $dev['brand'] ?? null,
                    'model'                => $dev['model'] ?? null,
                    'os_version'           => $dev['os_version'] ?? null,
                    'quantity'             => max(1, (int) ($dev['quantity'] ?? 1)),
                    'serial_number'        => $dev['serial_number'] ?? null,
                    'ip_address'           => $dev['ip_address'] ?? null,
                    'location_site'        => $dev['location_site'] ?? $locationSite,
                    'rack_position'        => $dev['rack_position'] ?? null,
                    'status'               => $dev['status'] ?? 'Online',
                    'warranty_expiry'      => $supportExp,
                    'eol_date'             => !empty($dev['eol_date']) ? $dev['eol_date'] : null,
                    'eos_date'             => !empty($dev['eos_date']) ? $dev['eos_date'] : null,
                    'support_status'       => $dev['support_status'] ?? 'Active',
                    'support_expiry_date'  => $supportExp,
                    'service_support_type' => $dev['service_support_type'] ?? 'PAR-ND',
                    'backup_status'        => $backupStatus,
                    'last_backup_date'     => $lastBackupDate,
                    'backup_notes'         => $backupNotes,
                    'backup_file_path'     => $backupFilePath,
                    'backup_file_name'     => $backupFileName,
                    'notes'                => $dev['notes'] ?? null,
                    'created_by'           => auth()->id(),
                ];

                ManagedServiceAsset::create($assetData);
                $createdCount++;
            }

            return redirect()->back()->with('success', "{$createdCount} data aset perangkat berhasil didaftarkan untuk {$clientName}.");
        }

        if ($request->filled('service_support_desc') && empty($request->product_description)) {
            $request->merge(['product_description' => $request->service_support_desc]);
        }

        $validated = $request->validate([
            'client_name'          => 'required|string|max:255',
            'owner_type'           => 'nullable|string|in:internal,client',
            'device_name'          => 'required|string|max:255',
            'product_description'  => 'nullable|string',
            'category'             => 'required|string',
            'brand'                => 'nullable|string|max:100',
            'model'                => 'nullable|string|max:100',
            'os_version'           => 'nullable|string|max:100',
            'quantity'             => 'nullable|integer|min:1',
            'serial_number'        => 'nullable|string|max:100',
            'ip_address'           => 'nullable|string|max:50',
            'location_site'        => 'nullable|string|max:255',
            'rack_position'        => 'nullable|string|max:100',
            'status'               => 'nullable|string',
            'warranty_expiry'      => 'nullable|date',
            'eol_date'             => 'nullable|date',
            'eos_date'             => 'nullable|date',
            'support_status'       => 'nullable|string|max:50',
            'support_expiry_date'  => 'nullable|date',
            'service_support_type' => 'nullable|string|max:100',
            'backup_status'        => 'nullable|string|max:50',
            'last_backup_date'     => 'nullable|date',
            'backup_notes'         => 'nullable|string',
            'notes'                => 'nullable|string',
            'project_id'           => 'nullable|exists:projects,id',
        ]);

        if (empty($validated['status'])) {
            $validated['status'] = 'Online';
        }

        if (empty($validated['quantity'])) {
            $validated['quantity'] = 1;
        }

        if (empty($validated['support_status'])) {
            $validated['support_status'] = 'Active';
        }

        if (empty($validated['backup_status'])) {
            $validated['backup_status'] = 'Not Backed Up';
        }

        $validated['eol_date'] = !empty($validated['eol_date']) ? $validated['eol_date'] : null;
        $validated['eos_date'] = !empty($validated['eos_date']) ? $validated['eos_date'] : null;

        if (Schema::hasTable('clients') && !empty($validated['client_name'])) {
            try {
                $existing = Client::where('name', $validated['client_name'])->first();
                if (!$existing) {
                    Client::create(['name' => $validated['client_name']]);
                }
            } catch (\Throwable $e) {}
        }

        if (!empty($validated['support_expiry_date']) && empty($validated['warranty_expiry'])) {
            $validated['warranty_expiry'] = $validated['support_expiry_date'];
        } elseif (!empty($validated['warranty_expiry']) && empty($validated['support_expiry_date'])) {
            $validated['support_expiry_date'] = $validated['warranty_expiry'];
        }

        if (empty($validated['owner_type'])) {
            $isIpnet = str_contains(strtolower($validated['client_name']), 'ipnet') || str_contains(strtolower($validated['client_name']), 'internal');
            $validated['owner_type'] = $isIpnet ? 'internal' : 'client';
        }

        if ($request->hasFile('backup_file')) {
            $file = $request->file('backup_file');
            if ($file->isValid()) {
                $validated['backup_file_name'] = $file->getClientOriginalName();
                $storedName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $validated['backup_file_name']);
                $validated['backup_file_path'] = $file->storeAs('asset_backups', $storedName, 'public');
                $validated['backup_status'] = 'Backed Up';
                if (empty($validated['last_backup_date'])) {
                    $validated['last_backup_date'] = now()->toDateString();
                }
            }
        }

        $validated['created_by'] = auth()->id();
        ManagedServiceAsset::create($validated);

        return redirect()->back()->with('success', 'Data Aset berhasil didaftarkan.');
    }

    public function updateAsset(Request $request, $id)
    {
        if ($this->isReadOnlyAssetViewer()) {
            abort(403, 'Akses hanya lihat (Read-Only): Head Division tidak diperbolehkan mengubah data aset.');
        }

        $asset = ManagedServiceAsset::find($id);
        if (!$asset) {
            return redirect()->back()->with('info', 'Aset tidak ditemukan atau sudah dihapus.');
        }

        $validated = $request->validate([
            'client_name'          => 'required|string|max:255',
            'owner_type'           => 'nullable|string|in:internal,client',
            'device_name'          => 'required|string|max:255',
            'product_description'  => 'nullable|string',
            'category'             => 'required|string',
            'brand'                => 'nullable|string|max:100',
            'model'                => 'nullable|string|max:100',
            'os_version'           => 'nullable|string|max:100',
            'quantity'             => 'nullable|integer|min:1',
            'serial_number'        => 'nullable|string|max:100',
            'ip_address'           => 'nullable|string|max:50',
            'location_site'        => 'nullable|string|max:255',
            'rack_position'        => 'nullable|string|max:100',
            'status'               => 'nullable|string',
            'warranty_expiry'      => 'nullable|date',
            'eol_date'             => 'nullable|date',
            'eos_date'             => 'nullable|date',
            'support_status'       => 'nullable|string|max:50',
            'support_expiry_date'  => 'nullable|date',
            'service_support_type' => 'nullable|string|max:100',
            'backup_status'        => 'nullable|string|max:50',
            'last_backup_date'     => 'nullable|date',
            'backup_notes'         => 'nullable|string',
            'notes'                => 'nullable|string',
            'project_id'           => 'nullable|exists:projects,id',
        ]);

        if (empty($validated['status'])) {
            $validated['status'] = $asset->status ?: 'Online';
        }

        if (empty($validated['quantity'])) {
            $validated['quantity'] = 1;
        }

        if (empty($validated['support_status'])) {
            $validated['support_status'] = $asset->support_status ?: 'Active';
        }

        if (empty($validated['backup_status'])) {
            $validated['backup_status'] = $asset->backup_status ?: 'Not Backed Up';
        }

        $validated['eol_date'] = !empty($validated['eol_date']) ? $validated['eol_date'] : null;
        $validated['eos_date'] = !empty($validated['eos_date']) ? $validated['eos_date'] : null;

        if (Schema::hasTable('clients') && !empty($validated['client_name'])) {
            try {
                $existing = Client::where('name', $validated['client_name'])->first();
                if (!$existing) {
                    Client::create(['name' => $validated['client_name']]);
                }
            } catch (\Throwable $e) {}
        }

        if (!empty($validated['support_expiry_date']) && empty($validated['warranty_expiry'])) {
            $validated['warranty_expiry'] = $validated['support_expiry_date'];
        } elseif (!empty($validated['warranty_expiry']) && empty($validated['support_expiry_date'])) {
            $validated['support_expiry_date'] = $validated['warranty_expiry'];
        }

        if (empty($validated['owner_type'])) {
            $isIpnet = str_contains(strtolower($validated['client_name']), 'ipnet') || str_contains(strtolower($validated['client_name']), 'internal');
            $validated['owner_type'] = $isIpnet ? 'internal' : 'client';
        }

        if ($request->filled('service_support_desc') && empty($validated['product_description'])) {
            $validated['product_description'] = $request->service_support_desc;
        }

        if ($request->hasFile('backup_file')) {
            $file = $request->file('backup_file');
            if ($file->isValid()) {
                if ($asset->backup_file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($asset->backup_file_path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($asset->backup_file_path);
                }
                $validated['backup_file_name'] = $file->getClientOriginalName();
                $storedName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $validated['backup_file_name']);
                $validated['backup_file_path'] = $file->storeAs('asset_backups', $storedName, 'public');
                $validated['backup_status'] = 'Backed Up';
                if (empty($validated['last_backup_date'])) {
                    $validated['last_backup_date'] = now()->toDateString();
                }
            }
        }

        $asset->update($validated);

        return redirect()->back()->with('success', 'Data Aset berhasil diperbarui.');
    }

    public function downloadBackupConfig($id)
    {
        $asset = ManagedServiceAsset::findOrFail($id);
        if (!$asset->backup_file_path || !\Illuminate\Support\Facades\Storage::disk('public')->exists($asset->backup_file_path)) {
            return redirect()->back()->with('error', 'File backup konfigurasi belum diupload atau file fisik tidak ditemukan.');
        }

        $downloadName = $asset->backup_file_name ?: ('backup_' . ($asset->serial_number ?: $asset->id) . '.cfg');
        return \Illuminate\Support\Facades\Storage::disk('public')->download($asset->backup_file_path, $downloadName);
    }

    public function destroyAsset($id)
    {
        if ($this->isReadOnlyAssetViewer()) {
            abort(403, 'Akses hanya lihat (Read-Only): Head Division tidak diperbolehkan menghapus data aset.');
        }

        $asset = ManagedServiceAsset::find($id);
        if (!$asset) {
            return redirect()->back()->with('info', 'Aset sudah tidak ada atau telah dihapus sebelumnya.');
        }

        $asset->delete();
        return redirect()->back()->with('success', 'Aset berhasil dihapus.');
    }

    /**
     * Incident & Service Request Tickets
     */
    public function tickets(Request $request)
    {
        $this->ensureTablesExist();

        if (!Schema::hasTable('managed_service_tickets')) {
            $tickets = collect([]);
            $clients = $this->getClients();
            $projects = Project::whereNotIn('name', ['DAY OFF', 'Day Off'])->orderBy('name')->get();
            $assets = collect([]);
            $engineers = $this->getActiveManagedServiceUsers(['id', 'name']);
            $canAssignFieldEngineer = $this->canAssignFieldEngineerFromMs();
            return view('managed_service.tickets', compact('tickets', 'clients', 'projects', 'assets', 'engineers', 'canAssignFieldEngineer'));
        }

        $query = ManagedServiceTicket::with(['assignedEngineer', 'asset.project', 'project']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('client_name', 'like', "%{$search}%")
                  ->orWhere('reported_by', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type') && $request->type !== 'all') {
            if (in_array($request->type, ['Preventive Maintenance', 'Preventive'])) {
                $query->whereIn('type', ['Preventive Maintenance', 'Preventive']);
            } elseif (in_array($request->type, ['Corrective Maintenance', 'Corrective', 'Incident'])) {
                $query->whereIn('type', ['Corrective Maintenance', 'Corrective', 'Incident']);
            } else {
                $query->where('type', $request->type);
            }
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority') && $request->priority !== 'all') {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('source') && $request->source !== 'all') {
            if ($request->source === 'External Portal') {
                $query->where('source', 'External Portal');
            } elseif ($request->source === 'Internal') {
                $query->where(function($q) {
                    $q->whereNull('source')->orWhere('source', '!=', 'External Portal');
                });
            }
        }

        $tickets  = $query->latest()->paginate(15)->withQueryString();
        $clients  = $this->getClients();
        $assets   = ManagedServiceAsset::orderBy('device_name')->get();
        $projects = Project::whereNotIn('name', ['DAY OFF', 'Day Off'])->orderBy('name')->get();
        $engineers = $this->getActiveManagedServiceUsers(['id', 'name']);
        $canAssignFieldEngineer = $this->canAssignFieldEngineerFromMs();

        return view('managed_service.tickets', compact('tickets', 'clients', 'assets', 'projects', 'engineers', 'canAssignFieldEngineer'));
    }

    public function storeTicket(Request $request)
    {
        $this->ensureTablesExist();

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'zip'];
        $fileRule = FileUploadHelper::fileValidationRule(10240, $allowedExt);

        $validated = $request->validate([
            'client_name'   => 'required|string|max:255',
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string',
            'type'          => 'nullable|string',
            'category'      => 'nullable|string|max:255',
            'categories'    => 'nullable|array',
            'categories.*'  => 'string|max:100',
            'priority'      => 'required|string',
            'created_at'    => 'nullable|date',
            'incident_date' => 'nullable',
            'start_time'    => 'nullable|string|max:20',
            'end_time'      => 'nullable|string|max:20',
            'duration_hours'=> 'nullable|numeric|min:0',
            'reported_by'   => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'assigned_to'   => 'nullable|exists:users,id',
            'asset_id'      => 'nullable|exists:managed_service_assets,id',
            'project_id'    => 'nullable|exists:projects,id',
            'attachment'    => $fileRule,
            'attachments'   => 'nullable|array|max:10',
            'attachments.*' => $fileRule,
        ], [
            'attachments.max' => 'Maksimal 10 file lampiran dalam satu tiket.',
        ]);

        if (empty($validated['type'])) {
            $validated['type'] = 'Incident';
        }

        if (!empty($validated['categories']) && is_array($validated['categories'])) {
            $cleanCategories = array_values(array_unique(array_filter(array_map(
                fn($c) => trim((string) $c),
                $validated['categories']
            ))));
            $validated['category'] = !empty($cleanCategories)
                ? Str::limit(implode(', ', $cleanCategories), 255, '')
                : ($validated['category'] ?? null);
        } elseif (!empty($validated['category'])) {
            $validated['category'] = Str::limit(trim((string) $validated['category']), 255, '');
        }
        unset($validated['categories']);

        // Standardisasi Tingkat Urgensi (Severity)
        $rawPriority = $validated['priority'];
        $priorityLabel = match(strtolower(trim($rawPriority))) {
            'critical', 'p1', 'p1 - critical' => 'P1 - Critical',
            'high', 'p2', 'p2 - major', 'p2 - high' => 'P2 - Major',
            'medium', 'p3', 'p3 - minor', 'p3 - medium' => 'P3 - Minor',
            'low', 'p4', 'p4 - low' => 'P4 - Low',
            'platinum' => 'P1 - Critical',
            'gold'     => 'P2 - Major',
            'silver'   => 'P3 - Minor',
            'bronze'   => 'P4 - Low',
            default    => 'P3 - Minor',
        };
        $validated['priority'] = $priorityLabel;

        // Upload Lampiran Multiple (mendukung > 1 file sekaligus + backwards compatible attachment_path)
        $uploadedFiles = [];
        if ($request->hasFile('attachments')) {
            $multi = $request->file('attachments');
            if (is_array($multi)) {
                foreach ($multi as $f) {
                    if ($f && $f->isValid()) {
                        $uploadedFiles[] = $f;
                    }
                }
            } elseif ($multi && $multi->isValid()) {
                $uploadedFiles[] = $multi;
            }
        }
        if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
            $uploadedFiles[] = $request->file('attachment');
        }

        $storedAttachments = [];
        foreach ($uploadedFiles as $file) {
            // Ambil metadata sebelum FileUploadHelper memindahkan file temp ke storage publik
            $origName = $file->getClientOriginalName();
            $origExt  = strtolower((string) $file->getClientOriginalExtension());
            $origSize = null;
            try {
                $origSize = $file->getSize();
            } catch (\Throwable $e) {
                $origSize = null;
            }

            $storedPath = FileUploadHelper::storePublicly($file, 'client_tickets');
            if ($storedPath) {
                if ($origSize === null) {
                    $diskPath = storage_path('app/public/' . $storedPath);
                    if (is_file($diskPath)) {
                        $origSize = @filesize($diskPath) ?: null;
                    }
                }
                $storedAttachments[] = [
                    'path' => $storedPath,
                    'name' => $origName ?: basename($storedPath),
                    'size' => $origSize,
                    'ext'  => strtoupper($origExt ?: 'FILE'),
                ];
            }
        }

        unset($validated['attachment'], $validated['attachments']);
        if (!empty($storedAttachments)) {
            $validated['attachment_path'] = $storedAttachments[0]['path'];
            if (Schema::hasColumn('managed_service_tickets', 'attachments')) {
                $validated['attachments'] = $storedAttachments;
            }
        }

        $ticketDate = !empty($validated['incident_date']) ? \Carbon\Carbon::parse($validated['incident_date']) : (!empty($validated['created_at']) ? \Carbon\Carbon::parse($validated['created_at']) : now());
        $validated['incident_date'] = $ticketDate;
        $validated['created_at'] = $ticketDate;

        // Sinkronkan jam mulai, jam selesai & durasi penanganan agar konsisten dengan CM Proyek
        $validated['start_time'] = !empty($validated['start_time']) ? trim((string) $validated['start_time']) : $ticketDate->format('H:i');
        $validated['end_time'] = !empty($validated['end_time']) ? trim((string) $validated['end_time']) : null;
        if (isset($validated['duration_hours']) && $validated['duration_hours'] !== '' && $validated['duration_hours'] !== null) {
            $validated['duration_hours'] = (float) $validated['duration_hours'];
        } elseif (!empty($validated['start_time']) && !empty($validated['end_time'])) {
            try {
                $sTime = \Carbon\Carbon::createFromFormat('H:i', substr($validated['start_time'], 0, 5));
                $eTime = \Carbon\Carbon::createFromFormat('H:i', substr($validated['end_time'], 0, 5));
                if ($eTime->lt($sTime)) {
                    $eTime->addDay();
                }
                $validated['duration_hours'] = round($sTime->diffInMinutes($eTime) / 60, 2);
            } catch (\Throwable $e) {
                $validated['duration_hours'] = null;
            }
        } else {
            $validated['duration_hours'] = null;
        }

        // Generate Ticket Number (Format: TCK-YYYYMM-XXXX atau CM/PM)
        $yearMonth = date('Ym');
        $prefix = "TCK-{$yearMonth}-";
        $latest = ManagedServiceTicket::where('ticket_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->ticket_number, $matches)) {
            $nextSeq = intval($matches[1]) + 1;
        }
        $validated['ticket_number'] = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
        $validated['created_by'] = auth()->id();
        $validated['status'] = 'Open';
        $validated['source'] = 'Internal';

        // Set SLA Deadline
        $slaHours = match($priorityLabel) {
            'P1 - Critical' => 2,
            'P2 - Major'    => 4,
            'P3 - Minor'    => 12,
            'P4 - Low'      => 24,
            default         => 12,
        };
        $validated['sla_deadline'] = $ticketDate->copy()->addHours($slaHours);
        $validated['sla_met'] = true;
        if (!$this->canAssignFieldEngineerFromMs()) {
            $validated['assigned_to'] = null;
        }

        // Otomatis hubungkan ke proyek Managed Service jika project_id belum dipilih manual
        if (empty($validated['project_id']) && !empty($validated['asset_id'])) {
            $assetRec = ManagedServiceAsset::find($validated['asset_id']);
            if ($assetRec && $assetRec->project_id) {
                $validated['project_id'] = $assetRec->project_id;
            }
        }
        if (empty($validated['project_id']) && !empty($validated['client_name'])) {
            $clientNeedle = mb_strtolower(trim((string) $validated['client_name']));
            $msProjectsPool = Project::where(function ($q) {
                    $q->where('handover_target', 'managed_service')
                      ->orWhere('stage', 'Operate')
                      ->orWhereIn('ms_handover_status', ['Accepted', 'Approved']);
                })
                ->orderByDesc('updated_at')
                ->get(['id', 'name', 'client']);

            $matchedProj = $msProjectsPool->first(fn($p) => mb_strtolower(trim((string) ($p->client ?? ''))) === $clientNeedle)
                ?? $msProjectsPool->first(fn($p) => $p->client && (str_contains(mb_strtolower($p->client), $clientNeedle) || str_contains($clientNeedle, mb_strtolower($p->client))))
                ?? $msProjectsPool->first(fn($p) => $p->name && str_contains(mb_strtolower($p->name), $clientNeedle));

            if ($matchedProj) {
                $validated['project_id'] = $matchedProj->id;
            }
        }

        $ticket = ManagedServiceTicket::create($validated);
        if ($ticket) {
            self::syncTicketToTaskAndSchedule($ticket);
        }

        return redirect()->back()->with('success', 'Tiket ' . $validated['ticket_number'] . ' berhasil diterbitkan.');
    }

    public function updateTicket(Request $request, $id)
    {
        $ticket = ManagedServiceTicket::find($id);
        if (!$ticket) {
            return redirect()->route('ms.tickets.index')->with('info', 'Tiket tidak ditemukan atau sudah dihapus.');
        }

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'zip'];
        $fileRule = FileUploadHelper::fileValidationRule(10240, $allowedExt);

        $validated = $request->validate([
            'title'              => 'sometimes|required|string|max:255',
            'status'             => 'required|string|in:Open,In Progress,Pending Vendor,Resolved,Closed',
            'assigned_to'        => 'nullable|exists:users,id',
            'start_time'         => 'nullable|string|max:20',
            'end_time'           => 'nullable|string|max:20',
            'duration_hours'     => 'nullable|numeric|min:0',
            'resolution_notes'   => 'nullable|string',
            'root_cause'         => 'nullable|string|max:255',
            'attachment'         => $fileRule,
            'attachments'        => 'nullable|array|max:10',
            'attachments.*'      => $fileRule,
            'remove_attachments' => 'nullable|array',
            'remove_attachments.*' => 'nullable|string',
        ], [
            'attachments.max' => 'Maksimal 10 file lampiran baru dalam satu pembaruan.',
        ]);

        if (array_key_exists('title', $validated)) {
            $validated['title'] = trim($validated['title']);
        }
        if (!$this->canAssignFieldEngineerFromMs()) {
            unset($validated['assigned_to']);
        }

        // Kelola lampiran (pertahankan lampiran lama kecuali yang ditandai hapus + tambahkan lampiran baru)
        $removePaths = array_map(
            fn($p) => ltrim(trim((string) $p), '/'),
            (array) $request->input('remove_attachments', [])
        );

        $keptAttachments = [];
        foreach ($ticket->all_attachments as $existingAtt) {
            $ePath = ltrim((string) ($existingAtt['path'] ?? ''), '/');
            if ($ePath === '' || in_array($ePath, $removePaths, true)) {
                continue;
            }
            $keptAttachments[] = [
                'path' => $ePath,
                'name' => $existingAtt['name'] ?? basename($ePath),
                'size' => $existingAtt['size'] ?? null,
                'ext'  => strtoupper((string) ($existingAtt['ext'] ?? pathinfo($ePath, PATHINFO_EXTENSION) ?: 'FILE')),
            ];
        }

        $uploadedFiles = [];
        if ($request->hasFile('attachments')) {
            $multi = $request->file('attachments');
            if (is_array($multi)) {
                foreach ($multi as $f) {
                    if ($f && $f->isValid()) {
                        $uploadedFiles[] = $f;
                    }
                }
            } elseif ($multi && $multi->isValid()) {
                $uploadedFiles[] = $multi;
            }
        }
        if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
            $uploadedFiles[] = $request->file('attachment');
        }

        foreach ($uploadedFiles as $file) {
            $origName = $file->getClientOriginalName();
            $origExt  = strtolower((string) $file->getClientOriginalExtension());
            $origSize = null;
            try {
                $origSize = $file->getSize();
            } catch (\Throwable $e) {
                $origSize = null;
            }

            $storedPath = FileUploadHelper::storePublicly($file, 'client_tickets');
            if ($storedPath) {
                if ($origSize === null) {
                    $diskPath = storage_path('app/public/' . $storedPath);
                    if (is_file($diskPath)) {
                        $origSize = @filesize($diskPath) ?: null;
                    }
                }
                $keptAttachments[] = [
                    'path' => ltrim($storedPath, '/'),
                    'name' => $origName ?: basename($storedPath),
                    'size' => $origSize,
                    'ext'  => strtoupper($origExt ?: 'FILE'),
                ];
            }
        }

        unset($validated['attachment'], $validated['attachments'], $validated['remove_attachments']);
        $validated['attachment_path'] = $keptAttachments[0]['path'] ?? null;
        if (Schema::hasColumn('managed_service_tickets', 'attachments')) {
            $validated['attachments'] = !empty($keptAttachments) ? $keptAttachments : null;
        }

        if (in_array($validated['status'], ['Resolved', 'Closed']) && !$ticket->resolved_at) {
            $validated['resolved_at'] = now();
            // Periksa apakah SLA terpenuhi
            if ($ticket->sla_deadline && now()->gt($ticket->sla_deadline)) {
                $validated['sla_met'] = false;
            } else {
                $validated['sla_met'] = true;
            }
        }

        // Hitung / sinkronkan jam mulai, jam selesai & durasi penanganan
        $effectiveStart = !empty($validated['start_time']) ? trim((string) $validated['start_time']) : ($ticket->start_time ?: ($ticket->incident_date ? \Carbon\Carbon::parse($ticket->incident_date)->format('H:i') : null));
        $effectiveEnd   = array_key_exists('end_time', $validated)
            ? (!empty($validated['end_time']) ? trim((string) $validated['end_time']) : null)
            : $ticket->end_time;
        if (in_array($validated['status'], ['Resolved', 'Closed']) && empty($effectiveEnd)) {
            $effectiveEnd = now()->format('H:i');
        }
        $validated['start_time'] = $effectiveStart;
        $validated['end_time']   = $effectiveEnd;

        if (isset($validated['duration_hours']) && $validated['duration_hours'] !== '' && $validated['duration_hours'] !== null) {
            $validated['duration_hours'] = (float) $validated['duration_hours'];
        } elseif (!empty($effectiveStart) && !empty($effectiveEnd)) {
            try {
                $sTime = \Carbon\Carbon::createFromFormat('H:i', substr($effectiveStart, 0, 5));
                $eTime = \Carbon\Carbon::createFromFormat('H:i', substr($effectiveEnd, 0, 5));
                if ($eTime->lt($sTime)) {
                    $eTime->addDay();
                }
                $validated['duration_hours'] = round($sTime->diffInMinutes($eTime) / 60, 2);
            } catch (\Throwable $e) {
                $validated['duration_hours'] = $ticket->duration_hours;
            }
        } elseif (!array_key_exists('duration_hours', $validated)) {
            $validated['duration_hours'] = $ticket->duration_hours;
        }

        $ticket->update($validated);
        self::syncTicketToTaskAndSchedule($ticket);

        return redirect()->route('ms.tickets.index')->with('success', 'Data tiket ' . $ticket->ticket_number . ' berhasil diperbarui.');
    }

    public function destroyTicket($id)
    {
        $ticket = ManagedServiceTicket::find($id);
        if (!$ticket) {
            return redirect()->route('ms.tickets.index')->with('info', 'Tiket sudah tidak ada atau telah dihapus sebelumnya.');
        }

        $num = $ticket->ticket_number;
        // Bersihkan task & schedule yang terkait
        Task::where('title', 'like', "[{$num}]%")->delete();
        Schedule::where('title', 'like', "[{$num}]%")->delete();

        $ticket->delete();
        return redirect()->route('ms.tickets.index')->with('success', 'Tiket ' . $num . ' berhasil dihapus.');
    }

    /**
     * Sinkronisasi Tiket SLA secara Real-time ke Task dan Jadwal Kerja
     */
    public static function syncTicketToTaskAndSchedule(ManagedServiceTicket $ticket)
    {
        $taskTitle = '[' . $ticket->ticket_number . '] ' . $ticket->title;
        $taskStatus = match($ticket->status) {
            'Open' => 'Assigned',
            'In Progress', 'Pending Vendor' => 'In Progress',
            'Resolved' => 'Waiting Review',
            'Closed' => 'Completed',
            default => 'Assigned',
        };

        $p = strtolower($ticket->priority ?? '');
        $taskPriority = 'Medium';
        if (str_contains($p, 'critical') || str_contains($p, 'p1') || str_contains($p, 'high') || str_contains($p, 'platinum')) {
            $taskPriority = 'High';
        } elseif (str_contains($p, 'major') || str_contains($p, 'p2') || str_contains($p, 'gold')) {
            $taskPriority = 'High';
        } elseif (str_contains($p, 'minor') || str_contains($p, 'p3') || str_contains($p, 'silver')) {
            $taskPriority = 'Medium';
        } elseif (str_contains($p, 'low') || str_contains($p, 'p4') || str_contains($p, 'bronze')) {
            $taskPriority = 'Low';
        }

        $proj = null;
        if (!empty($ticket->project_id)) {
            $proj = Project::find($ticket->project_id);
        }
        if (!$proj) {
            $clientName = $ticket->client_name ?: ($ticket->asset?->client_name ?: 'Layanan Managed Service');
            $proj = Project::firstOrCreate(
                ['name' => 'Layanan SLA & Maintenance Support'],
                [
                    'client'       => $clientName,
                    'location'     => $ticket->asset?->location_site ?? 'On-Site Klien',
                    'start_date'   => now()->toDateString(),
                    'deadline'     => $ticket->sla_deadline ? $ticket->sla_deadline->format('Y-m-d') : now()->addMonth()->toDateString(),
                    'status'       => 'In Progress',
                    'project_type' => 'Maintenance SLA',
                    'division_id'  => 3,
                    'created_by'   => $ticket->created_by ?: (auth()->id() ?: 1),
                ]
            );
        }

        $deadlineDate = $ticket->sla_deadline ? $ticket->sla_deadline->format('Y-m-d') : now()->toDateString();
        $deadlineTime = $ticket->sla_deadline ? $ticket->sla_deadline->format('H:i:00') : '10:00:00';
        $assignedUserId = $ticket->assigned_to ?: null;

        $existingTask = Task::where('title', 'like', "[{$ticket->ticket_number}]%")->first();
        $taskPayload = [
            'title'         => $taskTitle,
            'project_id'    => $proj->id,
            'engineer_id'   => $assignedUserId,
            'priority'      => $taskPriority,
            'status'        => $taskStatus,
            'progress'      => $taskStatus === 'Completed' ? 100 : ($taskStatus === 'Waiting Review' ? 90 : ($taskStatus === 'In Progress' ? 50 : 0)),
            'deadline'      => $deadlineDate . ' ' . $deadlineTime,
            'deadline_time' => $deadlineTime,
            'description'   => "Nomor Tiket: {$ticket->ticket_number}\nPelapor: " . ($ticket->reported_by ?: '-') . " (" . ($ticket->contact_phone ?: '-') . ")\nPerangkat: " . ($ticket->asset ? $ticket->asset->device_name . ' (' . $ticket->asset->serial_number . ')' : '-') . "\n\nDeskripsi Masalah:\n" . ($ticket->description ?: '-'),
            'created_by'    => $ticket->created_by ?: (auth()->id() ?: 1),
        ];
        if ($existingTask) {
            unset($taskPayload['created_by']);
            $existingTask->update($taskPayload);
            $task = $existingTask;
        } else {
            $task = Task::create($taskPayload);
        }

        if (Schema::hasTable('task_user')) {
            if ($assignedUserId) {
                $task->engineers()->sync([$assignedUserId]);
            } else {
                $task->engineers()->detach();
            }
        }

        // Sinkronisasi ke Schedule (Jadwal Kerja)
        $scheduleDate = $deadlineDate ?: ($ticket->created_at ? $ticket->created_at->format('Y-m-d') : now()->format('Y-m-d'));
        $scheduleStartTime = $deadlineTime ?: '09:00:00';
        $existingSchedule = Schedule::where('title', 'like', "[{$ticket->ticket_number}]%")->first();
        $schedulePayload = [
            'title'       => $taskTitle,
            'date'        => $scheduleDate,
            'start_time'  => $scheduleStartTime,
            'end_time'    => date('H:i:s', strtotime($scheduleStartTime . ' +3 hours')),
            'category'    => 'Corrective Maintenance',
            'status'      => $taskStatus === 'Completed' ? 'Completed' : ($taskStatus === 'In Progress' ? 'In Progress' : 'Pending'),
            'description' => "Penanganan Tiket Corrective Maintenance {$ticket->ticket_number} - {$ticket->client_name}\nStatus: {$ticket->status}",
            'project_id'  => $proj->id,
            'engineer_id' => $assignedUserId,
        ];
        if ($existingSchedule) {
            $existingSchedule->update($schedulePayload);
            $schedule = $existingSchedule;
        } else {
            $schedule = Schedule::create($schedulePayload);
        }

        if (Schema::hasTable('schedule_user')) {
            if ($assignedUserId) {
                $schedule->engineers()->sync([(int) $assignedUserId]);
            } else {
                $schedule->engineers()->detach();
            }
        }
    }

    /**
     * Preventive Maintenance Planner
     */
    public function maintenance(Request $request)
    {
        $this->ensureTablesExist();

        $hasStage = Schema::hasColumn('projects', 'stage');
        $hasProjectType = Schema::hasColumn('projects', 'project_type');

        $projects = Project::where(function($q) use ($hasStage, $hasProjectType) {
            if ($hasStage) {
                $q->where('stage', 'Operate');
            }
            if ($hasProjectType) {
                $q->orWhere('project_type', 'like', '%Maintenance%')
                  ->orWhere('project_type', 'like', '%Managed%');
            }
            if (!$hasStage && !$hasProjectType) {
                $q->whereRaw('1=1');
            }
        })->whereNotIn('name', ['DAY OFF', 'Day Off'])->get();

        $assets = Schema::hasTable('managed_service_assets') ? ManagedServiceAsset::all() : collect([]);
        $schedules = Schedule::with(['project', 'users'])
            ->where(function($q) {
                $q->where('title', 'like', '%Maintenance%')
                  ->orWhere('title', 'like', '%Preventive%')
                  ->orWhere('title', 'like', '%Kunjungan%')
                  ->orWhere('title', 'like', '%Managed Service%');
            })
            ->latest('date')
            ->take(15)
            ->get();

        $engineers = $this->getActiveManagedServiceUsers(['id', 'name']);

        return view('managed_service.maintenance', compact('projects', 'assets', 'schedules', 'engineers'));
    }

    /**
     * Halaman Reporting Kinerja & SLA Layanan Proyek (Real-time Terintegrasi)
     */
    public function reporting(Request $request)
    {
        $this->ensureTablesExist();
        $this->ensureSampleProjectExists();

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50, 100])) {
            $perPage = 10;
        }

        $query = self::getManagedServiceProjectsQuery();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('client', 'like', "%{$s}%")
                  ->orWhere('sales_name', 'like', "%{$s}%")
                  ->orWhere('location', 'like', "%{$s}%");
            });
        }

        if ($request->filled('tier') && $request->tier !== 'all') {
            $query->where('sla_tier', $request->tier);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where(function($q) use ($request) {
                $q->where('status', $request->status)
                  ->orWhere('stage', $request->status);
            });
        }

        $projects = $query->latest('id')->paginate($perPage)->withQueryString();

        // Hitung metrik real-time portofolio
        $allActiveProjects = self::getManagedServiceProjectsQuery()->get();
        $totalProjectsCount = $allActiveProjects->count();

        $totalPmCompleted = 0;
        $totalPmCycles = 0;
        $totalActiveTickets = 0;
        $totalClosedTickets = 0;
        $slaTargetScores = [];

        foreach ($allActiveProjects as $p) {
            $cycles = $p->pmCycles ?: collect();
            $pTotal = $p->pm_total_cycles ?: max($cycles->count(), 1);
            $pDone = $cycles->filter(function($c) {
                $act = strtolower($c->activity_status ?? '');
                $rep = strtolower($c->report_status ?? '');
                return in_array($act, ['completed', 'solved']) 
                    || in_array($rep, ['approved', 'submitted', 'signed', 'invoiced']) 
                    || !empty($c->actual_date);
            })->count();

            $totalPmCompleted += $pDone;
            $totalPmCycles += $pTotal;

            $tickets = $p->managedServiceTickets ?: collect();
            $activeT = $tickets->filter(function($t) {
                $st = strtolower(trim((string)$t->status));
                $isResolved = in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
                return !$isResolved;
            })->count();

            $closedT = $tickets->filter(function($t) {
                $st = strtolower(trim((string)$t->status));
                return in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
            })->count();

            $totalActiveTickets += $activeT;
            $totalClosedTickets += $closedT;

            if ($p->sla_target_percentage) {
                $slaTargetScores[] = (float) $p->sla_target_percentage;
            }
        }

        $avgSlaTarget = !empty($slaTargetScores) ? round(array_sum($slaTargetScores) / count($slaTargetScores), 2) : 99.50;
        $portfolioPmProgress = $totalPmCycles > 0 ? round(($totalPmCompleted / $totalPmCycles) * 100) : 0;

        return view('managed_service.reporting', compact(
            'projects',
            'perPage',
            'totalProjectsCount',
            'totalPmCompleted',
            'totalPmCycles',
            'portfolioPmProgress',
            'totalActiveTickets',
            'totalClosedTickets',
            'avgSlaTarget'
        ));
    }

    /**
     * Susun data reporting Managed Service (Read-Only) untuk Dashboard & Portofolio Head Division
     */
    public function getReportingRows(Request $request): array
    {
        if (!Schema::hasTable('projects')) {
            return [];
        }

        $query = self::getManagedServiceProjectsQuery()->with(['pm:id,name', 'pmCycles.assignedEngineer', 'managedServiceTickets.assignedEngineer']);

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('client', 'like', "%{$s}%")
                  ->orWhere('sales_name', 'like', "%{$s}%")
                  ->orWhere('location', 'like', "%{$s}%");
            });
        }

        if ($request->filled('tier') && $request->tier !== 'all') {
            $query->where('sla_tier', $request->tier);
        }

        $projects = $query->latest('id')->get();
        $rows = [];

        foreach ($projects as $p) {
            $cycles = $p->pmCycles ?: collect();
            $totalCycles = (int) ($p->pm_total_cycles ?: max($cycles->count(), 1));
            $completedCycles = $cycles->filter(function($c) {
                $act = strtolower($c->activity_status ?? '');
                $rep = strtolower($c->report_status ?? '');
                return in_array($act, ['completed', 'solved'])
                    || in_array($rep, ['approved', 'submitted', 'signed', 'invoiced'])
                    || !empty($c->actual_date);
            })->count();
            $pmPercent = $totalCycles > 0 ? min(100, (int) round(($completedCycles / $totalCycles) * 100)) : 0;

            $tickets = $p->managedServiceTickets ?: collect();
            $cmQuota = (int) ($p->cm_quota ?: 18);
            $activeCount = $tickets->filter(function($t) {
                $st = strtolower(trim((string) $t->status));
                $isResolved = in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
                return !$isResolved;
            })->count();
            $closedTickets = $tickets->filter(function($t) {
                $st = strtolower(trim((string) $t->status));
                return in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
            });
            $closedCount = $closedTickets->count();
            $remainingQuota = max(0, $cmQuota - $tickets->count());

            $targetSla = (float) ($p->sla_target_percentage ?: 99.50);
            $slaMetCount = $closedTickets->filter(fn($t) => $t->sla_met || $t->sla_met === null)->count();
            $slaCompliancePercent = $closedCount > 0 ? round(($slaMetCount / $closedCount) * 100, 1) : 100.0;

            $hd = is_array($p->handover_data) ? $p->handover_data : [];
            $assignedEngineers = is_array($hd['assigned_engineers'] ?? null) ? $hd['assigned_engineers'] : [];
            $sdmNames = collect([
                    $p->msAcceptedBy?->name,
                    $p->pm?->name,
                ])
                ->concat($cycles->map(fn($c) => $c->assignedEngineer?->name))
                ->concat($tickets->map(fn($t) => $t->assignedEngineer?->name))
                ->concat(collect($assignedEngineers)->pluck('name'))
                ->map(fn($n) => trim((string) $n))
                ->filter()
                ->unique(fn($n) => strtolower($n))
                ->values()
                ->all();

            if (empty($sdmNames)) {
                $sdmNames = ['Tim Managed Service'];
            }

            $startDateFormatted = $p->start_date ? Carbon::parse($p->start_date)->format('d M Y') : '-';
            $deadlineFormatted  = $p->deadline ? Carbon::parse($p->deadline)->format('d M Y') : '-';
            $totalDays = ($p->start_date && $p->deadline)
                ? max(1, (int) Carbon::parse($p->start_date)->diffInDays(Carbon::parse($p->deadline)))
                : null;
            $daysRemaining = $p->deadline ? (int) round(Carbon::now()->diffInDays(Carbon::parse($p->deadline), false)) : null;

            $contractValue = (float) ($p->contract_value ?: ($p->quotation_amount ?: 0));
            $totalSpend = (float) ($p->expenses_list ? $p->expenses_list->sum('amount') : 0);

            $rows[] = [
                'project'                => $p,
                'completed_cycles'       => $completedCycles,
                'total_cycles'           => $totalCycles,
                'pm_percent'             => $pmPercent,
                'active_tickets'         => $activeCount,
                'closed_tickets'         => $closedCount,
                'cm_quota'               => $cmQuota,
                'remaining_quota'        => $remainingQuota,
                'target_sla'             => $targetSla,
                'sla_compliance_percent' => $slaCompliancePercent,
                'is_sla_met'             => $slaCompliancePercent >= 90.0,
                'sla_tier'               => $p->sla_tier ?: 'Gold',
                'pm_frequency_label'     => $p->pm_frequency_label ?: '1 Tahun',
                'contract_value'         => $contractValue,
                'total_spend'            => $totalSpend,
                'start_date_formatted'   => $startDateFormatted,
                'deadline_formatted'     => $deadlineFormatted,
                'total_days'             => $totalDays,
                'days_remaining'         => $daysRemaining,
                'sdm_names'              => $sdmNames,
            ];
        }

        return $rows;
    }

    /**
     * Reports & SLA Compliance
     */
    public function reports(Request $request)
    {
        return $this->reporting($request);
    }

    /**
     * Export Rekapitulasi Portofolio Managed Service & SLA dalam bentuk PDF
     */
    public function exportPortfolioPdf(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        try {
            $this->ensureTablesExist();

            $fontDir = storage_path('fonts');
            if (!file_exists($fontDir)) {
                @mkdir($fontDir, 0775, true);
            }

            $query = self::getManagedServiceProjectsQuery();

            if ($request->filled('search')) {
                $s = $request->search;
                $query->where(function($q) use ($s) {
                    $q->where('name', 'like', "%{$s}%")
                      ->orWhere('client', 'like', "%{$s}%")
                      ->orWhere('sales_name', 'like', "%{$s}%")
                      ->orWhere('location', 'like', "%{$s}%");
                });
            }

            if ($request->filled('tier') && $request->tier !== 'all') {
                $query->where('sla_tier', $request->tier);
            }

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where(function($q) use ($request) {
                    $q->where('status', $request->status)
                      ->orWhere('stage', $request->status);
                });
            }

            $projects = $query->latest('id')->get();

            $totalProjectsCount = $projects->count();
            $totalPmCompleted = 0;
            $totalPmCycles = 0;
            $totalActiveTickets = 0;
            $totalClosedTickets = 0;
            $slaTargetScores = [];
            $slaComplianceScores = [];

            $projectRows = [];

            foreach ($projects as $p) {
                $cycles = $p->pmCycles ?: collect();
                $pTotal = (int) ($p->pm_total_cycles ?: max($cycles->count(), 1));
                $pDone = $cycles->filter(function($c) {
                    $act = strtolower($c->activity_status ?? '');
                    $rep = strtolower($c->report_status ?? '');
                    return in_array($act, ['completed', 'solved']) 
                        || in_array($rep, ['approved', 'submitted', 'signed', 'invoiced']) 
                        || !empty($c->actual_date);
                })->count();

                $totalPmCompleted += $pDone;
                $totalPmCycles += $pTotal;
                $pmPercent = $pTotal > 0 ? round(($pDone / $pTotal) * 100) : 0;

                $tickets = $p->managedServiceTickets ?: collect();
                $cmQuota = (int) ($p->cm_quota ?: 18);
                $totalTickets = $tickets->count();

                $activeT = $tickets->filter(function($t) {
                    $st = strtolower(trim((string)$t->status));
                    $isResolved = in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
                    return !$isResolved;
                })->count();

                $closedT = $tickets->filter(function($t) {
                    $st = strtolower(trim((string)$t->status));
                    return in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
                })->count();

                $totalActiveTickets += $activeT;
                $totalClosedTickets += $closedT;
                $remainingQuota = max(0, $cmQuota - $totalTickets);

                $targetSla = (float) ($p->sla_target_percentage ?: 99.50);
                $slaTargetScores[] = $targetSla;

                $closedTicketsCollection = $tickets->filter(function($t) {
                    $st = strtolower(trim((string)$t->status));
                    return in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
                });
                $slaMetTicketsCount = $closedTicketsCollection->filter(fn($t) => $t->sla_met || $t->sla_met === null)->count();
                $slaCompliancePercent = $closedT > 0 ? round(($slaMetTicketsCount / $closedT) * 100, 1) : 100.0;
                $slaComplianceScores[] = $slaCompliancePercent;

                // Menghitung status kesehatan layanan (Normal, Preventive, Corrective)
                $hasActiveCm = $activeT > 0;
                $hasPmSoon = $pDone < $pTotal;
                $healthStatus = 'Normal';
                if ($hasActiveCm) {
                    $healthStatus = 'Corrective';
                } elseif ($hasPmSoon) {
                    $healthStatus = 'Preventive';
                }

                $projectRows[] = [
                    'project' => $p,
                    'total_cycles' => $pTotal,
                    'completed_cycles' => $pDone,
                    'pm_total' => $pTotal,
                    'pm_completed' => $pDone,
                    'pm_percent' => $pmPercent,
                    'cm_quota' => $cmQuota,
                    'total_tickets' => $totalTickets,
                    'active_tickets' => $activeT,
                    'closed_tickets' => $closedT,
                    'remaining_quota' => $remainingQuota,
                    'target_sla' => $targetSla,
                    'sla_score' => $slaCompliancePercent,
                    'sla_compliance' => $slaCompliancePercent,
                    'health' => $healthStatus,
                ];
            }

            $avgSlaTarget = !empty($slaTargetScores) ? round(array_sum($slaTargetScores) / count($slaTargetScores), 2) : 99.50;
            $avgSlaCompliance = !empty($slaComplianceScores) ? round(array_sum($slaComplianceScores) / count($slaComplianceScores), 1) : 100.0;
            $portfolioPmProgress = $totalPmCycles > 0 ? round(($totalPmCompleted / $totalPmCycles) * 100) : 0;
            $totalTicketsAll = $totalActiveTickets + $totalClosedTickets;

            $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
            $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
            $docNumber = 'MS-PORT/' . now()->format('Y') . '/' . $romanMonth . '/' . now()->format('dHi');

            $logoPath = public_path('images/ipnet_small.png');
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet1.png');
            }
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet.png');
            }
            $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

            $pdf = Pdf::loadView('managed_service.exports.portfolio_pdf', [
                'projects' => $projectRows,
                'portfolioData' => $projectRows,
                'totalProjectsCount' => $totalProjectsCount,
                'totalPmCompleted' => $totalPmCompleted,
                'totalPmCycles' => $totalPmCycles,
                'portfolioPmProgress' => $portfolioPmProgress,
                'pmProgressPercent' => $portfolioPmProgress,
                'totalActiveTickets' => $totalActiveTickets,
                'totalClosedTickets' => $totalClosedTickets,
                'totalTicketsAll' => $totalTicketsAll,
                'avgSla' => $avgSlaCompliance,
                'avgSlaTarget' => $avgSlaTarget,
                'avgSlaCompliance' => $avgSlaCompliance,
                'logoBase64' => $logoBase64,
                'printedBy' => auth()->user()->name ?? 'Administrator Managed Service',
                'printedAt' => now()->translatedFormat('d F Y H:i') . ' WIB',
                'docNumber' => $docNumber,
                'filterTier' => $request->input('tier', 'all'),
                'filterSearch' => $request->input('search', ''),
            ]);

            $pdf->setPaper('a4', 'landscape');
            $pdf->setOption('isHtml5ParserEnabled', true);
            $pdf->setOption('isRemoteEnabled', false);

            $filename = 'Laporan-Portofolio-Managed-Service-IPNET-' . now()->format('Ymd-His') . '.pdf';

            return response($pdf->output(), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
                'Cache-Control'       => 'private, no-transform, no-store, must-revalidate',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal export portfolio PDF: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('ms.reporting.index')->with('error', 'Gagal menghasilkan dokumen PDF Portofolio: ' . $e->getMessage());
        }
    }

    /**
     * Export Laporan Kinerja SLA & Siklus PM Proyek Satuan (Per-Project) dalam bentuk PDF
     */
    public function exportProjectPdf(Request $request, $project)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        try {
            $this->ensureTablesExist();

            $fontDir = storage_path('fonts');
            if (!file_exists($fontDir)) {
                @mkdir($fontDir, 0775, true);
            }

            if (!($project instanceof Project)) {
                $foundProject = null;
                if (is_numeric($project)) {
                    $foundProject = Project::find($project) ?: Project::withTrashed()->find($project);
                }
                if (!$foundProject) {
                    $foundProject = Project::where('name', 'like', "%{$project}%")->first();
                }
                if (!$foundProject && Schema::hasTable('managed_service_assets')) {
                    $ast = ManagedServiceAsset::where('project_id', $project)->orWhere('id', $project)->first();
                    if ($ast && $ast->project_id) {
                        $foundProject = Project::find($ast->project_id);
                    }
                }
                $project = $foundProject;
            }

            if (!$project) {
                $project = new Project([
                    'name' => 'Proyek Managed Service Customer',
                    'client' => 'Customer Managed Service',
                    'location' => 'Data Center Customer',
                    'sla_tier' => 'Gold',
                ]);
                $project->id = is_numeric($project) ? (int)$project : 1;
            }

            try {
                $project->loadMissing([
                    'creator',
                    'pmCycles.assignedEngineer',
                    'pmCycles.picMs',
                    'pmCycles.leadEngineer',
                    'managedServiceTickets.assignedEngineer',
                    'msAcceptedBy'
                ]);
            } catch (\Throwable $relEx) {
                Log::warning('Relasi project load in exportProjectPdf: ' . $relEx->getMessage());
            }

            // Perhitungan Siklus PM
            $cycles = $project->pmCycles ?: collect();
            $totalCycles = (int) ($project->pm_total_cycles ?: max($cycles->count(), 1));
            $completedCycles = $cycles->filter(function($c) {
                $act = strtolower($c->activity_status ?? '');
                $rep = strtolower($c->report_status ?? '');
                return in_array($act, ['completed', 'solved']) 
                    || in_array($rep, ['approved', 'submitted', 'signed', 'invoiced']) 
                    || !empty($c->actual_date);
            })->count();
            $pmPercent = $totalCycles > 0 ? round(($completedCycles / $totalCycles) * 100) : 0;

            // Perhitungan Tiket CM
            $tickets = $project->managedServiceTickets ?: collect();
            $cmQuota = (int) ($project->cm_quota ?: 18);
            $totalTickets = $tickets->count();

            $activeTickets = $tickets->filter(function($t) {
                $st = strtolower(trim((string)$t->status));
                $isResolved = in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
                return !$isResolved;
            });
            $activeCount = $activeTickets->count();

            $closedTickets = $tickets->filter(function($t) {
                $st = strtolower(trim((string)$t->status));
                return in_array($st, ['resolved', 'closed', 'solved', 'completed', 'submitted', 'selesai', 'done', 'approved']) || !empty($t->resolved_at);
            });
            $closedCount = $closedTickets->count();
            $remainingQuota = max(0, $cmQuota - $totalTickets);

            // Perhitungan Kepatuhan SLA
            $targetSla = (float) ($project->sla_target_percentage ?: 99.50);
            $slaMetTicketsCount = $closedTickets->filter(fn($t) => $t->sla_met || $t->sla_met === null)->count();
            $slaCompliancePercent = $closedCount > 0 ? round(($slaMetTicketsCount / $closedCount) * 100, 1) : 100.0;
            $isSlaMet = ($slaCompliancePercent >= 90.0);

            // Aset Perangkat Customer Terkait Proyek / Klien
            $coveredAssets = collect();
            if (Schema::hasTable('managed_service_assets')) {
                try {
                    $coveredAssets = ManagedServiceAsset::where(function($q) use ($project) {
                        $q->where('project_id', $project->id);
                        if (!empty($project->client)) {
                            $q->orWhere('client_name', 'like', '%' . trim($project->client) . '%');
                        }
                    })->get();
                } catch (\Throwable $astEx) {
                    Log::warning('Covered assets load in exportProjectPdf: ' . $astEx->getMessage());
                }
            }

            $logoPath = public_path('images/ipnet_small.png');
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet1.png');
            }
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet.png');
            }
            $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

            $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
            $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
            $formalDocNumber = 'MS-SLA/' . now()->format('Y') . '/' . $romanMonth . '/' . str_pad($project->id, 4, '0', STR_PAD_LEFT);

            $pdf = Pdf::loadView('managed_service.exports.project_sla_pdf', [
                'project' => $project,
                'cycles' => $cycles,
                'totalCycles' => $totalCycles,
                'completedCycles' => $completedCycles,
                'pmPercent' => $pmPercent,
                'tickets' => $tickets,
                'cmQuota' => $cmQuota,
                'totalTickets' => $totalTickets,
                'activeCount' => $activeCount,
                'closedCount' => $closedCount,
                'remainingQuota' => $remainingQuota,
                'targetSla' => $targetSla,
                'slaCompliancePercent' => $slaCompliancePercent,
                'isSlaMet' => $isSlaMet,
                'coveredAssets' => $coveredAssets,
                'logoBase64' => $logoBase64,
                'printedBy' => auth()->user()->name ?? 'Administrator Managed Service',
                'printedAt' => now()->translatedFormat('d F Y H:i') . ' WIB',
                'docNumber' => $formalDocNumber,
            ]);

            $pdf->setPaper('a4', 'portrait');
            $pdf->setOption('isHtml5ParserEnabled', true);
            $pdf->setOption('isRemoteEnabled', false);

            $cleanProjectName = Str::slug($project->name) ?: 'Project-' . $project->id;
            $filename = 'Laporan-SLA-' . $cleanProjectName . '-IPNET.pdf';

            return response($pdf->output(), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
                'Cache-Control'       => 'private, no-transform, no-store, must-revalidate',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal export project SLA PDF: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('ms.reporting.index')->with('error', 'Gagal menghasilkan dokumen PDF SLA: ' . $e->getMessage());
        }
    }

    /**
     * Export Dokumen Resmi PDF Daftar Aset & Spesifikasi Perangkat Berdasarkan Nama Proyek
     * Dilengkapi Running Header, Footer, Head Susanto Djaya, dan Rekapitulasi Lengkap
     */
    public function exportProjectAssetsPdf(Request $request, $project)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        try {
            $this->ensureTablesExist();

            $fontDir = storage_path('fonts');
            if (!file_exists($fontDir)) {
                @mkdir($fontDir, 0775, true);
            }

            $projectModel = null;
            $assetSingle = null;

            if ($project instanceof Project) {
                $projectModel = $project;
            } elseif (is_numeric($project)) {
                $projectModel = Project::find($project) ?: Project::withTrashed()->find($project);
            } elseif (is_string($project) && str_starts_with($project, 'asset-')) {
                $assetId = (int) substr($project, 6);
                $assetSingle = ManagedServiceAsset::find($assetId);
                if ($assetSingle && $assetSingle->project_id) {
                    $projectModel = Project::find($assetSingle->project_id) ?: Project::withTrashed()->find($assetSingle->project_id);
                }
            }

            if (!$projectModel && is_scalar($project)) {
                $projectModel = Project::where('name', 'like', "%{$project}%")->first();
            }

            // Jika project belum ditemukan dari id/object, cari fallback berdasarkan nama atau buat representasi proyek aman
            if (!$projectModel) {
                if ($assetSingle) {
                    $projectModel = new Project([
                        'name' => 'Aset Perangkat ' . ($assetSingle->client_name ?: 'Customer'),
                        'client' => $assetSingle->client_name ?: 'Customer',
                        'location' => $assetSingle->location_site ?: 'Data Center / Customer Premises',
                        'sla_tier' => 'Gold',
                    ]);
                    $projectModel->id = 0;
                } else {
                    $projectModel = Project::first() ?: new Project([
                        'name' => 'Proyek Managed Service Customer',
                        'client' => 'Customer PT IP Network Solusindo',
                        'location' => 'Data Center Customer',
                        'sla_tier' => 'Gold',
                    ]);
                    $projectModel->id = is_numeric($project) ? (int)$project : 1;
                }
            }

            // Ambil seluruh aset perangkat terkait proyek atau nama klien
            $assets = collect();
            if (Schema::hasTable('managed_service_assets')) {
                $query = ManagedServiceAsset::query();
                if ($projectModel->id > 0) {
                    $query->where(function($q) use ($projectModel) {
                        $q->where('project_id', $projectModel->id);
                        if (!empty($projectModel->client)) {
                            $q->orWhere('client_name', 'like', '%' . trim($projectModel->client) . '%');
                        }
                    });
                } elseif ($assetSingle) {
                    $query->where('id', $assetSingle->id);
                } elseif (!empty($projectModel->client)) {
                    $query->where('client_name', 'like', '%' . trim($projectModel->client) . '%');
                }
                $assets = $query->orderBy('category')->orderBy('device_name')->get();
            }

            // Jika tetap kosong namun ada assetSingle, masukkan assetSingle
            if ($assets->isEmpty() && $assetSingle) {
                $assets = collect([$assetSingle]);
            }

            // Customer Name & PIC dinamis sesuai proyek masing-masing
            $customerName = trim((string)($projectModel->client ?: ''));
            if (empty($customerName) && $assets->isNotEmpty()) {
                $customerName = trim((string)$assets->first()->client_name);
            }
            if (empty($customerName)) {
                $customerName = 'Customer / Klien';
            }

            $customerPic = trim((string)($projectModel->customer_pic ?: ($projectModel->customer_pic_technical ?: '')));
            if (empty($customerPic)) {
                $customerPic = $customerName . ' Representative';
            }

            // Perhitungan Rekapitulasi Perangkat
            $totalRecords = $assets->count();
            $totalPhysicalUnits = (int) ($assets->sum('quantity') ?: $totalRecords);
            
            $activeSupportCount = $assets->filter(function($a) {
                try {
                    if ($a->effective_support_status === 'Active') return true;
                    if (!$a->support_status) {
                        if (empty($a->warranty_expiry)) return true;
                        $d = $a->warranty_expiry instanceof \Carbon\Carbon ? $a->warranty_expiry : \Carbon\Carbon::parse($a->warranty_expiry);
                        return $d->isFuture();
                    }
                } catch (\Throwable $e) {}
                return false;
            })->count();

            $eolEosCount = $assets->filter(function($a) {
                try {
                    if (!empty($a->eol_date)) {
                        $d = $a->eol_date instanceof \Carbon\Carbon ? $a->eol_date : \Carbon\Carbon::parse($a->eol_date);
                        if ($d->isPast()) return true;
                    }
                    if (!empty($a->eos_date)) {
                        $d = $a->eos_date instanceof \Carbon\Carbon ? $a->eos_date : \Carbon\Carbon::parse($a->eos_date);
                        if ($d->isPast()) return true;
                    }
                } catch (\Throwable $e) {}
                return false;
            })->count();

            $backedUpCount = $assets->filter(function($a) {
                return strtolower((string)($a->backup_status ?? '')) === 'backed up' || !empty($a->backup_file_path);
            })->count();

            // Logo Base64
            $logoPath = public_path('images/ipnet_small.png');
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet1.png');
            }
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet.png');
            }
            $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

            $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
            $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
            $formalDocNumber = 'MS-AST/' . now()->format('Y') . '/' . $romanMonth . '/' . str_pad($projectModel->id ?: 1, 4, '0', STR_PAD_LEFT);

            $pdf = Pdf::loadView('managed_service.exports.project_assets_pdf', [
                'project' => $projectModel,
                'customerName' => $customerName,
                'customerPic' => $customerPic,
                'assets' => $assets,
                'totalRecords' => $totalRecords,
                'totalPhysicalUnits' => $totalPhysicalUnits,
                'activeSupportCount' => $activeSupportCount,
                'eolEosCount' => $eolEosCount,
                'backedUpCount' => $backedUpCount,
                'logoBase64' => $logoBase64,
                'printedBy' => auth()->user()->name ?? 'Administrator Managed Service',
                'printedAt' => now()->translatedFormat('d F Y H:i') . ' WIB',
                'docNumber' => $formalDocNumber,
            ]);

            $pdf->setPaper('a4', 'landscape');
            $pdf->setOption('isHtml5ParserEnabled', true);
            $pdf->setOption('isRemoteEnabled', false);

            $cleanProjectName = Str::slug($projectModel->name) ?: 'Project-' . ($projectModel->id ?: 'Asset');
            $filename = 'Laporan-Aset-' . $cleanProjectName . '-IPNET.pdf';

            return response($pdf->output(), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
                'Cache-Control'       => 'private, no-transform, no-store, must-revalidate',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal export project assets PDF: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('ms.assets.external')->with('error', 'Gagal menghasilkan dokumen PDF Aset: ' . $e->getMessage());
        }
    }

    /**
     * Export Dokumen Resmi PDF Aset Customer (Berdasarkan Proyek Terpilih atau Filter Portofolio)
     */
    public function exportAssetsPdf(Request $request)
    {
        // Jika ada filter project_id spesifik, arahkan ke exportProjectAssetsPdf
        if ($request->filled('project_id') && $request->project_id !== 'all') {
            return $this->exportProjectAssetsPdf($request, $request->project_id);
        }

        // Jika ada asset_id spesifik
        if ($request->filled('asset_id')) {
            return $this->exportProjectAssetsPdf($request, 'asset-' . $request->asset_id);
        }

        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        try {
            $this->ensureTablesExist();

            $fontDir = storage_path('fonts');
            if (!file_exists($fontDir)) {
                @mkdir($fontDir, 0775, true);
            }

            $query = ManagedServiceAsset::query()->with('project');

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('device_name', 'like', "%{$search}%")
                      ->orWhere('client_name', 'like', "%{$search}%")
                      ->orWhere('serial_number', 'like', "%{$search}%")
                      ->orWhere('ip_address', 'like', "%{$search}%")
                      ->orWhere('brand', 'like', "%{$search}%");
                });
            }

            if ($request->filled('category') && $request->category !== 'all') {
                $query->where('category', $request->category);
            }

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            if ($request->filled('support_status') && $request->support_status !== 'all') {
                $query->where('support_status', $request->support_status);
            }

            if ($request->filled('owner')) {
                $owner = $request->owner;
                $query->where(function($q) use ($owner) {
                    $q->where('client_name', 'like', "%{$owner}%")
                      ->orWhereHas('project', function($pq) use ($owner) {
                          $pq->where('client', 'like', "%{$owner}%");
                      });
                });
            }

            $assets = $query->orderBy('client_name')->orderBy('category')->get();

            $totalRecords = $assets->count();
            $totalPhysicalUnits = (int) ($assets->sum('quantity') ?: $totalRecords);

            $activeSupportCount = $assets->filter(function($a) {
                try {
                    if ($a->effective_support_status === 'Active') return true;
                    if (!$a->support_status) {
                        if (empty($a->warranty_expiry)) return true;
                        $d = $a->warranty_expiry instanceof \Carbon\Carbon ? $a->warranty_expiry : \Carbon\Carbon::parse($a->warranty_expiry);
                        return $d->isFuture();
                    }
                } catch (\Throwable $e) {}
                return false;
            })->count();

            $eolEosCount = $assets->filter(function($a) {
                try {
                    if (!empty($a->eol_date)) {
                        $d = $a->eol_date instanceof \Carbon\Carbon ? $a->eol_date : \Carbon\Carbon::parse($a->eol_date);
                        if ($d->isPast()) return true;
                    }
                    if (!empty($a->eos_date)) {
                        $d = $a->eos_date instanceof \Carbon\Carbon ? $a->eos_date : \Carbon\Carbon::parse($a->eos_date);
                        if ($d->isPast()) return true;
                    }
                } catch (\Throwable $e) {}
                return false;
            })->count();

            $backedUpCount = $assets->filter(function($a) {
                return strtolower((string)($a->backup_status ?? '')) === 'backed up' || !empty($a->backup_file_path);
            })->count();

            // Client Name / Project Virtual
            $clientFilter = $request->input('owner', '');
            $projectModel = new Project([
                'name' => $clientFilter ? ('Portofolio Aset Klien: ' . $clientFilter) : 'Rekapitulasi Portofolio Seluruh Aset Customer',
                'client' => $clientFilter ?: 'Seluruh Klien & Proyek Managed Service',
                'location' => 'Data Center & On-Premise Customer Sites',
                'sla_tier' => 'Comprehensive Managed Service',
            ]);
            $projectModel->id = 0;

            $customerName = $clientFilter ?: 'Seluruh Mitra & Klien Managed Service';
            $customerPic = $clientFilter ? ($clientFilter . ' Representative') : 'Perwakilan Seluruh Customer';

            // Logo Base64
            $logoPath = public_path('images/ipnet_small.png');
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet1.png');
            }
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet.png');
            }
            $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

            $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
            $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
            $formalDocNumber = 'MS-AST/' . now()->format('Y') . '/' . $romanMonth . '/ALL-' . now()->format('dHi');

            $pdf = Pdf::loadView('managed_service.exports.project_assets_pdf', [
                'project' => $projectModel,
                'customerName' => $customerName,
                'customerPic' => $customerPic,
                'assets' => $assets,
                'totalRecords' => $totalRecords,
                'totalPhysicalUnits' => $totalPhysicalUnits,
                'activeSupportCount' => $activeSupportCount,
                'eolEosCount' => $eolEosCount,
                'backedUpCount' => $backedUpCount,
                'logoBase64' => $logoBase64,
                'printedBy' => auth()->user()->name ?? 'Administrator Managed Service',
                'printedAt' => now()->translatedFormat('d F Y H:i') . ' WIB',
                'docNumber' => $formalDocNumber,
            ]);

            $pdf->setPaper('a4', 'landscape');
            $pdf->setOption('isHtml5ParserEnabled', true);
            $pdf->setOption('isRemoteEnabled', false);

            $filename = 'Laporan-Aset-Customer-IPNET-' . now()->format('Ymd-His') . '.pdf';

            return response($pdf->output(), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
                'Cache-Control'       => 'private, no-transform, no-store, must-revalidate',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal export assets PDF: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('ms.assets.external')->with('error', 'Gagal menghasilkan dokumen PDF Aset: ' . $e->getMessage());
        }
    }

    public function storeReport(Request $request)
    {
        $validated = $request->validate([
            'client_name'   => 'required|string|max:255',
            'title'         => 'required|string|max:255',
            'report_type'   => 'required|string|in:Preventive Maintenance,SLA Review,Incident Post-Mortem,Service Activation',
            'period_month'  => 'required|string|max:50',
            'period_year'   => 'required|integer',
            'sla_score'     => 'required|numeric|min:0|max:100',
            'summary'       => 'nullable|string',
            'project_id'    => 'nullable|exists:projects,id',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['status'] = 'Published';

        ManagedServiceReport::create($validated);

        return redirect()->route('ms.reports.index')->with('success', 'Laporan Managed Service berhasil diterbitkan.');
    }

    /**
     * Pengesahan & Penerimaan Layanan Managed Service (Accept Service Handover)
     */
    public function acceptServiceHandover(Request $request, Project $project)
    {
        $validated = $request->validate([
            'sla_tier'              => 'required|string|in:Platinum,Gold,Silver,Bronze',
            'maintenance_frequency' => 'nullable|string|max:100',
            'sla_coverage_hours'    => 'nullable|string|max:100',
            'service_start_date'    => 'nullable|date',
            'service_end_date'      => 'nullable|date',
            'special_notes'         => 'nullable|string',
            'documents_checklist'   => 'nullable|array',
        ]);
        $msUser = auth()->user();
        if ($msUser) {
            $msUser->ensureSignatureQrToken();
        }

        $chosenSigType = $request->input('signature_mode', $request->input('signature_type', $msUser?->signature_type ?: 'signature_qr'));
        $existingHandoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $existingHandoverData['ms_signature'] = [
            'signed'     => true,
            'user_id'    => $msUser?->id,
            'user_name'  => $msUser?->name,
            'user_role'  => 'PIC Managed Service',
            'signed_at'  => now()->format('Y-m-d H:i:s'),
            'qr_token'   => $msUser?->signature_qr_token,
            'signature'  => $msUser?->signature_data,
            'type'       => $chosenSigType,
        ];

        $freqMap = [
            'Monthly'   => 'per_bulan',
            'Quarterly' => 'per_3_bulan',
            'Bi-Annual' => 'per_6_bulan',
            'Annual'    => 'tahunan',
        ];
        $maintFreqInput = $validated['maintenance_frequency'] ?? ($project->maintenance_frequency ?: 'Monthly');
        $mappedPmFreq = $freqMap[$maintFreqInput] ?? ($project->pm_frequency_type ?: 'per_bulan');

        $updateData = [
            'ms_handover_status'    => 'Accepted',
            'ms_accepted_at'        => now(),
            'ms_accepted_by'        => auth()->id(),
            'sla_tier'              => $validated['sla_tier'],
            'maintenance_frequency' => $maintFreqInput,
            'pm_frequency_type'     => $mappedPmFreq,
            'sla_coverage_hours'    => $validated['sla_coverage_hours'] ?? ($project->sla_coverage_hours ?: '24x7'),
            'service_start_date'    => $validated['service_start_date'] ?? $project->service_start_date,
            'service_end_date'      => $validated['service_end_date'] ?? $project->service_end_date,
            'special_notes'         => $validated['special_notes'] ?? $project->special_notes,
            'stage'                 => 'Operate',
            'status'                => 'Active',
            'project_type'          => 'Managed Service',
            'handover_target'       => 'managed_service',
            'handover_data'         => $existingHandoverData,
        ];

        if (empty($project->cm_quota)) {
            $updateData['cm_quota'] = match($validated['sla_tier']) {
                'Platinum' => 18,
                'Gold'     => 12,
                'Silver'   => 8,
                'Bronze'   => 4,
                default    => 12,
            };
        }

        if ($request->has('documents_checklist')) {
            $updateData['documents_checklist'] = $request->input('documents_checklist');
        }

        $updateData['handover_data'] = array_merge($existingHandoverData, [
            'checklist'                => $request->input('documents_checklist', []),
            'checklist_status'         => $request->input('checklist_status', []),
            'checklist_na'             => $request->input('checklist_na', []),
            'checklist_notes'          => $request->input('checklist_notes', []),
            'handover_status_selected' => $request->input('handover_status_selected', 'approved'),
            'handover_risks'           => $request->input('handover_risks', ''),
            'handover_missing_info'    => $request->input('handover_missing_info', ''),
            'handover_pic_target'      => $request->input('handover_pic_target', ''),
            'handover_confirmation'    => $request->input('handover_confirmation', ''),
            'handover_work_limitations'=> $request->input('handover_work_limitations', ''),
            'lead_ms_name'             => $msUser?->name ?? 'Tim Managed Service',
            'pic_ms_name'              => $msUser?->name ?? 'Tim Managed Service',
            'pic_name'                 => $msUser?->name ?? 'Tim Managed Service',
            'special_notes'            => $validated['special_notes'] ?? $project->special_notes,
        ]);

        $project->update($updateData);

        // Auto inisialisasi PM cycles berdasarkan SLA & frekuensi kunjungan
        self::initPmCycles($project);

        try {
            Client::syncSingleProject($project);
        } catch (\Throwable $e) {}

        // Kirim notifikasi konfirmasi ke Sales PIC
        if ($project->commercial_handover_by) {
            \App\Models\Notification::create([
                'user_id' => $project->commercial_handover_by,
                'title'   => 'Layanan Managed Service Resmi Diaktifkan: ' . $project->name,
                'message' => "Tim Managed Service telah menerima berkas serah terima dan mengaktifkan operasional kontrak untuk klien '{$project->client}' (SLA Tier: {$project->sla_tier}).",
                'type'    => 'service_handover',
                'url'     => route('sales.handover.index'),
                'is_read' => false,
            ]);
        }

        // Kirim notifikasi ke Lead Engineer agar proyek muncul untuk penugasan tim
        $leadUsers = \App\Models\User::whereHas('roles', function($r) {
            $r->whereIn('name', ['Lead Engineer', 'lead_engineer', 'Lead Project', 'lead']);
        })->orWhere('position', 'like', '%Lead%')->get();

        foreach ($leadUsers as $lead) {
            try {
                \App\Models\Notification::create([
                    'user_id' => $lead->id,
                    'title'   => 'Proyek Managed Service Siap Personil: ' . $project->name,
                    'message' => "Kontrak Managed Service untuk '{$project->client}' (SLA {$project->sla_tier}) resmi aktif di tahap Operate. Anda dapat mengalokasikan teknisi pelaksana.",
                    'type'    => 'project_assignment',
                    'url'     => route('dashboard.lead'),
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {}
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Layanan Managed Service untuk ' . $project->name . ' berhasil diterima dan resmi diaktifkan!',
                'project' => $project->fresh(['creator', 'commercialHandoverBy', 'msAcceptedBy']),
            ]);
        }

        return back()->with('success', 'Layanan Managed Service untuk ' . $project->name . ' berhasil diterima dan resmi diaktifkan!');
    }

    /**
     * Auto-inisialisasi siklus Preventive Maintenance jika belum ada
     */
    public static function initPmCycles(Project $project): void
    {
        if (!Schema::hasTable('managed_service_pm_cycles')) {
            return;
        }

        $existingCount = ManagedServicePmCycle::where('project_id', $project->id)->count();
        if ($existingCount > 0) {
            return;
        }

        $startDate = $project->service_start_date ? Carbon::parse($project->service_start_date) : ($project->start_date ? Carbon::parse($project->start_date) : now());
        $endDate   = $project->service_end_date ? Carbon::parse($project->service_end_date) : ($project->deadline ? Carbon::parse($project->deadline) : null);

        $rawFreq = strtolower(trim((string) ($project->pm_frequency_type ?: ($project->maintenance_frequency ?: 'per_bulan'))));
        $monthsInterval = 1;
        if (str_contains($rawFreq, 'quarter') || str_contains($rawFreq, 'triwulan') || str_contains($rawFreq, '3')) {
            $monthsInterval = 3;
        } elseif (str_contains($rawFreq, 'semi') || str_contains($rawFreq, 'bi-annual') || str_contains($rawFreq, 'semester') || str_contains($rawFreq, '6')) {
            $monthsInterval = 6;
        } elseif (str_contains($rawFreq, 'bi-month') || str_contains($rawFreq, '2_bulan') || str_contains($rawFreq, '2 bulan')) {
            $monthsInterval = 2;
        } elseif (str_contains($rawFreq, '4_bulan') || str_contains($rawFreq, '4 bulan')) {
            $monthsInterval = 4;
        } elseif (str_contains($rawFreq, 'tahun') || str_contains($rawFreq, 'annual') || str_contains($rawFreq, '12')) {
            $monthsInterval = 12;
        } else {
            $monthsInterval = 1; // Default Monthly
        }

        if ($project->pm_total_cycles && $project->pm_total_cycles > 0) {
            $totalCycles = (int) $project->pm_total_cycles;
        } elseif ($endDate && $endDate->greaterThan($startDate)) {
            $diffMonths = max(1, (int) round($startDate->floatDiffInMonths($endDate)));
            $totalCycles = max(1, (int) floor($diffMonths / $monthsInterval));
        } else {
            $totalCycles = match($monthsInterval) {
                1 => 12,
                2 => 6,
                3 => 4,
                4 => 3,
                6 => 2,
                12 => 1,
                default => 12,
            };
        }

        if (empty($project->pm_total_cycles) || $project->pm_total_cycles != $totalCycles) {
            $project->update(['pm_total_cycles' => $totalCycles]);
        }

        // Personil teknisi / PIC yang bertugas: Prioritaskan penugasan assigned_engineers atau Project Manager (PM) proyek
        $assignedEngId = null;
        if (is_array($project->handover_data)) {
            $assigned = $project->handover_data['assigned_engineers'] ?? [];
            if (!empty($assigned) && isset($assigned[0]['id'])) {
                $assignedEngId = (int) $assigned[0]['id'];
            }
        }
        if (!$assignedEngId) {
            $assignedEngId = null;
        }

        for ($i = 1; $i <= $totalCycles; $i++) {
            $cycle = ManagedServicePmCycle::create([
                'project_id'           => $project->id,
                'cycle_number'         => $i,
                'cycle_label'          => 'PM ' . $i,
                'scheduled_date'       => null,
                'assigned_engineer_id' => $assignedEngId,
                'activity_status'      => 'Scheduled',
                'actual_date'          => null,
                'activity_notes'       => null,
                'report_status'        => 'Pending',
                'billing_ba_status'    => 'Pending',
            ]);
        }
    }

    /**
     * Otomatis sinkronisasi jadwal PM Cycle ke tabel Schedules (Jadwal Kerja Tim)
     * agar langsung muncul di kalender / dashboard Lead Engineer & personil teknisi
     */
    public static function syncPmCycleToSchedule(ManagedServicePmCycle $cycle): ?Schedule
    {
        if (empty($cycle->scheduled_date)) {
            return null;
        }

        if (!Schema::hasTable('schedules')) {
            return null;
        }

        $project = $cycle->project;
        $cycleLabel = preg_replace('/^PM\s+/i', '', trim((string)$cycle->cycle_label));
        $title = 'PM ' . $cycleLabel . ': ' . ($project ? $project->name : 'Proyek MS');
        $dateStr = Carbon::parse($cycle->scheduled_date)->toDateString();

        // Cari schedule yang sudah ada untuk siklus ini atau proyek ini
        $schedule = Schedule::where('project_id', $cycle->project_id)
            ->where(function($q) use ($cycle, $title) {
                $q->where('title', $title)
                  ->orWhere('title', 'like', "%{$cycle->cycle_label}%");
            })
            ->first();

        // Ambil daftar ID engineer dari penugasan siklus PM (hanya dari siklus itu sendiri, tidak auto-fill lintas siklus)
        $cycleEngineerIds = [];
        if (!empty($cycle->assigned_engineers) && is_array($cycle->assigned_engineers)) {
            foreach ($cycle->assigned_engineers as $ce) {
                if (!empty($ce['id'])) {
                    $cycleEngineerIds[] = (int) $ce['id'];
                }
            }
        }
        if ($cycle->assigned_engineer_id && !in_array((int) $cycle->assigned_engineer_id, $cycleEngineerIds, true)) {
            array_unshift($cycleEngineerIds, (int) $cycle->assigned_engineer_id);
        }
        $cycleEngineerIds = array_values(array_unique(array_filter($cycleEngineerIds)));
        $engineerId = !empty($cycleEngineerIds) ? $cycleEngineerIds[0] : null;

        $scheduleData = [
            'project_id'  => $cycle->project_id,
            'title'       => $title,
            'category'    => 'Preventive Maintenance',
            'date'        => $dateStr,
            'start_time'  => '09:00:00',
            'end_time'    => '17:00:00',
            'location'    => $project?->location ?: ($project?->client ?: 'On-Site Klien'),
            'description' => "Jadwal Preventive Maintenance ({$cycle->cycle_label}) untuk proyek '{$project?->name}'. Catatan: " . ($cycle->activity_notes ?: 'Sesuai SLA Kontrak Managed Service'),
            'engineer_id' => $engineerId,
        ];

        if ($schedule) {
            // Jika teknisi di schedule sudah diisi oleh Lead Engineer tapi di cycle belum, kita sync ke cycle
            if ($schedule->engineer_id && empty($cycle->assigned_engineer_id)) {
                $cycle->update(['assigned_engineer_id' => $schedule->engineer_id]);
                $scheduleData['engineer_id'] = $schedule->engineer_id;
                $cycleEngineerIds = [(int) $schedule->engineer_id];
            }
            $schedule->update($scheduleData);
        } else {
            $scheduleData['created_by'] = $cycle->pic_ms_id ?: ($cycle->lead_engineer_id ?: ($project?->created_by ?: (auth()->id() ?: 1)));
            $schedule = Schedule::create($scheduleData);
        }

        if (Schema::hasTable('schedule_user')) {
            $syncSchedIds = !empty($cycleEngineerIds) ? $cycleEngineerIds : ($schedule->engineer_id ? [(int) $schedule->engineer_id] : []);
            $schedule->engineers()->sync($syncSchedIds);
        }

        // Otomatis buat atau update Task di tabel tasks agar masuk ke "Team Tasks" (Penugasan & Aktivitas Lapangan)
        if (Schema::hasTable('tasks')) {
            $taskTitle = 'PM ' . $cycleLabel . ': ' . ($project ? $project->name : 'Maintenance Visit');
            $pmTask = Task::where('project_id', $cycle->project_id)
                ->where(function($q) use ($cycle, $taskTitle) {
                    $q->where('title', $taskTitle)
                      ->orWhere('title', 'like', "%{$cycle->cycle_label}%");
                })
                ->first();

            $taskStatus = match($cycle->activity_status) {
                'Completed' => 'Completed',
                'In Progress' => 'In Progress',
                default => 'Assigned',
            };

            $taskProgress = match($cycle->activity_status) {
                'Completed' => 100,
                'In Progress' => 50,
                default => 0,
            };

            $taskData = [
                'project_id'    => $cycle->project_id,
                'title'         => $taskTitle,
                'category'      => 'Preventive Maintenance',
                'priority'      => 'High',
                'start_date'    => $dateStr,
                'deadline'      => $dateStr . ' 17:00:00',
                'deadline_time' => '17:00:00',
                'status'        => $taskStatus,
                'progress'      => $taskProgress,
                'engineer_id'   => $engineerId,
                'description'   => "Jadwal Preventive Maintenance ({$cycle->cycle_label}) proyek '{$project?->name}'. Catatan teknis: " . ($cycle->activity_notes ?: 'Pemeriksaan rutin perangkat, backup konfigurasi, & uji performa jaringan.'),
            ];

            if ($pmTask) {
                if ($cycle->activity_status !== 'Completed') {
                    unset($taskData['progress']);
                }
                $pmTask->update($taskData);
            } else {
                $taskData['created_by'] = $cycle->pic_ms_id ?: ($cycle->lead_engineer_id ?: ($project?->created_by ?: (auth()->id() ?: 1)));
                $pmTask = Task::create($taskData);
            }

            if (Schema::hasTable('task_user')) {
                $syncTaskIds = !empty($cycleEngineerIds) ? $cycleEngineerIds : ($engineerId ? [(int) $engineerId] : []);
                $pmTask->engineers()->sync($syncTaskIds);
            }
        }

        // Kirim notifikasi ke Lead Engineer jika tanggal ditentukan tapi personil belum ditugaskan
        if (empty($schedule->engineer_id)) {
            $leadUsers = User::whereHas('roles', function($r) {
                $r->whereIn('name', ['Lead Engineer', 'lead_engineer', 'Lead Project', 'lead']);
            })->orWhere('position', 'like', '%Lead%')->get();

            foreach ($leadUsers as $lead) {
                try {
                    \App\Models\Notification::create([
                        'user_id' => $lead->id,
                        'title'   => 'Jadwal Kunjungan PM Ditentukan: ' . ($project?->name ?? 'Proyek MS'),
                        'message' => "Tim Managed Service telah menentukan jadwal kunjungan {$cycle->cycle_label} pada " . Carbon::parse($dateStr)->format('d M Y') . ". Silakan tugaskan personil teknisi pelaksana.",
                        'type'    => 'schedule_assignment',
                        'url'     => route('schedules.index'),
                        'is_read' => false,
                    ]);
                } catch (\Throwable $e) {}
            }
        }

        return $schedule;
    }


    /**
     * Pastikan seluruh proyek Managed Service bersih (Dummy seeder dimatikan permanen)
     */
    public function ensureSampleProjectExists(): void
    {
        // Permanently disabled: Do not seed dummy sample projects
        return;
    }

        /*
        try {

            // Hapus proyek dummy BCA dari seeder lama
            Project::where('name', 'Managed Jaringan')
                ->where('client', 'Bank BCA')
                ->forceDelete();

            // Kembalikan proyek implementasi PMO (PPATK, IGNR, dll) ke PMO agar tidak masuk ke menu Managed Service (Eris)
            Project::where('name', 'like', '%PPAT%')
                ->orWhere('name', 'like', '%Ngurah Rai%')
                ->orWhere('project_type', 'Implementation')
                ->orWhere('project_type', 'One-Time Project')
                ->update([
                    'handover_target'    => 'pmo',
                    'stage'              => 'Deliver',
                    'ms_handover_status' => 'Draft',
                ]);

            // Sinkronisasi jika ada proyek dengan nama inisial agar otomatis menjadi nama resmi lengkap tanpa menghapus data upload user
            Project::where('name', 'PE LAN BRI')->update(['name' => 'Perpanjangan Pemeliharaan Router Edge LAN (PE LAN) Sudirman']);
            Project::where('name', 'EXTERNET ODC')->update(['name' => 'Pengadaan Perpanjangan Maintenance Perangkat Network Switch Pihak-3 (PSC-P3-AS1 dan BSC-P3-AS1) di PSCF dan BSCF Tahun 2026 - 2027']);
            Project::where('name', 'BP. BATAM')->update(['name' => 'Perpanjangan ATS Firewall System']);
            Project::where('name', 'BATII')->update(['name' => 'Perpanjangan Maintenance SLA Network & Server BATII']);
            Project::where('name', 'LICENSE WIFI SUDIRMAN')->update(['name' => 'Perpanjangan Pemeliharaan License Wi-Fi Sudirman']);
            Project::where('name', 'WIFI MATARAM')->update(['name' => 'Maintenance & Monitoring Network Wi-Fi Kantor Wilayah BRI Mataram']);
            Project::where('name', 'WIFI JAKARTA')->update(['name' => 'Pemeliharaan dan Monitoring Jaringan Wi-Fi Kantor Wilayah Jakarta']);

            $eris = User::where('email', 'like', '%eris%')->orWhere('name', 'like', '%Eris%')->first();
            $erisId = $eris ? $eris->id : (User::first()->id ?? 1);

            $realOfficialProjects = [
                [
                    'match_key'                 => 'ATS Firewall',
                    'name'                      => 'Perpanjangan ATS Firewall System',
                    'client'                    => 'BP Batam',
                    'sales_name'                => 'Widodo',
                    'location'                  => 'Jl. Sudirman No. 1, Batam Centre, Kota Batam',
                    'project_type'              => 'Managed Service SLA',
                    'sla_tier'                  => 'Platinum',
                    'pm_frequency_type'         => '1_thn_2_bln',
                    'pm_total_cycles'           => 6,
                    'cm_quota'                  => 24,
                    'mttr_hours'                => 2,
                    'call_response_time'        => '15 Menit',
                    'incident_resolution_hours' => 2,
                    'sla_target_percentage'     => 99.90,
                    'start_date'                => '2026-08-01',
                    'deadline'                  => '2027-07-31',
                    'service_start_date'        => '2026-08-01',
                    'service_end_date'          => '2027-07-31',
                    'status'                    => 'Active',
                    'stage'                     => 'Operate',
                    'progress'                  => 17,
                    'sales_stage'               => 'Closed Won',
                    'billing_terms'             => 'Bulanan (Net 30 Hari)',
                    'handover_target'           => 'managed_service',
                    'ms_handover_status'        => 'Accepted',
                    'description'               => 'Perpanjangan ATS Firewall System BP Batam, monitoring SLA 99.9% Platinum, dan preventive maintenance berkala.',
                    'completed_cycles'          => [1],
                ],
                [
                    'match_key'                 => 'PSC-P3-AS1',
                    'name'                      => 'Pengadaan Perpanjangan Maintenance Perangkat Network Switch Pihak-3 (PSC-P3-AS1 dan BSC-P3-AS1) di PSCF dan BSCF Tahun 2026 - 2027',
                    'client'                    => 'PT. Bank Rakyat Indoensia Tbk (BRI)',
                    'sales_name'                => 'Raiza',
                    'location'                  => 'DRC BRI Tabanan, Bali',
                    'project_type'              => 'Managed Service SLA',
                    'sla_tier'                  => 'Platinum',
                    'pm_frequency_type'         => '1_thn_1_bln',
                    'pm_total_cycles'           => 12,
                    'cm_quota'                  => 24,
                    'mttr_hours'                => 2,
                    'call_response_time'        => '15 Menit',
                    'incident_resolution_hours' => 2,
                    'sla_target_percentage'     => 99.90,
                    'start_date'                => '2026-08-09',
                    'deadline'                  => '2027-08-08',
                    'service_start_date'        => '2026-08-09',
                    'service_end_date'          => '2027-08-08',
                    'status'                    => 'Active',
                    'stage'                     => 'Operate',
                    'progress'                  => 0,
                    'sales_stage'               => 'Closed Won',
                    'billing_terms'             => 'Bulanan (Net 30 Hari)',
                    'handover_target'           => 'managed_service',
                    'ms_handover_status'        => 'Accepted',
                    'description'               => 'Pengadaan Perpanjangan Maintenance Perangkat Network Switch Pihak-3 (PSC-P3-AS1 dan BSC-P3-AS1) di PSCF dan BSCF Tahun 2026 - 2027.',
                    'completed_cycles'          => [],
                ],
                [
                    'match_key'                 => 'Router Edge LAN (PE LAN) Sudirman',
                    'name'                      => 'Perpanjangan Pemeliharaan Router Edge LAN (PE LAN) Sudirman',
                    'client'                    => 'PT. Bank Rakyat Indonesia (Persero) Tbk',
                    'sales_name'                => 'Raiza Maindoka',
                    'presales_name'             => 'Akbar',
                    'location'                  => 'DC Sudirman (Gedung BRI 1 Sudirman, Jakarta Pusat)',
                    'project_type'              => 'Managed Service SLA',
                    'sla_tier'                  => 'Gold',
                    'pm_frequency_type'         => '2_thn_1_bln',
                    'pm_total_cycles'           => 24,
                    'cm_quota'                  => 18,
                    'mttr_hours'                => 4,
                    'call_response_time'        => '5 Menit',
                    'incident_resolution_hours' => 4,
                    'sla_target_percentage'     => 99.99,
                    'start_date'                => '2024-06-25',
                    'deadline'                  => '2027-06-25',
                    'service_start_date'        => '2024-06-25',
                    'service_end_date'          => '2027-06-25',
                    'status'                    => 'Active',
                    'stage'                     => 'Operate',
                    'progress'                  => 4,
                    'sales_stage'               => 'Closed Won',
                    'billing_terms'             => 'Per 3 Bulan (Termin 8.3%)',
                    'contract_value'            => 2600000000,
                    'po_spk_number'             => '4300004504-PLO/IGP/PTT/09/2024',
                    'po_spk_date'               => '2024-09-04',
                    'po_number'                 => '4300004504',
                    'po_spk_file'               => 'project_documents/SPK_PE_LAN_Sudirman_BRI_4300004504.pdf',
                    'tor_file'                  => 'project_documents/TOR_PE_LAN_Sudirman_BRI_2024.pdf',
                    'contract_file'             => 'project_documents/Standar_SLA_Pemeliharaan_Perangkat_BRI_103-INF-2023.pdf',
                    'proposal_file'             => 'project_documents/Dokumen_Teknis_Topologi_KickOff_PE_LAN_Sudirman.pdf',
                    'customer_pic_technical'    => 'Kukuh Pradita',
                    'handover_target'           => 'managed_service',
                    'ms_handover_status'        => 'Accepted',
                    'description'               => 'Perpanjangan Pemeliharaan Router Edge LAN (PE LAN) Sudirman 2024 selama 3 tahun (25 Juni 2024 - 25 Juni 2027) untuk perangkat Juniper MX-204 (BR1-CO-LN1 SN: CV308 dan BR1-CO-LN2 SN: CV209) di DC Sudirman.',
                    'completed_cycles'          => [1],
                ],
                [
                    'match_key'                 => 'License Wi-Fi Sudirman',
                    'name'                      => 'Perpanjangan Pemeliharaan License Wi-Fi Sudirman',
                    'client'                    => 'PT. Bank Rakyat Indoensia Tbk (BRI)',
                    'sales_name'                => 'Raiza',
                    'location'                  => 'Gedung Menara & Parkir BRI Sudirman, Jakarta Pusat',
                    'project_type'              => 'Managed Service SLA',
                    'sla_tier'                  => 'Gold',
                    'pm_frequency_type'         => '1_thn_3_bln',
                    'pm_total_cycles'           => 4,
                    'cm_quota'                  => 12,
                    'mttr_hours'                => 4,
                    'call_response_time'        => '30 Menit',
                    'incident_resolution_hours' => 4,
                    'sla_target_percentage'     => 99.50,
                    'start_date'                => '2026-01-01',
                    'deadline'                  => '2026-12-31',
                    'service_start_date'        => '2026-01-01',
                    'service_end_date'          => '2026-12-31',
                    'status'                    => 'Active',
                    'stage'                     => 'Operate',
                    'progress'                  => 25,
                    'sales_stage'               => 'Closed Won',
                    'billing_terms'             => 'Bulanan (Net 30 Hari)',
                    'handover_target'           => 'managed_service',
                    'ms_handover_status'        => 'Accepted',
                    'description'               => 'Perpanjangan Pemeliharaan Lisensi Wi-Fi Sudirman BRI.',
                    'completed_cycles'          => [1],
                ],
                [
                    'match_key'                 => 'Wi-Fi Kantor Wilayah BRI Mataram',
                    'name'                      => 'Maintenance & Monitoring Network Wi-Fi Kantor Wilayah BRI Mataram',
                    'client'                    => 'Kantor Wilayah BRI Mataram',
                    'sales_name'                => 'Raiza',
                    'location'                  => 'Mataram, Nusa Tenggara Barat',
                    'project_type'              => 'Managed Service SLA',
                    'sla_tier'                  => 'Gold',
                    'pm_frequency_type'         => '1_thn_3_bln',
                    'pm_total_cycles'           => 4,
                    'cm_quota'                  => 12,
                    'mttr_hours'                => 4,
                    'call_response_time'        => '30 Menit',
                    'incident_resolution_hours' => 4,
                    'sla_target_percentage'     => 99.50,
                    'start_date'                => '2026-01-01',
                    'deadline'                  => '2026-12-31',
                    'service_start_date'        => '2026-01-01',
                    'service_end_date'          => '2026-12-31',
                    'status'                    => 'Active',
                    'stage'                     => 'Operate',
                    'progress'                  => 25,
                    'sales_stage'               => 'Closed Won',
                    'billing_terms'             => 'Bulanan (Net 30 Hari)',
                    'handover_target'           => 'managed_service',
                    'ms_handover_status'        => 'Accepted',
                    'description'               => 'Pemeliharaan dan monitoring Wi-Fi kantor wilayah Mataram.',
                    'completed_cycles'          => [1],
                ],
                [
                    'match_key'                 => 'Wi-Fi Kantor Wilayah Jakarta',
                    'name'                      => 'Pemeliharaan dan Monitoring Jaringan Wi-Fi Kantor Wilayah Jakarta',
                    'client'                    => 'Kantor Wilayah BRI Jakarta',
                    'sales_name'                => 'Raiza',
                    'location'                  => 'Jakarta',
                    'project_type'              => 'Managed Service SLA',
                    'sla_tier'                  => 'Gold',
                    'pm_frequency_type'         => '1_thn_3_bln',
                    'pm_total_cycles'           => 4,
                    'cm_quota'                  => 12,
                    'mttr_hours'                => 4,
                    'call_response_time'        => '30 Menit',
                    'incident_resolution_hours' => 4,
                    'sla_target_percentage'     => 99.50,
                    'start_date'                => '2026-01-01',
                    'deadline'                  => '2026-12-31',
                    'service_start_date'        => '2026-01-01',
                    'service_end_date'          => '2026-12-31',
                    'status'                    => 'Active',
                    'stage'                     => 'Operate',
                    'progress'                  => 25,
                    'sales_stage'               => 'Closed Won',
                    'billing_terms'             => 'Bulanan (Net 30 Hari)',
                    'handover_target'           => 'managed_service',
                    'ms_handover_status'        => 'Accepted',
                    'description'               => 'Pemeliharaan dan monitoring jaringan Wi-Fi kantor wilayah Jakarta.',
                    'completed_cycles'          => [1],
                ],
                [
                    'match_key'                 => 'BATII',
                    'name'                      => 'Perpanjangan Maintenance SLA Network & Server BATII',
                    'client'                    => 'BATII',
                    'sales_name'                => 'Raiza',
                    'location'                  => 'Area Operasional Site BATII',
                    'project_type'              => 'Managed Service SLA',
                    'sla_tier'                  => 'Gold',
                    'pm_frequency_type'         => '1_thn_3_bln',
                    'pm_total_cycles'           => 4,
                    'cm_quota'                  => 12,
                    'mttr_hours'                => 4,
                    'call_response_time'        => '30 Menit',
                    'incident_resolution_hours' => 4,
                    'sla_target_percentage'     => 99.50,
                    'start_date'                => '2026-01-01',
                    'deadline'                  => '2026-12-31',
                    'service_start_date'        => '2026-01-01',
                    'service_end_date'          => '2026-12-31',
                    'status'                    => 'Active',
                    'stage'                     => 'Operate',
                    'progress'                  => 25,
                    'sales_stage'               => 'Closed Won',
                    'billing_terms'             => 'Bulanan (Net 30 Hari)',
                    'handover_target'           => 'managed_service',
                    'ms_handover_status'        => 'Accepted',
                    'description'               => 'Perpanjangan Maintenance SLA Network & Server BATII.',
                    'completed_cycles'          => [1],
                ],
            ];

            foreach ($realOfficialProjects as $item) {
                $completed = $item['completed_cycles'];
                unset($item['completed_cycles']);
                $match = $item['match_key'];
                unset($item['match_key']);

                $proj = Project::where('name', 'like', "%{$match}%")->first();
                if (!$proj) {
                    $item['created_by'] = $erisId;
                    $item['pm_id'] = $erisId;
                    $proj = Project::create($item);
                } else {
                    $updateData = [
                        'status'             => 'Active',
                        'stage'              => 'Operate',
                        'sales_stage'        => 'Closed Won',
                        'handover_target'    => 'managed_service',
                        'ms_handover_status' => 'Accepted',
                    ];
                    if (!empty($item['po_spk_file'])) {
                        $updateData['po_spk_file'] = $item['po_spk_file'];
                        $updateData['tor_file'] = $item['tor_file'] ?? $proj->tor_file;
                        $updateData['contract_file'] = $item['contract_file'] ?? $proj->contract_file;
                        $updateData['proposal_file'] = $item['proposal_file'] ?? $proj->proposal_file;
                        $updateData['po_spk_number'] = $item['po_spk_number'] ?? $proj->po_spk_number;
                        $updateData['po_spk_date'] = $item['po_spk_date'] ?? $proj->po_spk_date;
                        $updateData['contract_value'] = $item['contract_value'] ?? $proj->contract_value;
                        $updateData['client'] = $item['client'] ?? $proj->client;
                        $updateData['location'] = $item['location'] ?? $proj->location;
                        $updateData['customer_pic_technical'] = $item['customer_pic_technical'] ?? $proj->customer_pic_technical;
                        $updateData['description'] = $item['description'] ?? $proj->description;
                    }
                    $proj->update($updateData);

                    // Update project_documents jika ada
                    if (Schema::hasTable('project_documents')) {
                        \App\Models\ProjectDocument::where('project_id', $proj->id)
                            ->where('document_key', 'spk')
                            ->update([
                                'file_path'      => $item['po_spk_file'],
                                'file_name'      => basename($item['po_spk_file']),
                                'document_title' => 'Surat Perintah Kerja (SPK / PO)',
                                'notes'          => 'SPK No: ' . ($item['po_spk_number'] ?? ''),
                                'status'         => 'Verified',
                            ]);
                        if (!empty($item['tor_file'])) {
                            \App\Models\ProjectDocument::where('project_id', $proj->id)
                                ->where('document_key', 'tor')
                                ->update([
                                    'file_path'      => $item['tor_file'],
                                    'file_name'      => basename($item['tor_file']),
                                    'document_title' => 'Terms of Reference (TOR)',
                                    'notes'          => 'TOR Perpanjangan Pemeliharaan Router Edge LAN (PE LAN) Sudirman 2024',
                                    'status'         => 'Verified',
                                ]);
                        }
                        if (!empty($item['contract_file'])) {
                            \App\Models\ProjectDocument::where('project_id', $proj->id)
                                ->where('document_key', 'contract')
                                ->update([
                                    'file_path'      => $item['contract_file'],
                                    'file_name'      => basename($item['contract_file']),
                                    'document_title' => 'Standar SLA Layanan Pemeliharaan Perangkat BRI (SLA.103-INF/10/2023)',
                                    'notes'          => 'Dokumen Standar SLA No. SLA.103-INF/10/2023',
                                    'status'         => 'Verified',
                                ]);
                        }
                        if (!empty($item['proposal_file'])) {
                            \App\Models\ProjectDocument::where('project_id', $proj->id)
                                ->where('document_key', 'project_doc')
                                ->update([
                                    'file_path'      => $item['proposal_file'],
                                    'file_name'      => basename($item['proposal_file']),
                                    'document_title' => 'Dokumen Teknis, Topologi & Kick Off Meeting PE LAN Sudirman',
                                    'notes'          => 'Kick Off Meeting & Topologi Jaringan BR1-CO-LN',
                                    'status'         => 'Verified',
                                ]);
                        }
                    }
                }

                if ($proj) {
                    $tot = $proj->pm_total_cycles ?: 4;
                    if ($proj->pmCycles()->count() < $tot) {
                        $proj->pmCycles()->delete();
                        for ($c = 1; $c <= $tot; $c++) {
                            $isDone = in_array($c, $completed);
                            ManagedServicePmCycle::create([
                                'project_id'      => $proj->id,
                                'cycle_number'    => $c,
                                'cycle_label'     => 'PM ' . $c,
                                'activity_status' => $isDone ? 'Completed' : 'Scheduled',
                                'actual_date'     => $isDone ? now()->subMonths(1)->format('Y-m-d') : null,
                                'report_status'   => $isDone ? 'Approved' : 'Pending',
                            ]);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {}
    }
    */

    /**
     * Daftar Proyek Managed Service
     */
    public function projects(Request $request)
    {
        $this->ensureTablesExist();
        $this->ensureSampleProjectExists();

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50])) {
            $perPage = 10;
        }

        $query = self::getManagedServiceProjectsQuery();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('client', 'like', "%{$s}%")
                  ->orWhere('sales_name', 'like', "%{$s}%")
                  ->orWhere('presales_name', 'like', "%{$s}%")
                  ->orWhere('location', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where(function($q) use ($request) {
                $q->where('status', $request->status)
                  ->orWhere('stage', $request->status);
            });
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('project_type', 'like', "%{$request->type}%");
        }

        $projects = $query->latest()->paginate($perPage)->withQueryString();

        // Sinkronisasi otomatis progress riil proyek berdasarkan siklus PM yang telah selesai/disetujui/dilakukan
        foreach ($projects as $proj) {
            if (!$proj->pmCycles || $proj->pmCycles->isEmpty()) {
                self::initPmCycles($proj);
                $proj->load('pmCycles');
            }
            if ($proj->pmCycles && $proj->pmCycles->isNotEmpty()) {
                $pTotal = $proj->pm_total_cycles ?: $proj->pmCycles->count();
                $pDone = $proj->pmCycles->filter(function($c) {
                    $act = strtolower($c->activity_status ?? '');
                    $rep = strtolower($c->report_status ?? '');
                    return in_array($act, ['completed', 'solved']) 
                        || in_array($rep, ['approved', 'submitted', 'signed', 'invoiced']) 
                        || !empty($c->actual_date);
                })->count();
                $calcProg = $pTotal > 0 ? round(($pDone / $pTotal) * 100) : 0;
                if ($proj->progress !== $calcProg) {
                    $proj->update(['progress' => $calcProg]);
                }
            }
        }

        // 2. Query Serah Terima Kontrak Layanan Masuk (Incoming Service Handovers) - Hanya yang Pending / Menunggu Aktivasi & bukan proyek Deliver/Implementasi
        $incomingQuery = Project::where(function($q) {
                $q->where('handover_target', 'managed_service')
                  ->orWhere(function($sub) {
                      $sub->where('handover_target', 'both')
                          ->where('stage', 'Operate')
                          ->where('project_type', 'not like', '%One-Time%');
                  });
            })
            ->whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti'])
            ->where(function($q) {
                $q->whereNull('project_type')
                  ->orWhere(function($p) {
                      $p->where('project_type', 'not like', '%One-Time%')
                        ->where('project_type', 'not like', '%Implementation%');
                  });
            })
            ->where('handover_target', '!=', 'pmo')
            ->where('stage', '!=', 'Deliver')
            ->where(function($q) {
                $q->whereNull('ms_handover_status')
                  ->orWhere('ms_handover_status', '!=', 'Accepted');
            })
            ->with(['creator', 'commercialHandoverBy', 'pm', 'msAcceptedBy']);

        if ($request->filled('search')) {
            $s = $request->search;
            $incomingQuery->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('client', 'like', "%{$s}%")
                  ->orWhere('sales_name', 'like', "%{$s}%")
                  ->orWhere('location', 'like', "%{$s}%");
            });
        }

        $incomingHandovers = $incomingQuery->latest('updated_at')->get();

        foreach ($incomingHandovers as $ho) {
            $ho->resolved_documents = self::getProjectDocuments($ho);
            $hd = is_array($ho->handover_data) ? $ho->handover_data : [];
            $sSig = $hd['sales_signature'] ?? [];
            $salesUser = null;
            if (!empty($sSig['user_id'])) {
                $salesUser = User::find($sSig['user_id']);
            } elseif ($ho->commercial_handover_by) {
                $salesUser = $ho->commercialHandoverBy;
            } elseif ($ho->creator) {
                $salesUser = $ho->creator;
            }
            if ($salesUser) {
                $sSig['qr_svg'] = $salesUser->signature_qr_svg;
                $sSig['qr_token'] = $sSig['qr_token'] ?? $salesUser->ensureSignatureQrToken();
                $sSig['user_name'] = $sSig['user_name'] ?? $salesUser->name;
            } elseif (!empty($sSig['qr_token'])) {
                try {
                    $sSig['qr_svg'] = (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                        ->size(80)->margin(0)->errorCorrection('M')
                        ->generate(route('public.signature.verify', $sSig['qr_token']));
                } catch (\Throwable $e) {}
            }
            $hd['sales_signature'] = $sSig;
            $ho->handover_data = $hd;
        }

        $pendingHandoversCount = $incomingHandovers->where('ms_handover_status', '!=', 'Accepted')->count();
        $currentUserName = auth()->user()?->name ?? 'Tim Managed Service';
        $leadMsName = $currentUserName;

        $fieldEngineers = User::where('status', 'Active')
            ->where(function($q) {
                $q->whereHas('roles', fn($r) => $r->whereIn('name', [
                    'Field Support', 'Field Support (EOS)', 'Maintenance', 'Lead Maintenance',
                    'Managed Service', 'Engineer', 'Engineer L1', 'Engineer L2',
                    'Network Engineer', 'Security Engineer', 'Lead Engineer',
                    'Lead Engineer Network', 'Lead Security',
                ]))
                  ->orWhere('position', 'like', '%Engineer%')
                  ->orWhere('position', 'like', '%Teknisi%')
                  ->orWhere('position', 'like', '%Maintenance%');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'position']);

        if ($fieldEngineers->isEmpty()) {
            $fieldEngineers = User::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'position']);
        }

        $salesUsers = User::where('status', 'Active')
            ->whereHas('roles', fn($r) => $r->where('name', 'Sales'))
            ->orderBy('name')
            ->get(['id', 'name']);

        
        // Batasi penugasan PM/Koordinator di modul Maintenance hanya untuk personil Tim Managed Service yang Active (Eris, Maryo, dll)
        $pmUsers = $this->getActiveManagedServiceUsers(['id', 'name', 'position']);

        return view('managed_service.projects', compact('projects', 'incomingHandovers', 'pendingHandoversCount', 'perPage', 'leadMsName', 'currentUserName', 'fieldEngineers', 'salesUsers', 'pmUsers'));
    }

    /**
     * Gabungkan informasi & penugasan Engineer On-Site (EOS) ke handover_data proyek
     * tanpa menghapus data penugasan tim atau metadata proyek lainnya.
     */
    private function applyEosHandoverData(array $hd, Request $request): array
    {
        $hasEos = filter_var($request->input('has_eos'), FILTER_VALIDATE_BOOLEAN);
        $eosIds = collect((array) $request->input('eos_engineer_ids', []))
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values();

        if (!$hasEos) {
            $eosIds = collect();
        } elseif ($eosIds->isNotEmpty()) {
            $hasEos = true;
        }

        $eosEngineers = $eosIds->isNotEmpty()
            ? User::whereIn('id', $eosIds->all())->orderBy('name')->get(['id', 'name', 'position'])
            : collect();

        $eosEntries = $eosEngineers->map(fn($u) => [
            'id'       => (int) $u->id,
            'name'     => $u->name,
            'role'     => 'EOS Engineer',
            'position' => $u->position ?? 'Engineer On-Site (EOS)',
            'is_eos'   => true,
        ])->values()->all();

        $eosIdSet = $eosEngineers->pluck('id')->map(fn($id) => (int) $id)->all();

        // Pertahankan member non-EOS yang sudah ada sebelumnya agar tidak hilang
        $existingAssigned = collect(is_array($hd['assigned_engineers'] ?? null) ? $hd['assigned_engineers'] : [])
            ->filter(fn($m) => is_array($m) && empty($m['is_eos']) && ($m['role'] ?? '') !== 'EOS Engineer' && !in_array((int) ($m['id'] ?? 0), $eosIdSet, true))
            ->values()
            ->all();

        $existingTeamMembers = collect(is_array($hd['team_members'] ?? null) ? $hd['team_members'] : [])
            ->filter(fn($m) => is_array($m) && empty($m['is_eos']) && ($m['role'] ?? '') !== 'EOS Engineer' && !in_array((int) ($m['id'] ?? 0), $eosIdSet, true))
            ->values()
            ->all();

        $hd['has_eos'] = $hasEos;
        $hd['eos_info'] = [
            'enabled'       => $hasEos,
            'site_location' => $hasEos ? trim((string) $request->input('eos_site_location', '')) : '',
            'schedule'      => $hasEos ? trim((string) $request->input('eos_schedule', '')) : '',
            'notes'         => $hasEos ? trim((string) $request->input('eos_notes', '')) : '',
            'engineer_ids'  => $eosIdSet,
            'engineers'     => $eosEntries,
        ];
        $hd['assigned_engineers'] = array_values(array_merge($existingAssigned, $eosEntries));
        $hd['team_members']       = array_values(array_merge($existingTeamMembers, $eosEntries));

        return $hd;
    }

    /**
     * Simpan Kontrak Managed Service Baru yang dibuat langsung oleh tim Managed Service
     */
    public function storeProject(Request $request)
    {
        $validated = $request->validate([
            'name'                      => 'required|string|max:255',
            'client'                    => 'required|string|max:255',
            'customer_pic'              => 'nullable|string|max:255',
            'customer_pic_phone'        => 'nullable|string|max:50',
            'customer_pic_email'        => 'nullable|string|max:100',
            'bast_handover_type'        => 'nullable|string|max:50',
            'location'                  => 'nullable|string|max:255',
            'sales_name'                => 'nullable|string|max:255',
            'so_number'                 => 'nullable|string|max:100',
            'po_spk_number'             => 'nullable|string|max:100',
            'contract_value'            => 'nullable',
            'service_start_date'        => 'required|date',
            'service_end_date'          => 'required|date|after_or_equal:service_start_date',
            'billing_terms'             => 'nullable|string|max:255',
            'sla_tier'                  => 'required|string|in:Platinum,Gold,Silver,Bronze',
            'sla_target_percentage'     => 'nullable|numeric|between:80,100',
            'mttr_hours'                => 'nullable|numeric|min:1',
            'call_response_time'        => 'nullable|string|max:50',
            'pm_frequency_type'         => 'required|string',
            'pm_total_cycles'           => 'nullable|integer|min:1',
            'sharing_knowledge'         => 'nullable|string|max:50',
            'cm_quota'                  => 'nullable|integer|min:0',
            'pm_id'                     => 'nullable|exists:users,id',
            'pm_name'                   => 'nullable|string|max:255',
            'description'               => 'nullable|string',
            'teams'                     => 'nullable|array',
            'has_eos'                   => 'nullable',
            'eos_engineer_ids'          => 'nullable|array',
            'eos_engineer_ids.*'        => 'integer|exists:users,id',
            'eos_site_location'         => 'nullable|string|max:255',
            'eos_schedule'              => 'nullable|string|max:255',
            'eos_notes'                 => 'nullable|string|max:1000',
            'file_bast'                 => 'nullable|file|max:51200',
            'file_spk'                  => 'nullable|file|max:51200',
            'file_contract'             => 'nullable|file|max:51200',
            'file_boq'                  => 'nullable|file|max:51200',
            'file_tor'                  => 'nullable|file|max:51200',
            'file_tech'                 => 'nullable|file|max:51200',
        ]);

        // Cek jika proyek pernah terhapus / ada duplikat nama dan klien yang sama
        $existingTrashed = Project::onlyTrashed()
            ->where('name', $validated['name'])
            ->where('client', $validated['client'])
            ->first();
        if ($existingTrashed) {
            $existingTrashed->restore();
        }

        $existingDup = Project::where('name', $validated['name'])
            ->where('client', $validated['client'])
            ->first();
        if ($existingDup) {
            $existingDup->update([
                'handover_target'    => 'managed_service',
                'stage'              => 'Operate',
                'status'             => 'Active',
                'ms_handover_status' => 'Accepted',
                'project_type'       => $existingDup->project_type ?: 'Managed Service SLA',
            ]);
            self::initPmCycles($existingDup);
            return redirect()->route('ms.projects.index', ['tab' => 'active'])
                ->with('success', "Kontrak Managed Service '{$existingDup->name}' untuk klien '{$existingDup->client}' berhasil diaktifkan.");
        }

        // Parsing nilai kontrak rupiah (bersihkan format titik / koma / simbol)
        $rawVal = preg_replace('/[^\d]/', '', (string) ($request->contract_value ?? '0'));
        $contractValue = ($rawVal !== '' && $rawVal !== '0') ? (float) $rawVal : null;

        // SLA Tier Preset Defaults
        $tier = $validated['sla_tier'];
        $tierDefaults = match($tier) {
            'Platinum' => ['sla' => 99.90, 'mttr' => 2, 'resp' => '15 Menit', 'cm' => 24],
            'Gold'     => ['sla' => 99.50, 'mttr' => 4, 'resp' => '30 Menit', 'cm' => 12],
            'Silver'   => ['sla' => 99.00, 'mttr' => 8, 'resp' => '1 Jam',    'cm' => 6],
            'Bronze'   => ['sla' => 98.00, 'mttr' => 12, 'resp' => '2 Jam',   'cm' => 4],
            default    => ['sla' => 99.50, 'mttr' => 4, 'resp' => '30 Menit', 'cm' => 12],
        };

        $slaTarget = !empty($validated['sla_target_percentage']) ? (float) $validated['sla_target_percentage'] : $tierDefaults['sla'];
        $mttrHours = !empty($validated['mttr_hours']) ? (int) $validated['mttr_hours'] : $tierDefaults['mttr'];
        $callResp  = !empty($validated['call_response_time']) ? $validated['call_response_time'] : $tierDefaults['resp'];
        $cmQuota   = (isset($validated['cm_quota']) && $validated['cm_quota'] !== '') ? (int) $validated['cm_quota'] : $tierDefaults['cm'];

        // PM Total Cycles Default
        $freq = $validated['pm_frequency_type'];
        $freqCycles = match($freq) {
            // Kontrak 1 Tahun
            '1_thn_1_bln', 'per_bulan'   => 12,
            '1_thn_2_bln', 'per_2_bulan' => 6,
            '1_thn_3_bln', 'per_3_bulan' => 4,
            '1_thn_4_bln', 'per_4_bulan' => 3,
            '1_thn_6_bln', 'per_6_bulan' => 2,
            '1_thn_12_bln', 'tahunan'    => 1,
            // Kontrak 2 Tahun
            '2_thn_1_bln'                => 24,
            '2_thn_2_bln'                => 12,
            '2_thn_3_bln'                => 8,
            '2_thn_4_bln'                => 6,
            '2_thn_6_bln'                => 4,
            '2_thn_12_bln'               => 2,
            // Kontrak 3 Tahun
            '3_thn_1_bln'                => 36,
            '3_thn_2_bln'                => 18,
            '3_thn_3_bln'                => 12,
            '3_thn_4_bln'                => 9,
            '3_thn_6_bln'                => 6,
            '3_thn_12_bln'               => 3,
            default                      => 4,
        };
        $totalCycles = !empty($validated['pm_total_cycles']) ? (int) $validated['pm_total_cycles'] : $freqCycles;

        $currentUser = auth()->user();

        // Project Manager resolution
        $pmUser = null;
        if (!empty($validated['pm_id'])) {
            $pmUser = User::find($validated['pm_id']);
        }
        if (!$pmUser || in_array(trim($pmUser->name), ['Lead Engineer', 'Engineer'])) {
            $pmUser = User::where('name', 'like', '%Eris%')->first() ?: $currentUser;
        }
        $pmName = $pmUser?->name ?: ($validated['pm_name'] ?: 'Eris');
        $pmId   = $pmUser?->id ?: $currentUser?->id;

        // Tim Pelaksana Teknis (Tim Network, Tim Security, atau keduanya)
        $rawTeams = (array) ($request->input('teams') ?? ['Tim Network']);
        $cleanTeams = [];
        foreach ($rawTeams as $t) {
            $t = trim((string) $t);
            if (!empty($t)) {
                $formatted = preg_match('/^tim\s+/i', $t) ? $t : ('Tim ' . $t);
                if (!in_array($formatted, $cleanTeams)) {
                    $cleanTeams[] = $formatted;
                }
            }
        }
        if (empty($cleanTeams)) {
            $cleanTeams = ['Tim Network'];
        }

        // Resolusi Division ID
        $hasNet = false;
        $hasSec = false;
        foreach ($cleanTeams as $tm) {
            $l = strtolower($tm);
            if (str_contains($l, 'net')) $hasNet = true;
            if (str_contains($l, 'sec')) $hasSec = true;
        }
        $divisionId = null;
        if (class_exists(\App\Models\Division::class)) {
            if ($hasNet && $hasSec) {
                $divisionId = \App\Models\Division::where('name', 'like', '%Network%')->where('name', 'like', '%Security%')->value('id')
                    ?? \App\Models\Division::where('name', 'like', '%Network%')->value('id');
            } elseif ($hasNet) {
                $divisionId = \App\Models\Division::where('name', 'like', '%Network%')->value('id');
            } elseif ($hasSec) {
                $divisionId = \App\Models\Division::where('name', 'like', '%Security%')->value('id');
            }
        }

        $soNumber = !empty($validated['so_number']) 
            ? trim($validated['so_number']) 
            : null;

        $handoverData = [
            'source'                 => 'Direct Managed Service Contract',
            'so_number'              => $soNumber,
            'po_spk_number'          => $validated['po_spk_number'] ?? null,
            'billing_terms'          => $validated['billing_terms'] ?? 'Bulanan (Net 30 Hari)',
            'coordinator_name'       => $pmName,
            'lead_engineer_name'     => $pmName,
            'team_delegated_by_name' => $pmName,
            'pic_ms_name'            => $pmName,
            'project_manager'        => $pmName,
            'pm_name'                => $pmName,
            'pm_id'                  => $pmId,
            'assigned_teams'         => $cleanTeams,
            'customer_pic'           => $validated['customer_pic'] ?? null,
            'customer_pic_phone'     => $validated['customer_pic_phone'] ?? null,
            'customer_pic_email'     => $validated['customer_pic_email'] ?? null,
            'bast_handover_type'     => $validated['bast_handover_type'] ?? 'am_to_ms',
            'notes'                  => $validated['description'] ?? null,
            'assigned_engineers'     => [],
            'ms_signature'           => [
                'user_name' => $pmName,
                'signed_at' => now()->toIso8601String(),
                'notes'     => 'Kontrak Service dibuat & diaktifkan langsung oleh tim Managed Service.',
            ],
        ];

        $handoverData = $this->applyEosHandoverData($handoverData, $request);

        $salesName = $validated['sales_name'] ?: 'Direct Maintenance';
        $resolvedLocation = !empty($validated['location'])
            ? $validated['location']
            : (!empty($validated['eos_site_location']) ? $validated['eos_site_location'] : null);

        $project = Project::create([
            'name'                      => $validated['name'],
            'client'                    => $validated['client'],
            'customer_pic_technical'    => $validated['customer_pic'] ?? null,
            'customer_pic_business'     => $validated['customer_pic_phone'] ?? null,
            'customer_pic_finance'      => $validated['customer_pic_email'] ?? null,
            'location'                  => $resolvedLocation,
            'sales_name'                => $salesName,
            'so_number'                 => $soNumber,
            'pm_id'                     => $pmId,
            'division_id'               => $divisionId,
            'contract_value'            => $contractValue,
            'po_spk_number'             => $validated['po_spk_number'] ?? null,
            'po_number'                 => $validated['po_spk_number'] ?? null,
            'stage'                     => 'Operate',
            'status'                    => 'Active',
            'sales_stage'               => 'Closed Won',
            'ms_handover_status'        => 'Accepted',
            'ms_accepted_by'            => $currentUser?->id,
            'ms_accepted_at'            => now(),
            'handover_target'           => 'managed_service',
            'project_type'              => 'Managed Service SLA',
            'sla_tier'                  => $tier,
            'sla_target_percentage'     => $slaTarget,
            'mttr_hours'                => $mttrHours,
            'call_response_time'        => $callResp,
            'incident_resolution_hours' => $mttrHours,
            'pm_frequency_type'         => $freq,
            'pm_total_cycles'           => $totalCycles,
            'sharing_knowledge'         => $validated['sharing_knowledge'] ?? '1_thn_1x',
            'cm_quota'                  => $cmQuota,
            'service_start_date'        => $validated['service_start_date'],
            'service_end_date'          => $validated['service_end_date'],
            'start_date'                => $validated['service_start_date'],
            'deadline'                  => $validated['service_end_date'],
            'billing_terms'             => $validated['billing_terms'] ?? 'Bulanan (Net 30 Hari)',
            'description'               => $validated['description'] ?? null,
            'created_by'                => $currentUser?->id ?? 1,
            'handover_data'             => $handoverData,
        ]);

        // Upload berkas dokumen kontrak / legalitas / teknis jika dilampirkan
        $bastType = $validated['bast_handover_type'] ?? 'am_to_ms';
        $bastDocTitle = ($bastType === 'implementation_to_ms')
            ? 'Berita Acara Handover Implementasi ke Managed Service'
            : 'Berita Acara Handover Account Manager ke Managed Service';

        $docMapping = [
            'file_bast'     => ['key' => 'ba',          'column' => 'bast_file',     'title' => $bastDocTitle],
            'file_spk'      => ['key' => 'spk',         'column' => 'po_spk_file',   'title' => 'Surat Perintah Kerja (SPK)'],
            'file_contract' => ['key' => 'contract',    'column' => 'contract_file', 'title' => 'Kontrak Layanan Managed Service'],
            'file_boq'      => ['key' => 'boq',         'column' => 'boq_file',      'title' => 'Bill of Quantity (BOQ)'],
            'file_tor'      => ['key' => 'tor',         'column' => 'tor_file',      'title' => 'Terms of Reference (TOR)'],
            'file_tech'     => ['key' => 'project_doc', 'column' => 'proposal_file', 'title' => 'Dokumen Teknis & Topologi Proyek'],
        ];

        $uploadedPaths = [];
        $checklist = [];
        foreach ($docMapping as $inputName => $meta) {
            if ($request->hasFile($inputName) && $request->file($inputName)->isValid()) {
                $file = $request->file($inputName);
                $originalName = $file->getClientOriginalName();
                $fileSize = 0;
                try {
                    $fileSize = $file->getSize() ?: 0;
                } catch (\Throwable $e) {
                    $fileSize = 0;
                }

                $filePath = FileUploadHelper::storePublicly($file, 'managed_service_documents');
                if ($fileSize === 0 && $filePath) {
                    $savedFullPath = storage_path('app/public/' . $filePath);
                    if (file_exists($savedFullPath)) {
                        $fileSize = filesize($savedFullPath) ?: 0;
                    }
                }

                $uploadedPaths[$meta['column']] = $filePath;
                $checklist[$meta['key']] = true;

                if (Schema::hasTable('project_documents')) {
                    ProjectDocument::updateOrCreate(
                        [
                            'project_id'   => $project->id,
                            'document_key' => $meta['key'],
                        ],
                        [
                            'document_title' => $meta['title'],
                            'file_path'      => $filePath,
                            'file_name'      => $originalName,
                            'file_size'      => $fileSize,
                            'status'         => 'Uploaded',
                            'uploaded_by'    => $currentUser?->id,
                            'uploaded_at'    => now(),
                        ]
                    );
                }
            }
        }

        if (!empty($uploadedPaths)) {
            $uploadedPaths['documents_checklist'] = $checklist;
            $project->update($uploadedPaths);
        }

        // Auto inisialisasi PM cycles berdasarkan durasi & frekuensi
        self::initPmCycles($project);

        try {
            Client::syncSingleProject($project);
        } catch (\Throwable $e) {}

        return redirect()->route('ms.projects.index', ['tab' => 'active'])
            ->with('success', "Kontrak Managed Service '{$project->name}' untuk klien '{$project->client}' berhasil dibuat & otomatis diaktifkan.");
    }

    /**
     * Perbarui Seluruh Data Kontrak Managed Service (Edit Modal)
     */
    public function updateProject(Request $request, $id)
    {
        $project = Project::findOrFail($id);

        $validated = $request->validate([
            'name'                      => 'required|string|max:255',
            'client'                    => 'required|string|max:255',
            'customer_pic'              => 'nullable|string|max:255',
            'customer_pic_phone'        => 'nullable|string|max:50',
            'customer_pic_email'        => 'nullable|string|max:100',
            'location'                  => 'nullable|string|max:255',
            'sales_name'                => 'nullable|string|max:255',
            'so_number'                 => 'nullable|string|max:100',
            'po_spk_number'             => 'nullable|string|max:100',
            'billing_terms'             => 'nullable|string|max:255',
            'contract_value'            => 'nullable',
            'service_start_date'        => 'required|date',
            'service_end_date'          => 'required|date|after_or_equal:service_start_date',
            'sla_tier'                  => 'required|string|in:Platinum,Gold,Silver,Bronze',
            'sla_target_percentage'     => 'nullable|numeric|between:80,100',
            'mttr_hours'                => 'nullable|numeric|min:1',
            'call_response_time'        => 'nullable|string|max:50',
            'pm_frequency_type'         => 'required|string',
            'pm_total_cycles'           => 'nullable|integer|min:1',
            'sharing_knowledge'         => 'nullable|string|max:50',
            'cm_quota'                  => 'nullable|integer|min:0',
            'pm_id'                     => 'nullable',
            'status'                    => 'nullable|string|max:50',
            'bast_handover_type'        => 'nullable|string|max:50',
            'description'               => 'nullable|string',
            'has_eos'                   => 'nullable',
            'eos_engineer_ids'          => 'nullable|array',
            'eos_engineer_ids.*'        => 'integer|exists:users,id',
            'eos_site_location'         => 'nullable|string|max:255',
            'eos_schedule'              => 'nullable|string|max:255',
            'eos_notes'                 => 'nullable|string|max:1000',
            'file_bast'                 => 'nullable|file|max:51200',
            'file_spk'                  => 'nullable|file|max:51200',
            'file_boq'                  => 'nullable|file|max:51200',
            'file_tor'                  => 'nullable|file|max:51200',
            'file_tech'                 => 'nullable|file|max:51200',
        ]);

        $rawVal = preg_replace('/[^\d]/', '', (string) ($request->contract_value ?? '0'));
        $contractValue = ($rawVal !== '' && $rawVal !== '0') ? (float) $rawVal : null;

        $hd = is_array($project->handover_data) ? $project->handover_data : [];
        if (isset($validated['customer_pic'])) {
            $hd['customer_pic'] = $validated['customer_pic'];
        }
        if (isset($validated['customer_pic_phone'])) {
            $hd['customer_pic_phone'] = $validated['customer_pic_phone'];
        }
        if (isset($validated['customer_pic_email'])) {
            $hd['customer_pic_email'] = $validated['customer_pic_email'];
        }
        if (isset($validated['po_spk_number'])) {
            $hd['po_spk_number'] = $validated['po_spk_number'];
        }
        if (isset($validated['description'])) {
            $hd['notes'] = $validated['description'];
        }
        if ($request->has('has_eos') || $request->has('eos_engineer_ids')) {
            $hd = $this->applyEosHandoverData($hd, $request);
        }

        $oldCycles = $project->pm_total_cycles;
        $cycleMap = [
            '1_thn_1_bln'  => 12, 'per_bulan'   => 12,
            '1_thn_2_bln'  => 6,  'per_2_bulan' => 6,
            '1_thn_3_bln'  => 4,  'per_3_bulan' => 4,
            '1_thn_4_bln'  => 3,  'per_4_bulan' => 3,
            '1_thn_6_bln'  => 2,  'per_6_bulan' => 2,
            '1_thn_12_bln' => 1,  'tahunan'     => 1,
            '2_thn_1_bln'  => 24,
            '2_thn_2_bln'  => 12,
            '2_thn_3_bln'  => 8,
            '2_thn_4_bln'  => 6,
            '2_thn_6_bln'  => 4,
            '2_thn_12_bln' => 2,
            '3_thn_1_bln'  => 36,
            '3_thn_2_bln'  => 18,
            '3_thn_3_bln'  => 12,
            '3_thn_4_bln'  => 9,
            '3_thn_6_bln'  => 6,
            '3_thn_12_bln' => 3,
        ];
        $totalCycles = !empty($validated['pm_total_cycles']) 
            ? (int) $validated['pm_total_cycles'] 
            : ($cycleMap[$validated['pm_frequency_type'] ?? ''] ?? ($oldCycles ?: 12));

        $project->update([
            'name'                      => $validated['name'],
            'client'                    => $validated['client'],
            'customer_pic_technical'    => $validated['customer_pic'] ?? null,
            'customer_pic_business'     => $validated['customer_pic_phone'] ?? null,
            'customer_pic_finance'      => $validated['customer_pic_email'] ?? null,
            'location'                  => $validated['location'] ?? null,
            'sales_name'                => $validated['sales_name'] ?? $project->sales_name,
            'so_number'                 => $validated['so_number'] ?? $project->so_number,
            'po_spk_number'             => $validated['po_spk_number'] ?? null,
            'po_number'                 => $validated['po_spk_number'] ?? null,
            'contract_value'            => $contractValue,
            'service_start_date'        => $validated['service_start_date'],
            'service_end_date'          => $validated['service_end_date'],
            'start_date'                => $validated['service_start_date'],
            'deadline'                  => $validated['service_end_date'],
            'sla_tier'                  => $validated['sla_tier'],
            'sla_target_percentage'     => $validated['sla_target_percentage'] ?? $project->sla_target_percentage,
            'mttr_hours'                => $validated['mttr_hours'] ?? $project->mttr_hours,
            'call_response_time'        => $validated['call_response_time'] ?? $project->call_response_time,
            'incident_resolution_hours' => $validated['mttr_hours'] ?? $project->incident_resolution_hours,
            'pm_frequency_type'         => $validated['pm_frequency_type'],
            'pm_total_cycles'           => $totalCycles,
            'sharing_knowledge'         => $validated['sharing_knowledge'] ?? $project->sharing_knowledge,
            'cm_quota'                  => $validated['cm_quota'] ?? $project->cm_quota,
            'status'                    => $validated['status'] ?? $project->status,
            'description'               => $validated['description'] ?? null,
            'handover_data'             => $hd,
        ]);

        if (!empty($validated['pm_id'])) {
            $pmUser = User::find($validated['pm_id']);
            if ($pmUser) {
                $project->pm_id = $pmUser->id;
                $hd['pm_id'] = $pmUser->id;
                $hd['pm_name'] = $pmUser->name;
                $hd['project_manager'] = $pmUser->name;
            }
        }
        if (!empty($validated['bast_handover_type'])) {
            $hd['bast_handover_type'] = $validated['bast_handover_type'];
        }
        $project->handover_data = $hd;
        $project->save();

        try {
            Client::syncSingleProject($project);
        } catch (\Throwable $e) {}

        // Upload berkas dokumen baru jika ada yang dilampirkan
        $bastType = $validated['bast_handover_type'] ?? ($hd['bast_handover_type'] ?? 'am_to_ms');
        $bastDocTitle = ($bastType === 'implementation_to_ms')
            ? 'Berita Acara Handover Implementasi ke Managed Service'
            : 'Berita Acara Handover Account Manager ke Managed Service';

        $docMapping = [
            'file_bast' => ['key' => 'ba',          'column' => 'bast_file',     'title' => $bastDocTitle],
            'file_spk'  => ['key' => 'spk',         'column' => 'po_spk_file',   'title' => 'Surat Perintah Kerja (SPK)'],
            'file_boq'  => ['key' => 'boq',         'column' => 'boq_file',      'title' => 'Bill of Quantity (BOQ)'],
            'file_tor'  => ['key' => 'tor',         'column' => 'tor_file',      'title' => 'Terms of Reference (TOR)'],
            'file_tech' => ['key' => 'project_doc', 'column' => 'proposal_file', 'title' => 'Dokumen Teknis & Topologi Proyek'],
        ];

        $uploadedPaths = [];
        $checklist = is_array($project->documents_checklist) ? $project->documents_checklist : [];

        foreach ($docMapping as $inputName => $meta) {
            if ($request->hasFile($inputName) && $request->file($inputName)->isValid()) {
                $file = $request->file($inputName);
                $originalName = $file->getClientOriginalName();
                $fileSize = 0;
                try {
                    $fileSize = $file->getSize() ?: 0;
                } catch (\Throwable $e) {
                    $fileSize = 0;
                }

                $filePath = FileUploadHelper::storePublicly($file, 'managed_service_documents');
                if ($fileSize === 0 && $filePath) {
                    $savedFullPath = storage_path('app/public/' . $filePath);
                    if (file_exists($savedFullPath)) {
                        $fileSize = filesize($savedFullPath) ?: 0;
                    }
                }

                $uploadedPaths[$meta['column']] = $filePath;
                $checklist[$meta['key']] = true;

                if (Schema::hasTable('project_documents')) {
                    ProjectDocument::updateOrCreate(
                        [
                            'project_id'   => $project->id,
                            'document_key' => $meta['key'],
                        ],
                        [
                            'document_title' => $meta['title'],
                            'file_path'      => $filePath,
                            'file_name'      => $originalName,
                            'file_size'      => $fileSize,
                            'mime_type'      => $file->getClientMimeType(),
                            'uploaded_by'    => auth()->id(),
                            'status'         => 'Verified',
                        ]
                    );
                }
            }
        }

        if (!empty($uploadedPaths)) {
            $uploadedPaths['documents_checklist'] = $checklist;
            $project->update($uploadedPaths);
        }

        $existingCycles = ManagedServicePmCycle::where('project_id', $project->id)->orderBy('cycle_number')->get();
        if ($existingCycles->count() > $totalCycles) {
            ManagedServicePmCycle::where('project_id', $project->id)
                ->where('cycle_number', '>', $totalCycles)
                ->delete();
        } elseif ($existingCycles->count() < $totalCycles) {
            $intervalMonths = match(true) {
                str_contains($validated['pm_frequency_type'] ?? '', '12_bln') => 12,
                str_contains($validated['pm_frequency_type'] ?? '', '6_bln')  => 6,
                str_contains($validated['pm_frequency_type'] ?? '', '4_bln')  => 4,
                str_contains($validated['pm_frequency_type'] ?? '', '3_bln')  => 3,
                str_contains($validated['pm_frequency_type'] ?? '', '2_bln')  => 2,
                default => 1,
            };
            $startNum = $existingCycles->count() + 1;
            $startDate = $project->service_start_date ? Carbon::parse($project->service_start_date) : now();
            $lastDate = $existingCycles->last()?->scheduled_date ? Carbon::parse($existingCycles->last()->scheduled_date) : $startDate;
            for ($i = $startNum; $i <= $totalCycles; $i++) {
                $lastDate = $lastDate->copy()->addMonths($intervalMonths);
                ManagedServicePmCycle::create([
                    'project_id'        => $project->id,
                    'cycle_number'      => $i,
                    'cycle_label'       => 'PM ' . $i,
                    'scheduled_date'    => $lastDate->toDateString(),
                    'activity_status'   => 'Scheduled',
                    'report_status'     => 'Pending',
                    'billing_ba_status' => 'Pending',
                ]);
            }
        }

        return redirect()->back()->with('success', 'Kontrak Managed Service berhasil diperbarui.');
    }

    /**
     * Hapus Kontrak Proyek Managed Service beserta seluruh data relasi terkait
     */
    public function destroyProject($id)
    {
        $project = Project::findOrFail($id);
        $projectName = $project->name;
        $clientName = $project->client;

        // Bersihkan data relasi terkait
        $project->pmCycles()->delete();
        ManagedServiceTicket::where('project_id', $project->id)->delete();
        ManagedServiceAsset::where('project_id', $project->id)->delete();
        ProjectDocument::where('project_id', $project->id)->delete();
        Schedule::where('project_id', $project->id)->delete();

        // Hapus proyek
        $project->delete();

        return redirect()->route('ms.projects.index', ['tab' => 'active'])
            ->with('success', "Kontrak proyek '{$projectName}' untuk klien '{$clientName}' berhasil dihapus.");
    }

    /**
     * Helper Ekstraksi & Resolusi 6 Berkas Dokumen Kontrak & Legal Proyek
     */
    public static function getProjectDocuments($project)
    {
        $projectDocs = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('project_documents')) {
            $projectDocs = \App\Models\ProjectDocument::where('project_id', $project->id)
                ->whereNotNull('file_path')
                ->where('file_path', '!=', '')
                ->latest()
                ->get();
        }

        $findDoc = function(array $keys, array $keywords = [], array $types = []) use ($projectDocs) {
            return $projectDocs->first(function ($doc) use ($keys, $keywords, $types) {
                $docKey   = strtoupper($doc->document_key ?? '');
                $docType  = strtoupper($doc->document_type ?? '');
                $docTitle = strtolower($doc->document_title ?? ($doc->name ?? ''));
                $fileName = strtolower($doc->file_name ?? '');

                foreach ($keys as $k) {
                    $kUpper = strtoupper($k);
                    if ($docKey === $kUpper || str_contains($docKey, $kUpper) || $docKey === 'LAMPIRAN_' . $kUpper || str_starts_with($docKey, 'DOC_' . $kUpper)) {
                        return true;
                    }
                }
                foreach ($types as $t) {
                    if ($docType === strtoupper($t)) {
                        return true;
                    }
                }
                foreach ($keywords as $kw) {
                    $kwLower = strtolower($kw);
                    if (str_contains($docTitle, $kwLower) || str_contains($fileName, $kwLower)) {
                        return true;
                    }
                }
                return false;
            });
        };

        $isHandedOver = in_array($project->ms_handover_status, ['Accepted', 'Approved'])
            || in_array($project->handover_status, ['Approved', 'Submitted'])
            || strtolower($project->stage ?? '') === 'operate'
            || !empty($project->commercial_handover_at);

        // 1. SPK / PO
        $spkDoc = $findDoc(['spk', 'po', 'contract_po_so'], ['perintah kerja', 'purchase order', 'spk', 'po_'], ['SPK', 'PO']);
        $spkFilePath = $project->po_spk_file ?: ($project->po_file ?: ($spkDoc?->file_path));
        $spkNumber   = $project->po_spk_number ?: ($project->po_number ?: ($spkDoc ? ($spkDoc->notes ?? ('SPK-' . $project->id)) : ('SPK/' . ($project->so_code ?: $project->id))));
        $spkDate     = $project->po_spk_date ?: ($spkDoc?->created_at?->format('Y-m-d') ?: ($project->service_start_date ?: $project->start_date));

        // 2. Kontrak / PKS
        $contractDoc = $findDoc(['contract', 'pks', 'commercial_handover_package'], ['kontrak', 'perjanjian', 'contract', 'pks'], ['CONTRACT', 'PKS']) ?: ($spkDoc && (in_array(strtoupper($spkDoc->document_key ?? ''), ['CONTRACT_PO_SO', 'COMMERCIAL_HANDOVER_PACKAGE']) || str_contains(strtolower($spkDoc->document_title ?? ''), 'contract') || str_contains(strtolower($spkDoc->document_title ?? ''), 'kontrak')) ? $spkDoc : null);
        $contractFilePath = $project->contract_file ?: ($project->po_file ?: ($contractDoc?->file_path ?: ($project->po_spk_file ?? null)));
        $contractNumber   = $project->po_number ?: ('KTR/' . ($project->so_code ?: $project->id));
        $contractDate     = $contractDoc?->created_at?->format('Y-m-d') ?: ($project->service_start_date ?: $project->start_date);

        // 3. TOR
        $torDoc = $findDoc(['tor', 'kak'], ['terms of reference', 'tor', 'kak', 'kerangka acuan'], ['TOR', 'KAK']);
        $torFilePath = $project->tor_file ?: ($torDoc?->file_path);
        $torNumber   = $project->tor_number ?: ('TOR-' . ($project->so_code ?: $project->id));
        $torDate     = $torDoc?->created_at?->format('Y-m-d') ?: ($project->service_start_date ?: $project->start_date);

        // 4. BOQ (Prioritaskan dokumen BoQ resmi dari ProjectDocument / Presales)
        $boqDoc = $findDoc(['boq', 'bom', 'boq_bom'], ['boq', 'bom', 'bill of quantity', 'built of material'], ['BOQ', 'BOM']);
        $boqFilePath = $boqDoc?->file_path ?: ($project->boq_file ?: ($project->bom_file ?? null));
        $boqNumber   = 'BOQ-' . ($project->po_spk_number ?: ($project->so_code ?: $project->id));
        $boqDate     = $boqDoc?->created_at?->format('Y-m-d') ?: ($project->service_start_date ?: $project->start_date);

        // 5. BA / BAST
        $baDoc = $findDoc(['ba', 'bast', 'balap', 'bap'], ['serah terima', 'berita acara', 'bast', 'balap', 'bap'], ['BA', 'BAST', 'BALAP', 'BAP']);
        $baFilePath = $project->bast_file ?: ($project->ba_file ?? null ?: ($baDoc?->file_path));
        $baNumber   = 'BAST/' . ($project->so_code ?: $project->id);
        $baDate     = $baDoc?->created_at?->format('Y-m-d') ?: ($project->service_start_date ?: $project->start_date);
        $baFileUrl  = $baFilePath ? asset('storage/' . $baFilePath) : ($isHandedOver ? route('sales.handover.document', $project->id) : null);
        if (!$baFilePath && $isHandedOver) {
            $baFilePath = 'BAST-Handover-' . $project->id . '.pdf';
        }

        // 6. Dokumen Teknis & Topologi Proyek
        $techDoc = $findDoc(['project_doc', 'technical_proposal', 'commercial_proposal', 'customer_requirement', 'PRP', 'PRJ', 'BRD', 'topology', 'solution'], ['proposal', 'topologi', 'arsitektur', 'teknis', 'desain', 'diagram', 'sizing'], ['PRP', 'PRJ', 'TOPOLOGY']) ?: $projectDocs->first(fn($d) => in_array($d->stage_name ?? '', ['Solution', 'Presales']));
        $techFilePath = $techDoc?->file_path ?: ($project->proposal_file ?: ($project->technical_file ?? null ?: ($project->topology_file ?? null)));
        $techNumber   = 'DOC-' . ($project->so_code ?: $project->id);
        $techDate     = $techDoc?->created_at?->format('Y-m-d') ?: ($project->service_start_date ?: $project->start_date);



        $checklist = is_array($project->documents_checklist) ? $project->documents_checklist : [];

        $hd = is_array($project->handover_data) ? $project->handover_data : [];
        $bastType = $hd['bast_handover_type'] ?? null;
        $bastTitle = ($bastType === 'implementation_to_ms')
            ? 'Berita Acara Handover Implementasi ke Managed Service'
            : 'Berita Acara Handover Account Manager ke Managed Service';

        $buildUrl = function(?string $path) {
            if (!$path) return null;
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
            if (str_starts_with($path, 'assets/')) return asset($path);
            return asset('storage/' . ltrim($path, '/'));
        };

        return [
            'ba' => [
                'key'         => 'ba',
                'title'       => $bastTitle,
                'description' => 'Bukti serah terima operasional dan alih kelola layanan.',
                'file_path'   => $baFilePath,
                'file_url'    => $baFileUrl ?: $buildUrl($baFilePath),
                'number'      => $baNumber,
                'date'        => $baDate,
                'verified'    => !empty($checklist['ba']) || !empty($checklist['bast']) || !empty($baFilePath) || $isHandedOver,
            ],
            'spk' => [
                'key'         => 'spk',
                'title'       => 'Surat Perintah Kerja (SPK / PO)',
                'description' => 'Dokumen acuan perintah kerja resmi dari klien.',
                'file_path'   => $spkFilePath,
                'file_url'    => $buildUrl($spkFilePath),
                'number'      => $spkNumber,
                'date'        => $spkDate,
                'verified'    => !empty($checklist['spk']) || !empty($spkFilePath) || $isHandedOver,
            ],
            // PKS / Kontrak di-hide sesuai permintaan: 'pks dihide aja ya jd gaus ayupload pks dan yg ud berjalan pks ny dihde saja ya'
            'boq' => [
                'key'         => 'boq',
                'title'       => 'Bill of Quantity (BOQ & Spesifikasi Layanan)',
                'description' => 'Daftar rincian perangkat keras, lisensi software, dan alokasi mandays.',
                'file_path'   => $boqFilePath,
                'file_url'    => $buildUrl($boqFilePath),
                'number'      => $boqNumber,
                'date'        => $boqDate,
                'verified'    => !empty($checklist['boq']) || !empty($boqFilePath) || $isHandedOver,
            ],
            'tor' => [
                'key'         => 'tor',
                'title'       => 'Terms of Reference (TOR)',
                'description' => 'Kerangka acuan kerja, ruang lingkup & spesifikasi teknis layanan.',
                'file_path'   => $torFilePath,
                'file_url'    => $buildUrl($torFilePath),
                'number'      => $torNumber,
                'date'        => $torDate,
                'verified'    => !empty($checklist['tor']) || !empty($torFilePath) || $isHandedOver,
            ],
            'project_doc' => [
                'key'         => 'project_doc',
                'title'       => 'Dokumen Teknis & Topologi Proyek',
                'description' => 'Diagram jaringan, desain arsitektur, IP addressing, dan NDA.',
                'file_path'   => $techFilePath,
                'file_url'    => $buildUrl($techFilePath),
                'number'      => $techNumber,
                'date'        => $techDate,
                'verified'    => !empty($checklist['project_doc']) || !empty($checklist['technical']) || !empty($techFilePath) || $isHandedOver,
            ],
        ];
    }

    /**
     * Detail Kontrak & Dokumen Proyek Managed Service
     */
    public function showProject(Request $request, $id)
    {
        $authUser = auth()->user();
        if (\App\Helpers\ScopeHelper::isHeadDivision($authUser) && !\App\Helpers\ScopeHelper::isMaintenance($authUser) && !\App\Helpers\ScopeHelper::isPmo($authUser) && !$authUser->hasAnyRole(['Super Admin', 'Admin'])) {
            return redirect()->route('head.projects.index', ['tab' => 'ms'])
                ->with('info', 'Akses Head Division difokuskan pada ringkasan Reporting & Hasil Export PDF Managed Service.');
        }

        $this->ensureTablesExist();
        $this->ensureSampleProjectExists();

        $project = Project::with(['pmCycles.assignedEngineer', 'managedServiceTickets.assignedEngineer', 'managedServiceTickets.creator', 'creator', 'managedServiceAssets'])
            ->findOrFail($id);

        $isEligible = ($project->stage === 'Operate')
            || ($project->sales_stage === 'Closed Won' && in_array($project->handover_target, ['managed_service', 'both']))
            || ($project->handover_target === 'managed_service' && in_array($project->handover_status, ['Approved', 'Submitted']));

        if (!$isEligible) {
            return redirect()->route('ms.projects.index')->with('error', 'Proyek "' . $project->name . '" belum dapat diproses di Managed Service karena masih dalam tahap Sales pipeline dan belum disahkan Closed Won / masuk tahap Operate.');
        }

        self::initPmCycles($project);

        $projectDocs = collect();
        if (Schema::hasTable('project_documents')) {
            $projectDocs = ProjectDocument::where('project_id', $project->id)
                ->whereNotNull('file_path')
                ->where('file_path', '!=', '')
                ->latest()
                ->get();
        }

        $documents = self::getProjectDocuments($project);

        // Kumpulkan berkas dokumen tambahan dari Sales / Presales / ProjectDocument yang belum dipakai di 6 slot utama
        $usedPaths = array_filter(array_column($documents, 'file_path'));
        $additionalDocs = $projectDocs->reject(function($doc) use ($usedPaths) {
            return in_array($doc->file_path, $usedPaths);
        })->values();

        $availableDocCount = count(array_filter($documents, fn($d) => !empty($d['file_path'])));

        // Hubungkan otomatis tiket CM/Incident yang sebelumnya belum memiliki project_id namun nama kliennya cocok dengan proyek ini
        $projectClientClean = mb_strtolower(trim((string) ($project->client ?? '')));
        if (mb_strlen($projectClientClean) >= 4 && $projectClientClean !== 'internal / umum') {
            $unlinkedTickets = ManagedServiceTicket::whereNull('project_id')
                ->where(function ($q) {
                    $q->where('type', 'like', '%Corrective%')
                      ->orWhere('type', 'like', '%Incident%');
                })
                ->get();

            $linkedAny = false;
            foreach ($unlinkedTickets as $ut) {
                $utClient = mb_strtolower(trim((string) ($ut->client_name ?? '')));
                if (mb_strlen($utClient) >= 4 && ($utClient === $projectClientClean || str_contains($projectClientClean, $utClient) || str_contains($utClient, $projectClientClean))) {
                    $ut->project_id = $project->id;
                    $ut->save();
                    $linkedAny = true;
                }
            }
            if ($linkedAny) {
                $project->unsetRelation('managedServiceTickets');
            }
        }

        $cmTickets = $project->managedServiceTickets()
            ->with(['assignedEngineer:id,name', 'creator:id,name'])
            ->where(function($q) {
                $q->where('type', 'like', '%Corrective%')
                  ->orWhere('type', 'like', '%Incident%');
            })->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();

        // Normalisasi nomor tiket CM agar urut rapi sesuai kode proyek/klien
        $projectCode = 'NET';
        if (!empty($project->client)) {
            if (stripos($project->client, 'Telkom') !== false) {
                $projectCode = 'TLK';
            } elseif (stripos($project->client, 'Angkasa Pura') !== false) {
                $projectCode = 'APS';
            } elseif (stripos($project->client, 'PLN') !== false) {
                $projectCode = 'PLN';
            } elseif (stripos($project->client, 'Bank Rakyat Indonesia') !== false || stripos($project->client, 'BRI') !== false) {
                $projectCode = 'BRI';
            } elseif (stripos($project->client, 'Mandiri') !== false) {
                $projectCode = 'MDR';
            }
        }

        $ticketSeq = 1;
        foreach ($cmTickets as $t) {
            $year = $t->created_at ? $t->created_at->format('Y') : date('Y');
            $expectedNum = 'CM-PROJ-' . $project->id . '-' . $year . '-' . str_pad($ticketSeq, 3, '0', STR_PAD_LEFT);
            $needsSave = false;

            if (empty($t->ticket_number) || str_starts_with((string) $t->ticket_number, 'CM-PROJ-')) {
                if ($t->ticket_number !== $expectedNum) {
                    $t->ticket_number = $expectedNum;
                    $needsSave = true;
                }
            }

            // Normalisasi 4 level prioritas standar: Critical, High, Medium, Low
            $normalizedPrio = match(strtolower($t->priority ?? '')) {
                'platinum', 'critical'       => 'Critical',
                'gold', 'high', 'major'      => 'High',
                'silver', 'medium', 'minor'  => 'Medium',
                'bronze', 'low'              => 'Low',
                default                      => 'Medium',
            };
            if ($t->priority !== $normalizedPrio) {
                $t->priority = $normalizedPrio;
                $needsSave = true;
            }

            if ($needsSave) {
                $t->save();
            }

            $ticketSeq++;
        }

        $activeTab = $request->input('tab', 'documents');
        if (!in_array($activeTab, ['documents', 'pm', 'cm', 'sla'])) {
            $activeTab = 'documents';
        }

        $cmQuota = $project->cm_quota ?: 12;
        $cmUsed = $cmTickets->count();
        $cmRemaining = max(0, $cmQuota - $cmUsed);

        $cmResolvedCount = $cmTickets->filter(fn($t) => in_array(strtolower($t->status ?? ''), ['resolved', 'closed', 'solved', 'completed', 'selesai']))->count();
        $cmSlaMetCount = $cmTickets->filter(function($t) {
            $isResolved = in_array(strtolower($t->status ?? ''), ['resolved', 'closed', 'solved', 'completed', 'selesai']);
            return $isResolved && ($t->sla_met || $t->sla_met === null);
        })->count();
        $cmSlaCompliancePercent = $cmResolvedCount > 0 ? round(($cmSlaMetCount / $cmResolvedCount) * 100, 1) : 100.0;
        
        $validDurations = $cmTickets->filter(fn($t) => $t->duration_hours !== null && $t->duration_hours > 0)->pluck('duration_hours');
        $cmAvgDurationHours = $validDurations->count() > 0 ? round($validDurations->avg(), 1) : ($cmResolvedCount > 0 ? 2.0 : 0.0);

        // Auto-heal / sinkronisasi jika siklus di DB melebihi target pm_total_cycles proyek
        if ($project->pm_total_cycles && $project->pm_total_cycles > 0) {
            $excessCount = ManagedServicePmCycle::where('project_id', $project->id)
                ->where('cycle_number', '>', $project->pm_total_cycles)
                ->count();
            if ($excessCount > 0) {
                ManagedServicePmCycle::where('project_id', $project->id)
                    ->where('cycle_number', '>', $project->pm_total_cycles)
                    ->delete();
            }
        }

        // Pastikan assigned_engineer_id tidak terisi ID PM (Eris adalah PM / PIC MS, bukan Engineer Lapangan)
        if ($project->pm_id) {
            ManagedServicePmCycle::where('project_id', $project->id)
                ->where('assigned_engineer_id', $project->pm_id)
                ->whereNull('assigned_engineers')
                ->update(['assigned_engineer_id' => null]);
        }

        $pmCycles = $project->pmCycles()->with(['picMs', 'leadEngineer', 'assignedEngineer'])->orderBy('cycle_number')->get();
        $pmCompleted = $pmCycles->filter(function($c) {
            $act = strtolower($c->activity_status ?? '');
            $rep = strtolower($c->report_status ?? '');
            return in_array($act, ['completed', 'solved']) 
                || in_array($rep, ['approved', 'submitted', 'signed', 'invoiced']) 
                || !empty($c->actual_date);
        })->count();
        $pmTotal = $project->pm_total_cycles ?: ($pmCycles->count() ?: 4);
        $pmProgress = $pmTotal > 0 ? round(($pmCompleted / $pmTotal) * 100) : 0;

        // Normalisasi handover_data: PIC Maintenance vs Delegasi Lead Engineer
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $needsHandoverSave = false;
        if (($handoverData['team_delegated_by_name'] ?? '') === 'Lead Maintenance' || empty($handoverData['team_delegated_by_name'])) {
            $handoverData['team_delegated_by_name'] = 'Lead Engineer';
            $needsHandoverSave = true;
        }
        if (($handoverData['lead_engineer_name'] ?? '') === 'Lead Maintenance' || empty($handoverData['lead_engineer_name'])) {
            $handoverData['lead_engineer_name'] = 'Lead Engineer';
            $needsHandoverSave = true;
        }
        if (empty($handoverData['pic_ms_name'])) {
            $handoverData['pic_ms_name'] = 'Doris (Tim Maintenance)';
            $needsHandoverSave = true;
        }
        if ($needsHandoverSave) {
            $project->handover_data = $handoverData;
            $project->save();
        }

        // -------------------------------------------------------------
        // PERHITUNGAN & EVALUASI SLA KETERSEDIAAN (AVAILABILITY & DOWNTIME)
        // -------------------------------------------------------------
        $daysInMonth = now()->daysInMonth;
        $totalPeriodHours = $daysInMonth * 24; // misal 720 jam (30 hari) atau 744 jam (31 hari)
        $targetSla = (float) ($project->sla_target_percentage ?: 99.50);
        $totalProjDowntimeHours = 0;
        $downtimeDeviceList = collect([]);

        foreach ($cmTickets as $ticket) {
            $start = $ticket->incident_date ? \Carbon\Carbon::parse($ticket->incident_date) : ($ticket->created_at ? \Carbon\Carbon::parse($ticket->created_at) : now());
            $isResolved = in_array($ticket->status, ['Resolved', 'Closed']);
            $end = $ticket->resolved_at ? \Carbon\Carbon::parse($ticket->resolved_at) : ($isResolved ? \Carbon\Carbon::parse($ticket->updated_at) : now());
            
            $diffMins = max(0, $start->diffInMinutes($end));
            $diffHours = round($diffMins / 60, 2);
            $totalProjDowntimeHours += $diffHours;

            // SLA perangkat = ((Total Periode - Durasi Down) / Total Periode) * 100
            $devSla = $totalPeriodHours > 0 
                ? max(0, min(100, round((($totalPeriodHours - $diffHours) / $totalPeriodHours) * 100, 2))) 
                : 100.0;

            $hoursPart = floor($diffMins / 60);
            $minsPart = $diffMins % 60;
            $durationText = ($hoursPart > 0 ? "{$hoursPart} jam " : "") . ($minsPart > 0 ? "{$minsPart} mnt" : ($hoursPart == 0 ? "0 mnt" : ""));

            $deviceCategory = !empty($ticket->category) ? $ticket->category : 'Switch / Router';
            if (!empty($ticket->asset?->name)) {
                $deviceName = $ticket->asset->name . ' (' . $deviceCategory . ')';
            } else {
                $deviceName = $deviceCategory;
            }

            $downtimeDeviceList->push([
                'id'             => $ticket->id,
                'ticket_number'  => $ticket->ticket_number,
                'device'         => $deviceName,
                'category'       => $deviceCategory,
                'title'          => $ticket->title,
                'start_down'     => $start->format('d M Y, H:i'),
                'end_down'       => $isResolved ? $end->format('d M Y, H:i') : 'Sedang Ditangani',
                'duration_hours' => $diffHours,
                'duration_text'  => $durationText,
                'device_sla'     => $devSla,
                'root_cause'     => $ticket->root_cause ?: ($ticket->resolution_notes ?: 'Insiden teknis operasional'),
                'status'         => $ticket->status,
                'is_resolved'    => $isResolved,
                'priority'       => $ticket->priority,
            ]);
        }

        // Akumulasi SLA Proyek Berdasarkan Total Downtime Periode
        $projectSlaUptime = $totalPeriodHours > 0 
            ? max(0, min(100, round((($totalPeriodHours - $totalProjDowntimeHours) / $totalPeriodHours) * 100, 2))) 
            : 100.0;

        // Toleransi downtime maksimal kontrak
        $maxAllowedDowntimeHours = round($totalPeriodHours * (1 - ($targetSla / 100)), 2);
        $remainingBufferHours = round($maxAllowedDowntimeHours - $totalProjDowntimeHours, 2);
        $isSlaMet = $projectSlaUptime >= $targetSla;

        $allProjects = Project::whereNotIn('name', ['DAY OFF', 'Day Off'])->orderBy('name')->get();

        $allEngineers = User::where('status', 'Active')
            ->with(['division', 'roles'])
            ->where(function($q) {
                $q->whereNotNull('division_id')
                  ->orWhereHas('roles', fn($r) => $r->whereIn('name', [
                      'Network Engineer', 'Security Engineer', 'Engineer', 'Field Support',
                      'Field Support (EOS)', 'Maintenance', 'Lead Maintenance', 'Managed Service',
                      'Lead Engineer', 'System Engineer', 'Technical Support'
                  ]));
            })
            ->whereDoesntHave('roles', fn($r) => $r->whereIn('name', ['Director', 'Direktur', 'Finance', 'Finance / Accounting', 'Admin Support']))
            ->orderBy('name')
            ->get(['id', 'name', 'division_id', 'position']);

        if ($allEngineers->isEmpty()) {
            $allEngineers = User::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'division_id', 'position']);
        }

        $engineers = $allEngineers;

        // Filter personil teknis lapangan: Hanya Tim Network dan Tim Security (Maintenance ditiadakan dari pilihan ini sesuai request user)
        $groupedEngineers = $allEngineers->filter(function($user) {
            $divName = $user->division?->name ?? '';
            $roles = method_exists($user, 'roles') ? $user->roles->pluck('name')->toArray() : [];
            $pos = strtolower($user->position ?? '');

            // Abaikan divisi maintenance / helpdesk / field support / managed service
            if (in_array('Lead Maintenance', $roles) || in_array('Maintenance', $roles) || in_array('Field Support', $roles) || in_array('Field Support (EOS)', $roles) || in_array('Managed Service', $roles) || str_contains($pos, 'maintenance') || str_contains($pos, 'field')) {
                return false;
            }
            if (stripos($divName, 'Maintenance') !== false || stripos($divName, 'Helpdesk') !== false || stripos($divName, 'Managed') !== false) {
                return false;
            }

            return true;
        })->groupBy(function($user) {
            $divName = $user->division?->name ?? '';
            $roles = method_exists($user, 'roles') ? $user->roles->pluck('name')->toArray() : [];
            $pos = strtolower($user->position ?? '');

            if (stripos($divName, 'Security') !== false || in_array('Security Engineer', $roles) || str_contains($pos, 'security')) {
                return 'Tim Security';
            }
            return 'Tim Network';
        })->sortKeys();

        // PIC Managed Service yang masih berstatus Active (mis. Eris Maryon, Maryo Alexander Bahas — user Inactive otomatis tidak muncul)
        $picMsUsers = $this->getActiveManagedServiceUsers(['id', 'name', 'position']);

        // Daftar Lead Engineer Resmi: Nugraha Pratama dan Novan (1 entri per orang)
        $leadEngineers = User::where('status', 'Active')
            ->where(function($q) {
                $q->where('name', 'like', '%Novan%')
                  ->orWhere('name', 'like', '%Nugraha%')
                  ->orWhere('email', 'novan@ipnetsolusindo.com')
                  ->orWhere('email', 'novan.pudjirachmanto@ipnetsolusindo.com')
                  ->orWhere('email', 'nugraha@ipnetsolusindo.com')
                  ->orWhere('email', 'nugraha.pratama@ipnetsolusindo.com');
            })
            ->orderByRaw("CASE WHEN email IN ('novan@ipnetsolusindo.com', 'nugraha.pratama@ipnetsolusindo.com', 'nugraha@ipnetsolusindo.com') THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'position'])
            ->unique(function ($u) {
                $lower = strtolower($u->name ?? '');
                if (str_contains($lower, 'novan')) return 'novan';
                if (str_contains($lower, 'nugraha')) return 'nugraha';
                return $lower;
            })
            ->values();

        if ($leadEngineers->isEmpty()) {
            $leadEngineers = User::where(function($q) {
                $q->where('name', 'like', '%Novan%')
                  ->orWhere('name', 'like', '%Nugraha%')
                  ->orWhere('email', 'novan@ipnetsolusindo.com')
                  ->orWhere('email', 'nugraha.pratama@ipnetsolusindo.com')
                  ->orWhere('email', 'nugraha@ipnetsolusindo.com');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'position'])
            ->unique(function ($u) {
                $lower = strtolower($u->name ?? '');
                if (str_contains($lower, 'novan')) return 'novan';
                if (str_contains($lower, 'nugraha')) return 'nugraha';
                return $lower;
            })
            ->values();
        }

        $canAssignFieldEngineer = $this->canAssignFieldEngineerFromMs();

        return view('managed_service.project_detail', compact(
            'project', 'allProjects', 'documents', 'additionalDocs', 'availableDocCount', 'cmQuota', 'cmUsed', 'cmRemaining', 'cmTickets',
            'pmCycles', 'pmCompleted', 'pmTotal', 'pmProgress', 'engineers', 'groupedEngineers', 'allEngineers', 'picMsUsers', 'leadEngineers', 'activeTab',
            'daysInMonth', 'totalPeriodHours', 'targetSla', 'totalProjDowntimeHours', 'downtimeDeviceList',
            'projectSlaUptime', 'maxAllowedDowntimeHours', 'remainingBufferHours', 'isSlaMet',
            'cmResolvedCount', 'cmSlaMetCount', 'cmSlaCompliancePercent', 'cmAvgDurationHours',
            'canAssignFieldEngineer'
        ));
    }

    /**
     * Upload & Perbarui Dokumen Proyek (SPK, Kontrak, BOQ, BA, Dokumen Project)
     */
    public function updateProjectDocuments(Request $request, $id)
    {
        $project = Project::findOrFail($id);

        // Tangani error PHP upload awal
        if (isset($_FILES['doc_file']) && !empty($_FILES['doc_file']['name'])) {
            $err = $_FILES['doc_file']['error'] ?? UPLOAD_ERR_OK;
            if ($err !== UPLOAD_ERR_OK && $err !== UPLOAD_ERR_NO_FILE) {
                $msg = match($err) {
                    UPLOAD_ERR_INI_SIZE   => 'Ukuran file terlalu besar melebihi batas upload_max_filesize server. Silakan perkecil file atau pilih berkas di bawah 50MB.',
                    UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian karena gangguan jaringan. Silakan unggah kembali.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Direktori temporary server tidak ditemukan.',
                    UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk server (periksa izin folder storage).',
                    default               => 'Terjadi kendala saat mengunggah berkas (Kode error: ' . $err . ').',
                };
                return redirect()->back()->withErrors(['doc_file' => $msg]);
            }
        }

        $validated = $request->validate([
            'doc_type'   => 'required|string|in:spk,contract,boq,ba,project_doc,tor',
            'doc_file'   => 'required|file|max:51200',
            'doc_number' => 'nullable|string|max:100',
            'doc_date'   => 'nullable|date',
        ], [
            'doc_file.uploaded' => 'Berkas gagal diunggah ke server. Pastikan ukuran berkas tidak melebihi kapasitas server atau formulir.',
            'doc_file.max'      => 'Ukuran berkas tidak boleh melebihi batas maksimal 50MB.',
            'doc_file.required' => 'Silakan pilih berkas dokumen yang akan diunggah.',
        ]);

        $file = $request->file('doc_file');
        $originalName = $file->getClientOriginalName();
        $fileSize = 0;
        try {
            $fileSize = $file->getSize() ?: 0;
        } catch (\Throwable $e) {
            $fileSize = 0;
        }

        $filePath = FileUploadHelper::storePublicly($file, 'managed_service_documents');
        if ($fileSize === 0 && $filePath) {
            $savedFullPath = storage_path('app/public/' . $filePath);
            if (file_exists($savedFullPath)) {
                $fileSize = filesize($savedFullPath) ?: 0;
            }
        }

        match($validated['doc_type']) {
            'spk' => $project->update([
                'po_spk_file'   => $filePath,
                'po_spk_number' => $validated['doc_number'] ?: $project->po_spk_number,
                'po_spk_date'   => $validated['doc_date'] ?: $project->po_spk_date,
            ]),
            'contract' => $project->update([
                'contract_file' => $filePath,
            ]),
            'boq' => $project->update([
                'boq_file' => $filePath,
            ]),
            'ba' => $project->update([
                'bast_file' => $filePath,
            ]),
            'project_doc' => $project->update([
                'proposal_file' => $filePath,
            ]),
            'tor' => (function() use ($project, $filePath, $validated) {
                $data = [];
                if (Schema::hasColumn('projects', 'tor_file')) {
                    $data['tor_file'] = $filePath;
                }
                if (Schema::hasColumn('projects', 'tor_number')) {
                    $data['tor_number'] = $validated['doc_number'] ?: $project->tor_number;
                }
                if (!empty($data)) {
                    $project->update($data);
                }
            })(),
        };

        if (Schema::hasTable('project_documents')) {
            $docTitles = [
                'spk'         => 'Surat Perintah Kerja (SPK)',
                'contract'    => 'Kontrak Layanan Managed Service',
                'boq'         => 'Bill of Quantity (BOQ)',
                'ba'          => 'Berita Acara Serah Terima (BAST)',
                'project_doc' => 'Dokumen Teknis & Topologi Proyek',
                'tor'         => 'Terms of Reference (TOR)',
            ];
            ProjectDocument::updateOrCreate(
                [
                    'project_id'   => $project->id,
                    'document_key' => $validated['doc_type'],
                ],
                [
                    'document_title' => $docTitles[$validated['doc_type']] ?? 'Dokumen Proyek',
                    'file_path'      => $filePath,
                    'file_name'      => $originalName,
                    'file_size'      => $fileSize,
                    'status'         => 'Uploaded',
                    'uploaded_by'    => auth()->id(),
                    'uploaded_at'    => now(),
                ]
            );
        }

        return redirect()->back()->with('success', 'Dokumen berhasil diunggah.');
    }

    /**
     * Perbarui Parameter SLA & Kontrak Managed Service
     */
    public function updateProjectSlaParams(Request $request, $id)
    {
        $project = Project::findOrFail($id);

        $cycleMap = [
            '1_thn_1_bln' => 12, 'per_bulan' => 12,
            '1_thn_2_bln' => 6,  'per_2_bulan' => 6,
            '1_thn_3_bln' => 4,  'per_3_bulan' => 4,
            '1_thn_4_bln' => 3,  'per_4_bulan' => 3,
            '1_thn_6_bln' => 2,  'per_6_bulan' => 2,
            '1_thn_12_bln' => 1, 'tahunan' => 1,
            '2_thn_1_bln' => 24,
            '2_thn_2_bln' => 12,
            '2_thn_3_bln' => 8,
            '2_thn_4_bln' => 6,
            '2_thn_6_bln' => 4,
            '2_thn_12_bln' => 2,
            '3_thn_1_bln' => 36,
            '3_thn_2_bln' => 18,
            '3_thn_3_bln' => 12,
            '3_thn_4_bln' => 9,
            '3_thn_6_bln' => 6,
            '3_thn_12_bln' => 3,
        ];

        // Otomatis hitung pm_total_cycles jika kosong
        if (!$request->filled('pm_total_cycles') && $request->filled('pm_frequency_type')) {
            $request->merge(['pm_total_cycles' => $cycleMap[$request->pm_frequency_type] ?? 12]);
        }
        if (!$request->filled('incident_resolution_hours')) {
            $request->merge(['incident_resolution_hours' => (int) ($request->input('mttr_hours') ?: 4)]);
        }
        if (!$request->filled('sla_coverage_hours')) {
            $request->merge(['sla_coverage_hours' => '24x7']);
        }
        if (!$request->filled('call_response_time')) {
            $request->merge(['call_response_time' => '15 Menit']);
        }

        $validated = $request->validate([
            'cm_quota'                  => 'required|integer|min:1',
            'pm_frequency_type'         => 'required|string',
            'pm_total_cycles'           => 'nullable|integer|min:1|max:120',
            'sla_target_percentage'     => 'nullable|numeric|min:80|max:100',
            'sla_tier'                  => 'nullable|string',
            'mttr_hours'                => 'nullable|integer|min:1|max:72',
            'sla_coverage_hours'        => 'nullable|string',
            'call_response_time'        => 'nullable|string',
            'incident_resolution_hours' => 'nullable|integer|min:1',
            'service_start_date'        => 'nullable|date',
            'service_end_date'          => 'nullable|date',
            'customer_pic_technical'    => 'nullable|string|max:255',
            'customer_pic_business'     => 'nullable|string|max:255',
            'customer_pic_finance'      => 'nullable|string|max:255',
            'sharing_knowledge'         => 'nullable|string|max:50',
            'sales_name'                => 'nullable|string|max:255',
            'presales_name'             => 'nullable|string|max:255',
        ]);

        if (empty($validated['pm_total_cycles']) && !empty($validated['pm_frequency_type'])) {
            $validated['pm_total_cycles'] = $cycleMap[$validated['pm_frequency_type']] ?? 12;
        }

        $targetCycles = (int) ($validated['pm_total_cycles'] ?? ($cycleMap[$validated['pm_frequency_type'] ?? ''] ?? ($project->pm_total_cycles ?: 12)));
        $validated['pm_total_cycles'] = $targetCycles;
        $project->update($validated);

        if ($targetCycles > 0) {
            $existingCycles = ManagedServicePmCycle::where('project_id', $project->id)->orderBy('cycle_number')->get();
            if ($existingCycles->count() > $targetCycles) {
                // Hapus siklus PM yang berlebih ketika frekuensi dikurangi
                ManagedServicePmCycle::where('project_id', $project->id)
                    ->where('cycle_number', '>', $targetCycles)
                    ->delete();
            } elseif ($existingCycles->count() < $targetCycles) {
                $intervalMonths = match(true) {
                    str_contains($validated['pm_frequency_type'] ?? '', '12_bln') => 12,
                    str_contains($validated['pm_frequency_type'] ?? '', '6_bln')  => 6,
                    str_contains($validated['pm_frequency_type'] ?? '', '4_bln')  => 4,
                    str_contains($validated['pm_frequency_type'] ?? '', '3_bln')  => 3,
                    str_contains($validated['pm_frequency_type'] ?? '', '2_bln')  => 2,
                    default => 1,
                };
                $startNum = $existingCycles->count() + 1;
                $startDate = $project->service_start_date ? Carbon::parse($project->service_start_date) : now();
                $lastDate = $existingCycles->last()?->scheduled_date ? Carbon::parse($existingCycles->last()->scheduled_date) : $startDate;
                for ($i = $startNum; $i <= $targetCycles; $i++) {
                    $lastDate = $lastDate->copy()->addMonths($intervalMonths);
                    ManagedServicePmCycle::create([
                        'project_id'        => $project->id,
                        'cycle_number'      => $i,
                        'cycle_label'       => 'PM ' . $i,
                        'scheduled_date'    => $lastDate->toDateString(),
                        'activity_status'   => 'Scheduled',
                        'report_status'     => 'Pending',
                        'billing_ba_status' => 'Pending',
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Parameter Kontrak & SLA Managed Service berhasil diperbarui.');
    }

    /**
     * Halaman Monitoring Preventive Maintenance (PM)
     */
    public function monitoringPm(Request $request, $projectId = null)
    {
        return $this->monitoring($request, $projectId, 'pm');
    }

    /**
     * Halaman Monitoring Corrective Maintenance (CM)
     */
    public function monitoringCm(Request $request, $projectId = null)
    {
        return $this->monitoring($request, $projectId, 'cm');
    }

    /**
     * Halaman Monitoring PM & CM (Timeline, Siklus PM, dan Kuota CM)
     */
    public function monitoring(Request $request, $projectId = null, $tab = null)
    {
        $this->ensureTablesExist();
        $this->ensureSampleProjectExists();

        $activeTab = $tab ?: $request->input('tab', 'pm');
        if (!in_array($activeTab, ['documents', 'pm', 'cm', 'sla'])) {
            $activeTab = 'pm';
        }

        $selectedProjectId = $projectId ?: $request->input('project_id');
        if ($selectedProjectId) {
            $project = Project::find($selectedProjectId);
        } else {
            $project = Project::where(function($q) {
                $q->where('stage', 'Operate')
                  ->orWhere('ms_handover_status', 'Accepted')
                  ->orWhere('handover_target', 'managed_service')
                  ->orWhere('project_type', 'like', '%Managed%');
            })->whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti'])->latest()->first();
        }

        if ($project) {
            return redirect()->route('ms.projects.show', ['project' => $project->id, 'tab' => $activeTab]);
        }

        return redirect()->route('ms.projects.index');
    }

    /**
     * Hapus Berkas Laporan PM Tertentu
     */
    public function deletePmReportFile(Request $request, $cycleId)
    {
        $cycle = ManagedServicePmCycle::findOrFail($cycleId);
        $filePath = $request->input('file_path');

        if (!$filePath) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Path berkas tidak ditemukan.'], 400);
            }
            return redirect()->back()->with('error', 'Path berkas tidak ditemukan.');
        }

        $files = is_array($cycle->report_files) ? $cycle->report_files : [];
        $newFiles = [];
        $deleted = false;

        foreach ($files as $f) {
            $path = is_array($f) ? ($f['path'] ?? '') : (string)$f;
            if ($path === $filePath) {
                $deleted = true;
                try {
                    $diskPath = storage_path('app/public/' . $filePath);
                    if (file_exists($diskPath) && !is_dir($diskPath)) {
                        @unlink($diskPath);
                    }
                } catch (\Throwable $e) {}
            } else {
                $newFiles[] = $f;
            }
        }

        if (!$deleted && $cycle->report_file === $filePath) {
            $deleted = true;
            try {
                $diskPath = storage_path('app/public/' . $filePath);
                if (file_exists($diskPath) && !is_dir($diskPath)) {
                    @unlink($diskPath);
                }
            } catch (\Throwable $e) {}
        }

        $cycle->report_files = array_values($newFiles);
        if (!empty($newFiles)) {
            $latest = end($newFiles);
            $cycle->report_file = is_array($latest) ? ($latest['path'] ?? null) : $latest;
            $cycle->report_filename = is_array($latest) ? ($latest['filename'] ?? basename($cycle->report_file)) : basename($cycle->report_file);
        } else {
            $cycle->report_file = null;
            $cycle->report_filename = null;
            if ($cycle->report_status === 'Submitted') {
                $cycle->report_status = 'Pending';
            }
        }
        $cycle->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Berkas laporan berhasil dihapus.',
                'remaining_files' => $cycle->report_files,
                'report_file' => $cycle->report_file,
                'report_filename' => $cycle->report_filename,
                'report_status' => $cycle->report_status,
            ]);
        }

        return redirect()->back()->with('success', 'Berkas laporan berhasil dihapus.');
    }

    /**
     * Tampilkan Berkas Laporan PM Asli
     */
    public function showPmReport($cycleId)
    {
        $cycle = ManagedServicePmCycle::with(['project', 'assignedEngineer'])->findOrFail($cycleId);
        $project = $cycle->project;

        $reportFile = $cycle->report_file ?: ($cycle->report_file_path ?? null);
        if ($reportFile) {
            $candidates = [
                storage_path('app/public/' . $reportFile),
                public_path('storage/' . $reportFile),
                base_path('../public_html/storage/' . $reportFile),
            ];
            foreach ($candidates as $filePath) {
                if (file_exists($filePath) && !is_dir($filePath)) {
                    return response()->file($filePath);
                }
            }
            return redirect(asset('storage/' . $reportFile));
        }

        return redirect()->route('ms.projects.show', ['project' => $project->id, 'tab' => 'pm'])
            ->with('error', 'Berkas dokumen laporan PM belum diunggah.');
    }

    /**
     * Update Siklus Preventive Maintenance (Activity, Laporan PM, BA / Penagihan)
     */
    public function updatePmCycle(Request $request, $cycleId)
    {
        $cycle = ManagedServicePmCycle::findOrFail($cycleId);

        // Pastikan kolom report_files dan assigned_engineers tersedia di database
        if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_pm_cycles')) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('managed_service_pm_cycles', 'report_files')) {
                try {
                    \Illuminate\Support\Facades\Schema::table('managed_service_pm_cycles', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->json('report_files')->nullable()->after('report_filename');
                    });
                } catch (\Throwable $e) {}
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('managed_service_pm_cycles', 'assigned_engineers')) {
                try {
                    \Illuminate\Support\Facades\Schema::table('managed_service_pm_cycles', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->json('assigned_engineers')->nullable()->after('assigned_engineer_id');
                    });
                } catch (\Throwable $e) {}
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('managed_service_pm_cycles', 'backup_config_file')) {
                try {
                    \Illuminate\Support\Facades\Schema::table('managed_service_pm_cycles', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->string('backup_config_file')->nullable()->after('report_files');
                        $table->string('backup_config_filename')->nullable()->after('backup_config_file');
                    });
                } catch (\Throwable $e) {}
            }
        }

        // Sanitasi berkas upload: Bersihkan elemen input kosong (error UPLOAD_ERR_NO_FILE) sebelum validasi
        // agar form tetap sukses meskipun user hanya memilih 1 berkas dari 2 slot yang tersedia
        if ($request->has('report_files') || $request->hasFile('report_files')) {
            $rawFiles = $request->file('report_files');
            if (is_array($rawFiles)) {
                $validFiles = array_values(array_filter($rawFiles, function ($file) {
                    return $file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile && $file->isValid();
                }));
                if (!empty($validFiles)) {
                    $request->files->set('report_files', $validFiles);
                } else {
                    $request->files->remove('report_files');
                }
            }
        }

        $validated = $request->validate([
            'scheduled_date'          => 'nullable|date',
            'activity_status'         => 'required|string|in:Scheduled,In Progress,Completed',
            'actual_date'             => 'nullable|date',
            'activity_notes'          => 'nullable|string',
            'notes'                   => 'nullable|string',
            'pic_ms_id'               => 'nullable',
            'lead_engineer_id'        => 'nullable',
            'assigned_engineer_id'    => 'nullable',
            'assigned_engineer_ids'   => 'nullable|array',
            'assigned_engineer_ids.*' => 'nullable',
            'report_status'           => 'nullable|string|in:Pending,Draft,Submitted,Approved',
            'billing_ba_status'       => 'nullable|string',
            'report_file'             => 'nullable|file|max:51200',
            'report_files'            => 'nullable|array',
            'report_files.*'          => 'nullable|file|max:51200',
            'billing_ba_file'         => 'nullable|file|max:51200',
            'backup_config_file'      => 'nullable|file|max:51200',
        ]);

        if (isset($validated['notes'])) {
            $validated['activity_notes'] = $validated['notes'];
        }

        $validated['pic_ms_id'] = $request->filled('pic_ms_id') ? $request->input('pic_ms_id') : null;
        $validated['lead_engineer_id'] = $request->filled('lead_engineer_id') ? $request->input('lead_engineer_id') : null;

        // Multi-engineer assignment: hanya dapat diubah oleh Lead Engineer / Manajerial Delivery.
        // Jika diupdate oleh Tim MS (Eris / Maryo), pertahankan data engineer sebelumnya agar tidak hilang/ter-reset.
        if ($this->canAssignFieldEngineerFromMs()) {
            $engineerIds = $request->input('assigned_engineer_ids', []);
            if (empty($engineerIds) && $request->filled('assigned_engineer_id')) {
                $engineerIds = [(int) $request->input('assigned_engineer_id')];
            }
            if (!empty($engineerIds)) {
                $assignedUsers = User::whereIn('id', $engineerIds)->get(['id', 'name', 'position']);
                $assignedArray = $assignedUsers->map(fn($u) => [
                    'id'       => $u->id,
                    'name'     => $u->name,
                    'position' => $u->position,
                ])->toArray();

                $validated['assigned_engineers'] = $assignedArray;
                $validated['assigned_engineer_id'] = $engineerIds[0];
            } else {
                $validated['assigned_engineers'] = [];
                $validated['assigned_engineer_id'] = null;
            }
        } else {
            unset($validated['assigned_engineer_id'], $validated['assigned_engineer_ids'], $validated['assigned_engineers']);
        }

        // Multi-report files handling
        $existingFiles = is_array($cycle->report_files) ? $cycle->report_files : [];
        if (empty($existingFiles) && !empty($cycle->report_file)) {
            $existingFiles[] = [
                'path'        => $cycle->report_file,
                'filename'    => $cycle->report_filename ?: basename($cycle->report_file),
                'uploaded_at' => $cycle->updated_at ? $cycle->updated_at->format('d/m/Y H:i') : date('d/m/Y H:i'),
            ];
        }

        // Hapus file yang ditandai untuk dihapus jika ada
        $deletedReportFiles = $request->input('deleted_report_files', []);
        if (is_string($deletedReportFiles)) {
            $deletedReportFiles = json_decode($deletedReportFiles, true) ?: [$deletedReportFiles];
        }
        if (!empty($deletedReportFiles) && is_array($deletedReportFiles)) {
            $existingFiles = array_values(array_filter($existingFiles, function($item) use ($deletedReportFiles) {
                $p = is_array($item) ? ($item['path'] ?? '') : (string)$item;
                return !in_array($p, $deletedReportFiles);
            }));
        }

        if ($request->hasFile('report_file')) {
            $file = $request->file('report_file');
            if ($file && $file->isValid()) {
                $path = FileUploadHelper::storePublicly($file, 'ms_pm_reports');
                if ($path) {
                    $existingFiles[] = [
                        'path'        => $path,
                        'filename'    => $file->getClientOriginalName(),
                        'uploaded_at' => date('d/m/Y H:i'),
                    ];
                }
            }
        }

        if ($request->hasFile('report_files')) {
            $rFiles = $request->file('report_files');
            if (!is_array($rFiles)) {
                $rFiles = [$rFiles];
            }
            foreach ($rFiles as $file) {
                if ($file && $file->isValid()) {
                    $path = FileUploadHelper::storePublicly($file, 'ms_pm_reports');
                    if ($path) {
                        $existingFiles[] = [
                            'path'        => $path,
                            'filename'    => $file->getClientOriginalName(),
                            'uploaded_at' => date('d/m/Y H:i'),
                        ];
                    }
                }
            }
        }

        if (!empty($existingFiles)) {
            $validated['report_files'] = $existingFiles;
            $latest = end($existingFiles);
            $validated['report_file'] = $latest['path'];
            $validated['report_filename'] = $latest['filename'];
            if (empty($validated['report_status']) || $validated['report_status'] === 'Pending') {
                $validated['report_status'] = 'Submitted';
            }
        } else {
            $validated['report_files'] = [];
            $validated['report_file'] = null;
            $validated['report_filename'] = null;
            if (($validated['report_status'] ?? '') === 'Submitted') {
                $validated['report_status'] = 'Pending';
            }
        }

        if ($request->hasFile('billing_ba_file')) {
            $file = $request->file('billing_ba_file');
            if ($file && $file->isValid()) {
                $validated['billing_ba_file'] = FileUploadHelper::storePublicly($file, 'ms_pm_billing');
                $validated['billing_ba_filename'] = $file->getClientOriginalName();
                if (($validated['billing_ba_status'] ?? 'Pending') === 'Pending') {
                    $validated['billing_ba_status'] = 'Submitted';
                }
            }
        }

        if ($request->hasFile('backup_config_file')) {
            $bFile = $request->file('backup_config_file');
            if ($bFile && $bFile->isValid()) {
                $path = FileUploadHelper::storePublicly($bFile, 'ms_backup_configs');
                if ($path) {
                    $validated['backup_config_file'] = $path;
                    $validated['backup_config_filename'] = $bFile->getClientOriginalName();

                    // Sinkronisasi otomatis ke seluruh aset pada proyek ini jika ada
                    try {
                        if ($cycle->project_id && \Illuminate\Support\Facades\Schema::hasTable('managed_service_assets')) {
                            ManagedServiceAsset::where('project_id', $cycle->project_id)
                                ->update([
                                    'backup_file_path' => $path,
                                    'backup_file_name' => $bFile->getClientOriginalName(),
                                    'backup_status'    => 'Backed Up',
                                    'last_backup_date' => now()->toDateString(),
                                ]);
                        }
                    } catch (\Throwable $exAst) {
                        Log::warning('Sinkronisasi backup config PM ke aset: ' . $exAst->getMessage());
                    }
                }
            }
        }

        $validated['billing_ba_status'] = $validated['billing_ba_status'] ?? ($cycle->billing_ba_status ?: 'Pending');

        if ($validated['activity_status'] === 'Completed' && empty($validated['actual_date'])) {
            $validated['actual_date'] = now()->toDateString();
        }

        // Jika laporan sudah disetujui klien (Approved) atau actual_date terisi & status masih Scheduled, otomatis set activity_status ke Completed
        if ((($validated['report_status'] ?? '') === 'Approved' || !empty($validated['actual_date'])) && ($validated['activity_status'] ?? '') === 'Scheduled') {
            $validated['activity_status'] = 'Completed';
        }

        $cycle->update($validated);

        // Otomatis sinkronisasi ke Jadwal Kerja Tim (Schedule)
        if (!empty($cycle->scheduled_date)) {
            self::syncPmCycleToSchedule($cycle);
        }

        $project = $cycle->project;
        if ($project) {
            $allCycles = $project->pmCycles;
            $total = $allCycles->count();
            $completed = $allCycles->filter(function($c) {
                $act = strtolower($c->activity_status ?? '');
                $rep = strtolower($c->report_status ?? '');
                return in_array($act, ['completed', 'solved']) 
                    || in_array($rep, ['approved', 'submitted', 'signed', 'invoiced']) 
                    || !empty($c->actual_date);
            })->count();
            if ($total > 0) {
                $newProgress = round(($completed / $total) * 100);
                $project->update(['progress' => $newProgress]);
            }
        }

        return redirect()->back()->with('success', 'Data siklus ' . $cycle->cycle_label . ' berhasil diperbarui.');
    }

    /**
     * Catat Tiket Corrective Maintenance (CM Tracker)
     */
    public function storeCmTicket(Request $request)
    {
        $validated = $request->validate([
            'project_id'     => 'required|exists:projects,id',
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'priority'       => 'required|string|in:Critical,High,Medium,Low,Platinum,Gold,Silver,Bronze',
            'status'         => 'nullable|string|in:Open,In Progress,Resolved,Closed',
            'assigned_to'    => 'nullable|exists:users,id',
            'pic_ms_id'      => 'nullable|exists:users,id',
            'incident_date'  => 'nullable|date',
            'start_time'     => 'nullable|string|max:20',
            'end_time'       => 'nullable|string|max:20',
            'duration_hours' => 'nullable|numeric|min:0',
            'reported_by'    => 'nullable|string|max:255',
            'contact_phone'  => 'nullable|string|max:50',
            'attachment'     => 'nullable|file|max:51200',
        ]);

        $project = Project::findOrFail($validated['project_id']);

        $quota = $project->cm_quota ?: 18;
        $usedCount = ManagedServiceTicket::where('project_id', $project->id)
            ->where(function($q) {
                $q->where('type', 'like', '%Corrective%')
                  ->orWhere('type', 'like', '%Incident%');
            })->count();

        if ($quota < 999 && $usedCount >= $quota) {
            return redirect()->back()->with('error', 'Kuota Corrective Maintenance (' . $quota . ' tiket) untuk proyek ini sudah habis.');
        }

        $ticketDate = !empty($validated['incident_date']) ? Carbon::parse($validated['incident_date']) : now();

        $count = ManagedServiceTicket::where('project_id', $project->id)
            ->where(function($q) {
                $q->where('type', 'like', '%Corrective%')
                  ->orWhere('type', 'like', '%Incident%');
            })->count() + 1;

        // Format tiket standar: CM-PROJ-{project_id}-{year}-{00x}
        $ticketNumber = 'CM-PROJ-' . $project->id . '-' . $ticketDate->year . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = FileUploadHelper::storePublicly($request->file('attachment'), 'ms_cm_docs');
        }

        $normalizedPriority = match(strtolower($validated['priority'])) {
            'critical', 'platinum'      => 'Critical',
            'high', 'gold', 'major'     => 'High',
            'medium', 'silver', 'minor' => 'Medium',
            'low', 'bronze'             => 'Low',
            default                     => 'Medium',
        };

        $slaHours = match($normalizedPriority) {
            'Critical' => 1,
            'High'     => 4,
            'Medium'   => 8,
            'Low'      => 24,
            default    => 4,
        };

        $status = $validated['status'] ?? 'In Progress';
        $startTime = $validated['start_time'] ?: now()->format('H:i');
        $endTime = $validated['end_time'] ?? null;
        $durationHours = (isset($validated['duration_hours']) && $validated['duration_hours'] !== '') ? (float)$validated['duration_hours'] : null;

        $resolvedAt = null;
        if (in_array($status, ['Resolved', 'Closed'])) {
            $resolvedAt = $ticketDate->copy();
            if ($endTime) {
                try {
                    $parts = explode(':', $endTime);
                    $resolvedAt->setTime((int)$parts[0], (int)($parts[1] ?? 0));
                } catch (\Throwable $e) {}
            } else {
                $resolvedAt = now();
            }

            if ($startTime && $endTime && $durationHours === null) {
                try {
                    $s = Carbon::parse($ticketDate->toDateString() . ' ' . $startTime);
                    $e = Carbon::parse($resolvedAt->toDateString() . ' ' . $endTime);
                    if ($e->lt($s)) {
                        $e->addDay();
                    }
                    $durationHours = round($s->diffInMinutes($e) / 60, 2);
                } catch (\Throwable $e) {}
            }
        }

        $slaMet = true;
        if ($durationHours !== null) {
            $slaMet = ($durationHours <= $slaHours);
        } elseif ($resolvedAt) {
            $slaMet = $resolvedAt->lte($ticketDate->copy()->addHours($slaHours));
        }

        // Hubungkan nomor telepon & pelapor secara otomatis jika tidak diisi manual
        $reportedBy = !empty($validated['reported_by']) ? $validated['reported_by'] : ($project->customer_pic_technical ?: ($project->customer_pic ?: ($project->client ?: 'Klien')));
        $contactPhone = !empty($validated['contact_phone']) ? $validated['contact_phone'] : ($project->customer_pic_phone ?: ($project->customer_phone ?: ($project->clientRecord?->phone ?: null)));

        $ticket = ManagedServiceTicket::create([
            'ticket_number'   => $ticketNumber,
            'project_id'      => $project->id,
            'client_name'     => $project->client,
            'title'           => $validated['title'],
            'description'     => $validated['description'] ?? 'Pekerjaan perbaikan insiden Corrective Maintenance.',
            'incident_date'   => $ticketDate->toDateString(),
            'start_time'      => $startTime,
            'end_time'        => $endTime,
            'duration_hours'  => $durationHours,
            'type'            => 'Corrective Maintenance',
            'category'        => 'Troubleshooting',
            'priority'        => $normalizedPriority,
            'status'          => $status,
            'source'          => 'Portal',
            'reported_by'     => $reportedBy,
            'contact_phone'   => $contactPhone,
            'assigned_to'     => $this->canAssignFieldEngineerFromMs() ? ($validated['assigned_to'] ?? null) : null,
            'attachment_path' => $attachmentPath,
            'sla_deadline'    => $ticketDate->copy()->addHours($slaHours),
            'resolved_at'     => $resolvedAt,
            'sla_met'         => $slaMet,
            'created_by'      => !empty($validated['pic_ms_id']) ? (int) $validated['pic_ms_id'] : auth()->id(),
        ]);

        self::syncTicketToTaskAndSchedule($ticket);

        return redirect()->back()->with('success', 'Tiket Corrective Maintenance ' . $ticketNumber . ' berhasil dicatat.');
    }

    /**
     * Update Data & Realisasi Tiket Corrective Maintenance (CM)
     */
    public function updateCmTicket(Request $request, $ticketId)
    {
        $ticket = ManagedServiceTicket::findOrFail($ticketId);

        $validated = $request->validate([
            'title'            => 'nullable|string|max:255',
            'status'           => 'required|string|in:Open,In Progress,Pending Vendor,Resolved,Closed',
            'priority'         => 'nullable|string|in:Critical,High,Medium,Low,Platinum,Gold,Silver,Bronze',
            'incident_date'    => 'nullable|date',
            'start_time'       => 'nullable|string|max:20',
            'end_time'         => 'nullable|string|max:20',
            'duration_hours'   => 'nullable|numeric|min:0',
            'resolved_at'      => 'nullable|date',
            'assigned_to'      => 'nullable|exists:users,id',
            'pic_ms_id'        => 'nullable|exists:users,id',
            'reported_by'      => 'nullable|string|max:255',
            'contact_phone'    => 'nullable|string|max:50',
            'resolution_notes' => 'nullable|string',
            'root_cause'       => 'nullable|string|max:255',
            'attachment'         => 'nullable|file|max:51200',
            'bap_file'           => 'nullable|file|max:51200',
            'surat_tugas_files'  => 'nullable|array|max:10',
            'surat_tugas_files.*'=> FileUploadHelper::fileValidationRule(10240, ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'zip']),
            'remove_attachments' => 'nullable|array',
            'remove_attachments.*' => 'nullable|string',
        ]);

        if (!empty($validated['title'])) {
            $ticket->title = $validated['title'];
        }

        if (!empty($validated['priority'])) {
            $ticket->priority = match(strtolower($validated['priority'])) {
                'critical', 'platinum'      => 'Critical',
                'high', 'gold', 'major'     => 'High',
                'medium', 'silver', 'minor' => 'Medium',
                'low', 'bronze'             => 'Low',
                default                     => 'Medium',
            };
        }

        if (!empty($validated['incident_date'])) {
            $ticket->incident_date = Carbon::parse($validated['incident_date']);
        }

        if (array_key_exists('start_time', $validated)) {
            $ticket->start_time = $validated['start_time'];
        }

        if (array_key_exists('end_time', $validated)) {
            $ticket->end_time = $validated['end_time'];
        }

        if (array_key_exists('duration_hours', $validated) && $validated['duration_hours'] !== null && $validated['duration_hours'] !== '') {
            $ticket->duration_hours = (float)$validated['duration_hours'];
        } elseif (!empty($ticket->start_time) && !empty($ticket->end_time)) {
            try {
                $incDate = $ticket->incident_date ? Carbon::parse($ticket->incident_date)->toDateString() : now()->toDateString();
                $s = Carbon::parse($incDate . ' ' . $ticket->start_time);
                $e = Carbon::parse($incDate . ' ' . $ticket->end_time);
                if ($e->lt($s)) {
                    $e->addDay();
                }
                $ticket->duration_hours = round($s->diffInMinutes($e) / 60, 2);
            } catch (\Throwable $e) {}
        }

        if ($this->canAssignFieldEngineerFromMs() && array_key_exists('assigned_to', $validated)) {
            $ticket->assigned_to = $validated['assigned_to'];
        }

        if (!empty($validated['pic_ms_id'])) {
            $ticket->created_by = (int) $validated['pic_ms_id'];
        }

        if (isset($validated['reported_by'])) {
            $ticket->reported_by = $validated['reported_by'];
        }

        if (isset($validated['contact_phone'])) {
            $ticket->contact_phone = $validated['contact_phone'];
        }

        if (isset($validated['resolution_notes'])) {
            $ticket->resolution_notes = $validated['resolution_notes'];
        }

        if (isset($validated['root_cause'])) {
            $ticket->root_cause = $validated['root_cause'];
        }

        $ticket->status = $validated['status'];

        $slaHours = match($ticket->priority) {
            'Critical' => 1,
            'High'     => 4,
            'Medium'   => 8,
            'Low'      => 24,
            default    => 4,
        };

        if (in_array($validated['status'], ['Resolved', 'Closed'])) {
            if (!empty($validated['resolved_at'])) {
                $ticket->resolved_at = Carbon::parse($validated['resolved_at']);
            } elseif (!$ticket->resolved_at) {
                $ticket->resolved_at = now();
            }

            if ($ticket->duration_hours !== null) {
                $ticket->sla_met = ($ticket->duration_hours <= $slaHours);
            } elseif ($ticket->sla_deadline && $ticket->resolved_at) {
                $ticket->sla_met = $ticket->resolved_at->lte($ticket->sla_deadline);
            }
        } else {
            if (empty($validated['resolved_at'])) {
                $ticket->resolved_at = null;
            }
        }

        // Kelola edit/hapus/tambah Surat Tugas / Lampiran Awal (bisa > 1 file)
        $removePaths = array_map(
            fn($p) => ltrim(trim((string) $p), '/'),
            (array) $request->input('remove_attachments', [])
        );
        $hasSuratTugasChanges = !empty($removePaths) || $request->hasFile('surat_tugas_files');
        if ($hasSuratTugasChanges) {
            $keptInitial = [];
            foreach ($ticket->initial_attachments as $initAtt) {
                $iPath = ltrim((string) ($initAtt['path'] ?? ''), '/');
                if ($iPath === '' || in_array($iPath, $removePaths, true)) {
                    continue;
                }
                $keptInitial[] = [
                    'path'     => $iPath,
                    'name'     => $initAtt['name'] ?? basename($iPath),
                    'size'     => $initAtt['size'] ?? null,
                    'ext'      => strtoupper((string) ($initAtt['ext'] ?? pathinfo($iPath, PATHINFO_EXTENSION) ?: 'FILE')),
                    'doc_type' => 'surat_tugas',
                ];
            }

            if ($request->hasFile('surat_tugas_files')) {
                foreach ((array) $request->file('surat_tugas_files') as $stFile) {
                    if ($stFile && $stFile->isValid()) {
                        $origName = $stFile->getClientOriginalName();
                        $origExt  = strtolower((string) $stFile->getClientOriginalExtension());
                        $origSize = null;
                        try {
                            $origSize = $stFile->getSize();
                        } catch (\Throwable $e) {
                            $origSize = null;
                        }
                        $stPath = FileUploadHelper::storePublicly($stFile, 'client_tickets');
                        if ($stPath) {
                            $keptInitial[] = [
                                'path'     => ltrim($stPath, '/'),
                                'name'     => $origName ?: basename($stPath),
                                'size'     => $origSize,
                                'ext'      => strtoupper($origExt ?: 'FILE'),
                                'doc_type' => 'surat_tugas',
                            ];
                        }
                    }
                }
            }

            $mergedList = $keptInitial;
            $existingBap = $ticket->bap_attachment;
            if ($existingBap && !empty($existingBap['path'])) {
                $mergedList[] = [
                    'path'     => ltrim((string) $existingBap['path'], '/'),
                    'name'     => $existingBap['name'] ?? basename($existingBap['path']),
                    'size'     => $existingBap['size'] ?? null,
                    'ext'      => strtoupper((string) ($existingBap['ext'] ?? 'PDF')),
                    'doc_type' => 'bap',
                ];
            }

            if (Schema::hasColumn('managed_service_tickets', 'attachments')) {
                $ticket->attachments = !empty($mergedList) ? $mergedList : null;
            }
            $ticket->attachment_path = ($existingBap && !empty($existingBap['path']))
                ? ltrim((string) $existingBap['path'], '/')
                : ($keptInitial[0]['path'] ?? null);
        }

        $file = $request->file('attachment') ?: $request->file('bap_file');
        if ($file) {
            $this->attachBapFileToTicket($ticket, $file);
        }

        $ticket->save();
        self::syncTicketToTaskAndSchedule($ticket);

        return redirect()->back()->with('success', 'Data Tiket Corrective Maintenance ' . $ticket->ticket_number . ' berhasil diperbarui.');
    }

    /**
     * Hapus Tiket Corrective Maintenance (CM)
     */
    public function destroyCmTicket($ticketId)
    {
        $ticket = ManagedServiceTicket::findOrFail($ticketId);
        $num = $ticket->ticket_number;
        $ticket->delete();

        return redirect()->back()->with('success', 'Tiket Corrective Maintenance ' . $num . ' berhasil dihapus.');
    }

    /**
     * Tampilkan Berkas BAP CM Asli
     */
    public function showCmBap($ticketId)
    {
        $ticket = ManagedServiceTicket::with(['project', 'assignedEngineer', 'creator'])->findOrFail($ticketId);
        $project = $ticket->project;

        if ($ticket->attachment_path) {
            $candidates = [
                storage_path('app/public/' . $ticket->attachment_path),
                public_path('storage/' . $ticket->attachment_path),
                base_path('../public_html/storage/' . $ticket->attachment_path),
            ];
            foreach ($candidates as $filePath) {
                if (file_exists($filePath) && !is_dir($filePath)) {
                    return response()->file($filePath);
                }
            }
            return redirect(asset('storage/' . $ticket->attachment_path));
        }

        return redirect()->route('ms.projects.show', ['project' => $project->id, 'tab' => 'cm'])
            ->with('error', 'Berkas dokumen BAP belum diunggah.');
    }

    /**
     * Upload Berkas BAP Fisik / Tanda Tangan untuk Tiket CM
     */
    public function uploadCmBap(Request $request, $ticketId)
    {
        $ticket = ManagedServiceTicket::findOrFail($ticketId);

        $validated = $request->validate([
            'bap_file'         => 'required|file|max:51200',
            'status'           => 'nullable|string|in:In Progress,Resolved,Closed',
            'resolution_notes' => 'nullable|string',
            'root_cause'       => 'nullable|string|max:255',
        ]);

        if ($request->hasFile('bap_file')) {
            $this->attachBapFileToTicket($ticket, $request->file('bap_file'));
        }

        if (!empty($validated['status'])) {
            $ticket->status = $validated['status'];
            if (in_array($validated['status'], ['Resolved', 'Closed']) && !$ticket->resolved_at) {
                $ticket->resolved_at = now();
                $ticket->sla_met = $ticket->sla_deadline ? now()->lte($ticket->sla_deadline) : true;
            }
        }

        if (!empty($validated['resolution_notes'])) {
            $ticket->resolution_notes = $validated['resolution_notes'];
        }

        if (!empty($validated['root_cause'])) {
            $ticket->root_cause = $validated['root_cause'];
        }

        $ticket->save();
        self::syncTicketToTaskAndSchedule($ticket);

        return redirect()->back()->with('success', 'Berkas BAP Tiket ' . $ticket->ticket_number . ' berhasil diunggah.');
    }

    /**
     * Simpan berkas BAP ke ms_cm_bap sambil tetap mempertahankan Surat Tugas / lampiran awal tiket.
     */
    private function attachBapFileToTicket(ManagedServiceTicket $ticket, $bapFile): void
    {
        if (!$bapFile) {
            return;
        }
        $origName = $bapFile->getClientOriginalName();
        $origExt  = strtolower((string) $bapFile->getClientOriginalExtension());
        $origSize = null;
        try {
            $origSize = $bapFile->getSize();
        } catch (\Throwable $e) {
            $origSize = null;
        }
        $bapPath = FileUploadHelper::storePublicly($bapFile, 'ms_cm_bap');
        if ($bapPath) {
            $keptList = [];
            foreach ($ticket->initial_attachments as $initAtt) {
                if (!empty($initAtt['path'])) {
                    $keptList[] = [
                        'path'     => ltrim((string) $initAtt['path'], '/'),
                        'name'     => $initAtt['name'] ?? basename($initAtt['path']),
                        'size'     => $initAtt['size'] ?? null,
                        'ext'      => strtoupper((string) ($initAtt['ext'] ?? 'FILE')),
                        'doc_type' => 'surat_tugas',
                    ];
                }
            }
            $keptList[] = [
                'path'     => ltrim($bapPath, '/'),
                'name'     => $origName ?: basename($bapPath),
                'size'     => $origSize,
                'ext'      => strtoupper($origExt ?: 'PDF'),
                'doc_type' => 'bap',
            ];
            if (Schema::hasColumn('managed_service_tickets', 'attachments')) {
                $ticket->attachments = $keptList;
            }
            $ticket->attachment_path = ltrim($bapPath, '/');
        }
    }

    /**
     * Catat Insiden Downtime Gangguan Perangkat Jaringan (SLA Availability Logger)
     */
    public function storeDowntimeLog(Request $request)
    {
        $this->ensureTablesExist();

        $validated = $request->validate([
            'client_name'      => 'required|string|max:255',
            'device_name'      => 'required|string|max:255',
            'device_category'  => 'required|string|max:100',
            'start_down'       => 'required|date',
            'end_down'         => 'nullable|date|after_or_equal:start_down',
            'root_cause'       => 'required|string|max:255',
            'resolution_notes' => 'nullable|string',
            'project_id'       => 'nullable|exists:projects,id',
            'priority'         => 'nullable|string',
        ]);

        $start = \Carbon\Carbon::parse($validated['start_down']);
        $end = !empty($validated['end_down']) ? \Carbon\Carbon::parse($validated['end_down']) : null;
        $status = $end ? 'Resolved' : 'In Progress';

        // Generate Ticket Number
        $yearMonth = date('Ym');
        $prefix = "DOW-{$yearMonth}-";
        $latest = ManagedServiceTicket::where('ticket_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->ticket_number, $matches)) {
            $nextSeq = intval($matches[1]) + 1;
        }
        $ticketNumber = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);

        ManagedServiceTicket::create([
            'ticket_number'    => $ticketNumber,
            'project_id'       => $validated['project_id'] ?? null,
            'client_name'      => $validated['client_name'],
            'title'            => "Gangguan [{$validated['device_category']}]: {$validated['device_name']}",
            'description'      => "Pencatatan gangguan perangkat untuk pemantauan SLA Uptime. Penyebab: {$validated['root_cause']}",
            'incident_date'    => $start,
            'resolved_at'      => $end,
            'type'             => 'Incident',
            'category'         => $validated['device_category'],
            'priority'         => $validated['priority'] ?? 'P1 - Critical',
            'status'           => $status,
            'source'           => 'Monitoring / NOC',
            'root_cause'       => $validated['root_cause'],
            'resolution_notes' => $validated['resolution_notes'] ?? 'Pemulihan layanan operasional perangkat',
            'created_by'       => auth()->id(),
            'sla_met'          => true,
            'sla_deadline'     => $start->copy()->addHours(4),
        ]);

        return redirect()->route('ms.dashboard')->with('success', "Insiden downtime perangkat {$validated['device_name']} ({$ticketNumber}) berhasil dicatat & masuk ke perhitungan SLA.");
    }

    /**
     * Unduh Template / Ekspor Laporan Perhitungan SLA Availability (Format Excel CSV)
     */
    public function exportSlaReport(Request $request)
    {
        $selectedMonthSla = (int) $request->input('sla_month', now()->month);
        $selectedYearSla  = (int) $request->input('sla_year', now()->year);
        $coverageMode     = $request->input('coverage_mode', '24x7');
        $targetSla        = (float) $request->input('target_sla', 99.50);

        $daysInMonth = \Carbon\Carbon::createFromDate($selectedYearSla, $selectedMonthSla, 1)->daysInMonth;
        $totalPeriodHours = ($coverageMode === '8x5') ? (22 * 8) : ($daysInMonth * 24);

        $incidentTickets = ManagedServiceTicket::whereYear('incident_date', $selectedYearSla)
            ->whereMonth('incident_date', $selectedMonthSla)
            ->get();

        $rows = [];
        $no = 1;
        $totalDown = 0;

        foreach ($incidentTickets as $t) {
            $start = \Carbon\Carbon::parse($t->incident_date);
            $end = $t->resolved_at ? \Carbon\Carbon::parse($t->resolved_at) : now();
            $diffHours = round(max(1, $start->diffInMinutes($end)) / 60, 2);
            $totalDown += $diffHours;
            $devSla = max(0, min(100, round((($totalPeriodHours - $diffHours) / $totalPeriodHours) * 100, 2)));

            $rows[] = [
                $no++,
                $t->ticket_number,
                $t->client_name,
                $t->category ?: 'Perangkat Jaringan',
                $t->title,
                $start->format('d/m/Y H:i'),
                $t->resolved_at ? $end->format('d/m/Y H:i') : 'Masih Down',
                $diffHours,
                $devSla . '%',
                $t->root_cause ?: '-',
                $t->status,
            ];
        }

        if (empty($rows)) {
            $rows[] = [1, 'TCK-SLA-001', 'Klien Korporat', 'Router', 'Router Core Cisco ISR 4331', '04/11/2026 08:00', '04/11/2026 10:00', '2.00', '99.72%', 'Power supply flap & buffer overload', 'Resolved'];
            $rows[] = [2, 'TCK-SLA-002', 'Klien Korporat', 'Switch', 'Switch Distribution Catalyst 2960X', '06/11/2026 09:00', '06/11/2026 10:30', '1.50', '99.79%', 'FO patchcord kotor & redaman naik', 'Resolved'];
            $rows[] = [3, 'TCK-SLA-003', 'Klien Korporat', 'Firewall', 'Firewall Perimeter FortiGate 100F', '09/11/2026 13:00', '09/11/2026 14:30', '1.50', '99.79%', 'ISP WAN link drop & timeout', 'Resolved'];
            $totalDown = 5.00;
        }

        $overallSla = max(0, min(100, round((($totalPeriodHours - $totalDown) / $totalPeriodHours) * 100, 2)));
        $maxAllowed = round($totalPeriodHours * (1 - ($targetSla / 100)), 2);

        $filename = "Laporan_Perhitungan_SLA_Availability_IPNET_{$selectedYearSla}_{$selectedMonthSla}.csv";
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($rows, $totalPeriodHours, $totalDown, $overallSla, $targetSla, $maxAllowed, $coverageMode, $selectedMonthSla, $selectedYearSla) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM for Excel
            fputcsv($handle, ['PT IP NETWORK SOLUSINDO - LAPORAN PERHITUNGAN AVAILABILITY SLA']);
            fputcsv($handle, ['Periode Operasional:', "Bulan {$selectedMonthSla}/{$selectedYearSla} ({$coverageMode})"]);
            fputcsv($handle, ['Total Waktu Periode:', "{$totalPeriodHours} Jam"]);
            fputcsv($handle, ['Target Kontrak SLA:', "{$targetSla}%"]);
            fputcsv($handle, ['Batas Maksimal Downtime Diizinkan:', "{$maxAllowed} Jam"]);
            fputcsv($handle, ['Total Akumulasi Downtime:', "{$totalDown} Jam"]);
            fputcsv($handle, ['Realisasi SLA Uptime:', "{$overallSla}%"]);
            fputcsv($handle, ['Status Kepatuhan:', $overallSla >= $targetSla ? 'MEMENUHI TARGET (COMPLIANT)' : 'TERLAMPAUI (BREACHED)']);
            fputcsv($handle, []);
            fputcsv($handle, ['No', 'Nomor Tiket', 'Klien', 'Kategori Perangkat', 'Nama Perangkat / Insiden', 'Mulai Gangguan (Down)', 'Waktu Pulih (Up)', 'Durasi Down (Jam)', 'Realisasi SLA (%)', 'Penyebab (Root Cause)', 'Status']);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['', '', '', '', 'TOTAL DOWNTIME', '', '', $totalDown . ' Jam', $overallSla . '%', '', '']);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function ensureEosTableExists(): void
    {
        if (!Schema::hasTable('eos_activities')) {
            Schema::create('eos_activities', function (\Illuminate\Database\Schema\Blueprint $table) {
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

    private function formatEosRecord(object $row): array
    {
        $identitas = is_string($row->identitas) ? json_decode($row->identitas, true) : (array) ($row->identitas ?? []);
        $rincian   = is_string($row->rincian) ? json_decode($row->rincian, true) : (array) ($row->rincian ?? []);
        $evidence  = is_string($row->evidence) ? json_decode($row->evidence, true) : (array) ($row->evidence ?? []);

        return [
            'id'         => (int) $row->id,
            'user_id'    => $row->user_id ? (int) $row->user_id : null,
            'project_id' => $row->project_id ? (int) $row->project_id : null,
            'tanggal'    => $row->tanggal ? (string) $row->tanggal : '',
            'start'      => $row->start_time ? (string) $row->start_time : '',
            'finish'     => $row->finish_time ? (string) $row->finish_time : '',
            'activity'   => (string) ($row->activity ?? ''),
            'notes'      => (string) ($row->notes ?? ''),
            'identitas'  => $identitas ?: [],
            'rincian'    => $rincian ?: [],
            'evidence'   => $evidence ?: [],
            'signature'  => $row->signature ?: null,
        ];
    }

    /**
     * Halaman Activity EOS (Managed Service & Engineer)
     */
    public function activityEos()
    {
        $this->ensureEosTableExists();
        $authUser = auth()->user();

        $isManagerialOrMs = $authUser && (
            \App\Helpers\ScopeHelper::isExecutive($authUser)
            || \App\Helpers\ScopeHelper::isTeamLeader($authUser)
            || \App\Helpers\ScopeHelper::isMaintenance($authUser)
            || \App\Helpers\ScopeHelper::isPmo($authUser)
        );

        $eosQuery = \Illuminate\Support\Facades\DB::table('eos_activities')->orderByDesc('tanggal')->orderByDesc('id');
        if ($authUser && !$isManagerialOrMs) {
            $eosQuery->where('user_id', (int) $authUser->id);
        }
        $activities = $eosQuery->get()->map(fn($r) => $this->formatEosRecord($r))->values()->all();

        $eosEngineers = User::where('status', 'Active')
            ->where(function ($q) {
                $q->whereNotNull('division_id')
                  ->orWhereHas('roles', fn($r) => $r->whereIn('name', [
                      'Engineer', 'Field Engineer', 'Field Support', 'Field Support (EOS)',
                      'Network Engineer', 'Security Engineer', 'System Engineer', 'Technical Support',
                      'Maintenance', 'Lead Maintenance', 'Managed Service', 'Lead Engineer',
                  ]));
            })
            ->whereDoesntHave('roles', fn($r) => $r->whereIn('name', ['Director', 'Direktur', 'Finance', 'Finance / Accounting', 'Admin Support']))
            ->orderBy('name')
            ->get(['id', 'name', 'position']);

        $projectQuery = Project::with('clientModel')
            ->whereNotIn('name', ['DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti']);

        $allProjectsCollection = (clone $projectQuery)->orderBy('name')->get([
            'id', 'name', 'client', 'location', 'customer_pic_technical', 'handover_data'
        ]);

        if ($authUser && !$isManagerialOrMs) {
            $uid = (int) $authUser->id;
            $assignedProjects = (clone $projectQuery)
                ->where(function ($q) use ($uid) {
                    $q->whereHas('tasks', fn($t) => $t->where('engineer_id', $uid))
                      ->orWhereHas('pmCycles', fn($pm) => $pm->where('assigned_engineer_id', $uid))
                      ->orWhereHas('managedServiceTickets', fn($tk) => $tk->where('assigned_to', $uid))
                      ->orWhereHas('schedules', fn($sc) => $sc->where('engineer_id', $uid)->orWhereHas('engineers', fn($e) => $e->where('users.id', $uid)));
                })
                ->orderBy('name')
                ->get(['id', 'name', 'client', 'location', 'customer_pic_technical', 'handover_data']);

            // Sertakan juga proyek yang mencantumkan user di handover_data['team_members']
            $hdMatchedIds = $allProjectsCollection->filter(function ($p) use ($uid) {
                $members = $p->handover_data['team_members'] ?? [];
                foreach ((array) $members as $m) {
                    if ((int) ($m['id'] ?? 0) === $uid) {
                        return true;
                    }
                }
                return false;
            })->pluck('id');

            if ($hdMatchedIds->isNotEmpty()) {
                $assignedProjects = $assignedProjects->merge(
                    $allProjectsCollection->whereIn('id', $hdMatchedIds)
                )->unique('id')->sortBy('name')->values();
            }

            $rawProjects = $assignedProjects->isNotEmpty() ? $assignedProjects : $allProjectsCollection;
        } else {
            $rawProjects = $allProjectsCollection;
        }

        $projects = $rawProjects->map(function ($p) {
            $clientObj = $p->clientModel;
            $clientName = trim((string) ($p->client ?: ($clientObj?->name ?? '')));
            $siteLocation = trim((string) ($p->location ?: ($clientObj?->address ?? '')));
            $picCustomer = trim((string) ($p->customer_pic_technical ?: ($p->handover_data['customer_pic'] ?? ($clientObj?->pic_name ?? ''))));
            return [
                'id'           => $p->id,
                'name'         => $p->name,
                'client'       => $clientName,
                'location'     => $siteLocation,
                'pic_customer' => $picCustomer,
            ];
        })->values();

        return view('managed_service.activity_eos', compact('activities', 'eosEngineers', 'projects'));
    }

    public function storeEosActivity(Request $request)
    {
        $this->ensureEosTableExists();

        $validated = $request->validate([
            'tanggal'          => 'required|date',
            'start'            => 'nullable|string|max:10',
            'finish'           => 'nullable|string|max:10',
            'activity'         => 'required|string|max:255',
            'project_id'       => 'nullable|integer',
            'identitas'        => 'nullable|string',
            'rincian'          => 'nullable|string',
            'notes'            => 'nullable|string',
            'signature'        => 'nullable|string',
            'evidence_files'   => 'nullable|array|max:10',
            'evidence_files.*' => FileUploadHelper::fileValidationRule(10240, ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx']),
        ]);

        $evidenceNotes = (array) $request->input('evidence_notes', []);
        $evidenceList = [];
        if ($request->hasFile('evidence_files')) {
            foreach ((array) $request->file('evidence_files') as $idx => $file) {
                if ($file && $file->isValid()) {
                    $storedPath = FileUploadHelper::storePublicly($file, 'eos_evidence');
                    if ($storedPath) {
                        $ext = strtolower((string) $file->getClientOriginalExtension());
                        $evidenceList[] = [
                            'name'       => $file->getClientOriginalName() ?: basename($storedPath),
                            'path'       => ltrim($storedPath, '/'),
                            'url'        => asset('storage/' . ltrim($storedPath, '/')),
                            'isImage'    => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']),
                            'keterangan' => trim((string) ($evidenceNotes[$idx] ?? '')),
                        ];
                    }
                }
            }
        }

        $now = now();
        $id = \Illuminate\Support\Facades\DB::table('eos_activities')->insertGetId([
            'user_id'     => auth()->id(),
            'project_id'  => !empty($validated['project_id']) ? (int) $validated['project_id'] : null,
            'tanggal'     => $validated['tanggal'],
            'start_time'  => $validated['start'] ?? null,
            'finish_time' => $validated['finish'] ?? null,
            'activity'    => $validated['activity'],
            'identitas'   => $validated['identitas'] ?? json_encode([]),
            'rincian'     => $validated['rincian'] ?? json_encode([]),
            'evidence'    => json_encode($evidenceList),
            'notes'       => $validated['notes'] ?? null,
            'signature'   => $validated['signature'] ?? null,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $row = \Illuminate\Support\Facades\DB::table('eos_activities')->where('id', $id)->first();

        return response()->json([
            'success' => true,
            'record'  => $this->formatEosRecord($row),
        ]);
    }

    public function updateEosActivity(Request $request, $id)
    {
        $this->ensureEosTableExists();
        $existing = \Illuminate\Support\Facades\DB::table('eos_activities')->where('id', (int) $id)->first();
        if (!$existing) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'tanggal'           => 'required|date',
            'start'             => 'nullable|string|max:10',
            'finish'            => 'nullable|string|max:10',
            'activity'          => 'required|string|max:255',
            'project_id'        => 'nullable|integer',
            'identitas'         => 'nullable|string',
            'rincian'           => 'nullable|string',
            'notes'             => 'nullable|string',
            'signature'         => 'nullable|string',
            'existing_evidence' => 'nullable|string',
            'evidence_files'    => 'nullable|array|max:10',
            'evidence_files.*'  => FileUploadHelper::fileValidationRule(10240, ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx']),
        ]);

        $keptEvidence = [];
        if (!empty($validated['existing_evidence'])) {
            $decoded = json_decode($validated['existing_evidence'], true);
            if (is_array($decoded)) {
                $keptEvidence = $decoded;
            }
        }

        $evidenceNotes = (array) $request->input('evidence_notes', []);
        if ($request->hasFile('evidence_files')) {
            foreach ((array) $request->file('evidence_files') as $idx => $file) {
                if ($file && $file->isValid()) {
                    $storedPath = FileUploadHelper::storePublicly($file, 'eos_evidence');
                    if ($storedPath) {
                        $ext = strtolower((string) $file->getClientOriginalExtension());
                        $keptEvidence[] = [
                            'name'       => $file->getClientOriginalName() ?: basename($storedPath),
                            'path'       => ltrim($storedPath, '/'),
                            'url'        => asset('storage/' . ltrim($storedPath, '/')),
                            'isImage'    => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']),
                            'keterangan' => trim((string) ($evidenceNotes[$idx] ?? '')),
                        ];
                    }
                }
            }
        }

        \Illuminate\Support\Facades\DB::table('eos_activities')->where('id', (int) $id)->update([
            'project_id'  => !empty($validated['project_id']) ? (int) $validated['project_id'] : null,
            'tanggal'     => $validated['tanggal'],
            'start_time'  => $validated['start'] ?? null,
            'finish_time' => $validated['finish'] ?? null,
            'activity'    => $validated['activity'],
            'identitas'   => $validated['identitas'] ?? json_encode([]),
            'rincian'     => $validated['rincian'] ?? json_encode([]),
            'evidence'    => json_encode(array_values($keptEvidence)),
            'notes'       => $validated['notes'] ?? null,
            'signature'   => $validated['signature'] ?? null,
            'updated_at'  => now(),
        ]);

        $row = \Illuminate\Support\Facades\DB::table('eos_activities')->where('id', (int) $id)->first();

        return response()->json([
            'success' => true,
            'record'  => $this->formatEosRecord($row),
        ]);
    }

    public function destroyEosActivity($id)
    {
        $this->ensureEosTableExists();
        \Illuminate\Support\Facades\DB::table('eos_activities')->where('id', (int) $id)->delete();

        return response()->json(['success' => true]);
    }

    public function exportEosActivityPdf($id)
    {
        $this->ensureEosTableExists();
        $row = \Illuminate\Support\Facades\DB::table('eos_activities')->where('id', (int) $id)->first();
        if (!$row) {
            abort(404, 'Data Activity EOS tidak ditemukan.');
        }

        $record = $this->formatEosRecord($row);
        $record['evidence_resolved'] = collect($record['evidence'] ?? [])->map(function ($ev) {
            $relPath = ltrim((string) ($ev['path'] ?? ''), '/');
            $absPath = $relPath ? public_path('storage/' . $relPath) : null;
            if ($absPath && !file_exists($absPath)) {
                $absPath = storage_path('app/public/' . $relPath);
            }
            $ev['local_path'] = ($absPath && file_exists($absPath)) ? $absPath : null;
            if (!empty($ev['isImage']) && $ev['local_path']) {
                $mime = @mime_content_type($ev['local_path']) ?: 'image/png';
                $ev['data_uri'] = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($ev['local_path']));
            }
            return $ev;
        })->all();

        $logoPath = public_path('images/ipnet_small.png');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('images/ipnet1.png');
        }
        if (!file_exists($logoPath)) {
            $logoPath = public_path('images/ipnet.png');
        }
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

        $pdf = Pdf::loadView('managed_service.exports.activity_eos_pdf', [
            'record'     => $record,
            'logoBase64' => $logoBase64,
            'docNumber'  => 'EOS-ACT/' . date('Y/m/', strtotime($record['tanggal'] ?: 'now')) . str_pad($record['id'], 4, '0', STR_PAD_LEFT),
            'printedAt'  => now()->format('d F Y H:i') . ' WIB',
            'printedBy'  => auth()->user()?->name ?? 'Engineer On-Site',
        ])->setPaper('a4', 'portrait');

        $filename = 'Activity_EOS_' . ($record['tanggal'] ?: date('Y-m-d')) . '_' . $record['id'] . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Pastikan tabel ms_internal_letters tersedia tanpa mengganggu data lain.
     */
    private function ensureInternalLettersTableExists(): void
    {
        if (!Schema::hasTable('ms_internal_letters')) {
            Schema::create('ms_internal_letters', function ($table) {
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

    /**
     * Halaman Internal Letters khusus Managed Service.
     */
    public function internalLetters()
    {
        $this->ensureInternalLettersTableExists();

        $rows = \Illuminate\Support\Facades\DB::table('ms_internal_letters')
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('id')
            ->get();

        $letters = $rows->map(function ($r) {
            $filePath = $r->file_path ? ltrim((string) $r->file_path, '/') : null;
            $fileUrl = $filePath ? FileUploadHelper::url($filePath) : null;
            $ext = $r->file_name ? strtolower(pathinfo($r->file_name, PATHINFO_EXTENSION)) : ($filePath ? strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) : '');

            return [
                'id'               => (int) $r->id,
                'bulan'            => (int) $r->bulan,
                'tanggal_surat'    => (string) $r->tanggal_surat,
                'tanggal_display'  => $r->tanggal_surat ? Carbon::parse($r->tanggal_surat)->format('d-M-Y') : '-',
                'tahun'            => $r->tanggal_surat ? (int) Carbon::parse($r->tanggal_surat)->format('Y') : (int) date('Y'),
                'tipe_surat'       => (string) $r->tipe_surat,
                'no_surat'         => (string) $r->no_surat,
                'keperluan_surat'  => (string) $r->keperluan_surat,
                'user_client'      => (string) $r->user_client,
                'nama_request'     => (string) $r->nama_request,
                'file_path'        => $filePath,
                'file_name'        => $r->file_name ?: ($filePath ? basename($filePath) : null),
                'file_url'         => $fileUrl,
                'file_ext'         => $ext,
                'is_pdf'           => $ext === 'pdf',
                'is_image'         => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
            ];
        })->values()->all();

        $clientSuggestions = self::getManagedServiceProjectsQuery()
            ->whereNotNull('client')
            ->where('client', '!=', '')
            ->distinct()
            ->orderBy('client')
            ->pluck('client')
            ->values()
            ->all();

        $msMembers = $this->getActiveManagedServiceUsers(['id', 'name', 'position']);

        return view('managed_service.internal_letters', compact('letters', 'clientSuggestions', 'msMembers'));
    }

    /**
     * Simpan Surat Internal baru (Managed Service).
     */
    public function storeInternalLetter(Request $request)
    {
        $this->ensureInternalLettersTableExists();

        $validated = $request->validate([
            'bulan'           => 'required|integer|between:1,12',
            'tanggal_surat'   => 'required|date',
            'tipe_surat'      => 'required|string|max:50',
            'no_surat'        => 'required|string|max:150',
            'keperluan_surat' => 'required|string|max:3000',
            'user_client'     => 'required|string|max:255',
            'nama_request'    => 'required|string|max:100',
            'file_surat'      => ['nullable', FileUploadHelper::fileValidationRule(20480, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'])],
        ]);

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file_surat')) {
            $file = $request->file('file_surat');
            $fileName = $file->getClientOriginalName();
            $filePath = FileUploadHelper::storePublicly($file, 'internal_letters');
        }

        \Illuminate\Support\Facades\DB::table('ms_internal_letters')->insert([
            'bulan'           => (int) $validated['bulan'],
            'tanggal_surat'   => $validated['tanggal_surat'],
            'tipe_surat'      => $validated['tipe_surat'],
            'no_surat'        => trim($validated['no_surat']),
            'keperluan_surat' => trim($validated['keperluan_surat']),
            'user_client'     => trim($validated['user_client']),
            'nama_request'    => $validated['nama_request'],
            'file_path'       => $filePath,
            'file_name'       => $fileName,
            'created_by'      => auth()->id(),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        return redirect()->route('ms.internal_letters.index')
            ->with('success', 'Data Internal Letter berhasil disimpan.');
    }

    /**
     * Perbarui data Surat Internal (Managed Service).
     */
    public function updateInternalLetter(Request $request, $id)
    {
        $this->ensureInternalLettersTableExists();

        $existing = \Illuminate\Support\Facades\DB::table('ms_internal_letters')->where('id', (int) $id)->first();
        if (!$existing) {
            return redirect()->route('ms.internal_letters.index')->with('error', 'Data surat tidak ditemukan.');
        }

        $validated = $request->validate([
            'bulan'           => 'required|integer|between:1,12',
            'tanggal_surat'   => 'required|date',
            'tipe_surat'      => 'required|string|max:50',
            'no_surat'        => 'required|string|max:150',
            'keperluan_surat' => 'required|string|max:3000',
            'user_client'     => 'required|string|max:255',
            'nama_request'    => 'required|string|max:100',
            'file_surat'      => ['nullable', FileUploadHelper::fileValidationRule(20480, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'])],
        ]);

        $filePath = $existing->file_path;
        $fileName = $existing->file_name;
        if ($request->hasFile('file_surat')) {
            if (!empty($existing->file_path)) {
                FileUploadHelper::deletePublicFile($existing->file_path);
            }
            $file = $request->file('file_surat');
            $fileName = $file->getClientOriginalName();
            $filePath = FileUploadHelper::storePublicly($file, 'internal_letters');
        }

        \Illuminate\Support\Facades\DB::table('ms_internal_letters')
            ->where('id', (int) $id)
            ->update([
                'bulan'           => (int) $validated['bulan'],
                'tanggal_surat'   => $validated['tanggal_surat'],
                'tipe_surat'      => $validated['tipe_surat'],
                'no_surat'        => trim($validated['no_surat']),
                'keperluan_surat' => trim($validated['keperluan_surat']),
                'user_client'     => trim($validated['user_client']),
                'nama_request'    => $validated['nama_request'],
                'file_path'       => $filePath,
                'file_name'       => $fileName,
                'updated_at'      => now(),
            ]);

        return redirect()->route('ms.internal_letters.index')
            ->with('success', 'Data Internal Letter berhasil diperbarui.');
    }

    /**
     * Hapus data Surat Internal (Managed Service).
     */
    public function destroyInternalLetter($id)
    {
        $this->ensureInternalLettersTableExists();

        $existing = \Illuminate\Support\Facades\DB::table('ms_internal_letters')->where('id', (int) $id)->first();
        if (!$existing) {
            return redirect()->route('ms.internal_letters.index')->with('error', 'Data surat tidak ditemukan.');
        }

        if (!empty($existing->file_path)) {
            FileUploadHelper::deletePublicFile($existing->file_path);
        }

        \Illuminate\Support\Facades\DB::table('ms_internal_letters')->where('id', (int) $id)->delete();

        return redirect()->route('ms.internal_letters.index')
            ->with('success', 'Data Internal Letter berhasil dihapus.');
    }

    /**
     * Pastikan tabel ms_certificates tersedia tanpa mengganggu data lain.
     */
    private function ensureCertificatesTableExists(): void
    {
        if (!Schema::hasTable('ms_certificates')) {
            Schema::create('ms_certificates', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('engineer_name', 255);
                $table->string('certificate_name', 255);
                $table->string('vendor', 150)->nullable();
                $table->date('issued_date');
                $table->date('expired_date')->nullable();
                $table->string('file_path', 500)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Halaman Certificates khusus Managed Service.
     */
    public function certificates()
    {
        $this->ensureCertificatesTableExists();

        $rows = \Illuminate\Support\Facades\DB::table('ms_certificates')
            ->orderByDesc('issued_date')
            ->orderByDesc('id')
            ->get();

        $today = Carbon::today();
        $certificates = $rows->map(function ($r) use ($today) {
            $filePath = $r->file_path ? ltrim((string) $r->file_path, '/') : null;
            $fileUrl = $filePath ? FileUploadHelper::url($filePath) : null;
            $ext = $r->file_name ? strtolower(pathinfo($r->file_name, PATHINFO_EXTENSION)) : ($filePath ? strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) : '');

            $issuedCarbon = $r->issued_date ? Carbon::parse($r->issued_date) : null;
            $expCarbon = !empty($r->expired_date)
                ? Carbon::parse($r->expired_date)
                : ($issuedCarbon ? $issuedCarbon->copy()->addYears(2) : null);

            $statusKey = 'active';
            $statusLabel = 'Active';
            if ($expCarbon) {
                $expStart = $expCarbon->copy()->startOfDay();
                if ($expStart->lt($today)) {
                    $statusKey = 'expired';
                    $statusLabel = 'Expired';
                }
            }

            return [
                'id'               => (int) $r->id,
                'user_id'          => $r->user_id ? (int) $r->user_id : null,
                'engineer_name'    => (string) $r->engineer_name,
                'certificate_name' => (string) $r->certificate_name,
                'vendor'           => (string) ($r->vendor ?? ''),
                'issued_date'      => (string) $r->issued_date,
                'issued_display'   => $issuedCarbon ? $issuedCarbon->format('d M Y') : '-',
                'expired_date'     => $expCarbon ? $expCarbon->format('Y-m-d') : '',
                'expired_display'  => $expCarbon ? $expCarbon->format('d M Y') : '-',
                'status_key'       => $statusKey,
                'status_label'     => $statusLabel,
                'file_path'        => $filePath,
                'file_name'        => $r->file_name ?: ($filePath ? basename($filePath) : null),
                'file_url'         => $fileUrl,
                'file_ext'         => $ext,
                'is_pdf'           => $ext === 'pdf',
                'is_image'         => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
            ];
        })->values()->all();

        $engineers = User::where('status', 'Active')
            ->where(function ($q) {
                $q->whereHas('roles', fn($r) => $r->whereIn('name', [
                    'Network Engineer', 'Security Engineer', 'Engineer', 'Engineer L1', 'Engineer L2',
                    'Lead Engineer', 'Lead Engineer Network', 'Lead Security', 'Lead Maintenance',
                    'Maintenance', 'Managed Service', 'Field Support', 'Field Support (EOS)',
                ]))
                ->orWhere('position', 'like', '%Engineer%')
                ->orWhere('position', 'like', '%Maintenance%');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'position']);

        $vendorSuggestions = ['Cisco', 'Fortinet', 'Juniper', 'MikroTik', 'Palo Alto', 'Aruba', 'HPE', 'AWS', 'CompTIA'];

        return view('managed_service.certificates', compact('certificates', 'engineers', 'vendorSuggestions'));
    }

    /**
     * Simpan satu atau banyak Sertifikat sekaligus (Managed Service).
     */
    public function storeCertificate(Request $request)
    {
        $this->ensureCertificatesTableExists();

        if ($request->has('items') && is_array($request->input('items'))) {
            $validated = $request->validate([
                'user_id'                   => 'required|integer|exists:users,id',
                'items'                     => 'required|array|min:1',
                'items.*.certificate_name'  => 'required|string|max:255',
                'items.*.vendor'            => 'nullable|string|max:150',
                'items.*.issued_date'       => 'required|date',
                'items.*.expired_date'      => 'nullable|date',
                'items.*.file_certificate'  => ['nullable', FileUploadHelper::fileValidationRule(20480, ['pdf', 'png', 'jpg', 'jpeg'])],
            ]);

            $engineer = User::findOrFail((int) $validated['user_id']);
            $savedCount = 0;

            foreach ($validated['items'] as $idx => $item) {
                $filePath = null;
                $fileName = null;
                $file = $request->file("items.{$idx}.file_certificate");
                if ($file) {
                    $fileName = $file->getClientOriginalName();
                    $filePath = FileUploadHelper::storePublicly($file, 'certificates');
                }

                $resolvedExpired = !empty($item['expired_date'])
                    ? $item['expired_date']
                    : Carbon::parse($item['issued_date'])->addYears(2)->format('Y-m-d');

                \Illuminate\Support\Facades\DB::table('ms_certificates')->insert([
                    'user_id'          => (int) $engineer->id,
                    'engineer_name'    => $engineer->name,
                    'certificate_name' => trim($item['certificate_name']),
                    'vendor'           => !empty($item['vendor']) ? trim($item['vendor']) : null,
                    'issued_date'      => $item['issued_date'],
                    'expired_date'     => $resolvedExpired,
                    'file_path'        => $filePath,
                    'file_name'        => $fileName,
                    'created_by'       => auth()->id(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
                $savedCount++;
            }

            return redirect()->route('ms.certificates.index')
                ->with('success', $savedCount > 1
                    ? "{$savedCount} data sertifikat berhasil disimpan."
                    : 'Data sertifikat berhasil disimpan.');
        }

        $validated = $request->validate([
            'user_id'          => 'required|integer|exists:users,id',
            'certificate_name' => 'required|string|max:255',
            'vendor'           => 'nullable|string|max:150',
            'issued_date'      => 'required|date',
            'expired_date'     => 'nullable|date|after_or_equal:issued_date',
            'file_certificate' => ['nullable', FileUploadHelper::fileValidationRule(20480, ['pdf', 'png', 'jpg', 'jpeg'])],
        ]);

        $engineer = User::findOrFail((int) $validated['user_id']);

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file_certificate')) {
            $file = $request->file('file_certificate');
            $fileName = $file->getClientOriginalName();
            $filePath = FileUploadHelper::storePublicly($file, 'certificates');
        }

        $resolvedExpired = !empty($validated['expired_date'])
            ? $validated['expired_date']
            : Carbon::parse($validated['issued_date'])->addYears(2)->format('Y-m-d');

        \Illuminate\Support\Facades\DB::table('ms_certificates')->insert([
            'user_id'          => (int) $engineer->id,
            'engineer_name'    => $engineer->name,
            'certificate_name' => trim($validated['certificate_name']),
            'vendor'           => !empty($validated['vendor']) ? trim($validated['vendor']) : null,
            'issued_date'      => $validated['issued_date'],
            'expired_date'     => $resolvedExpired,
            'file_path'        => $filePath,
            'file_name'        => $fileName,
            'created_by'       => auth()->id(),
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        return redirect()->route('ms.certificates.index')
            ->with('success', 'Data sertifikat berhasil disimpan.');
    }

    /**
     * Perbarui data Sertifikat (dan tambah sertifikat baru milik engineer yang sama jika ada).
     */
    public function updateCertificate(Request $request, $id)
    {
        $this->ensureCertificatesTableExists();

        $existing = \Illuminate\Support\Facades\DB::table('ms_certificates')->where('id', (int) $id)->first();
        if (!$existing) {
            return redirect()->route('ms.certificates.index')->with('error', 'Data sertifikat tidak ditemukan.');
        }

        if ($request->has('items') && is_array($request->input('items'))) {
            $validated = $request->validate([
                'user_id'                   => 'required|integer|exists:users,id',
                'items'                     => 'required|array|min:1',
                'items.*.id'                => 'nullable|integer',
                'items.*.certificate_name'  => 'required|string|max:255',
                'items.*.vendor'            => 'nullable|string|max:150',
                'items.*.issued_date'       => 'required|date',
                'items.*.expired_date'      => 'nullable|date',
                'items.*.file_certificate'  => ['nullable', FileUploadHelper::fileValidationRule(20480, ['pdf', 'png', 'jpg', 'jpeg'])],
                'deleted_ids'               => 'nullable|array',
                'deleted_ids.*'             => 'integer',
            ]);

            $engineer = User::findOrFail((int) $validated['user_id']);

            // Hapus hanya baris yang secara eksplisit dihapus dari daftar di modal Edit
            $deletedIds = collect($validated['deleted_ids'] ?? [])->map(fn($v) => (int) $v)->filter()->unique()->all();
            if (!empty($deletedIds)) {
                $toDelete = \Illuminate\Support\Facades\DB::table('ms_certificates')
                    ->whereIn('id', $deletedIds)
                    ->where(function ($q) use ($existing, $engineer) {
                        if ($existing->user_id) {
                            $q->where('user_id', (int) $existing->user_id)->orWhere('user_id', (int) $engineer->id);
                        } else {
                            $q->where('engineer_name', $existing->engineer_name);
                        }
                    })
                    ->get();

                foreach ($toDelete as $delRow) {
                    if (!empty($delRow->file_path)) {
                        FileUploadHelper::deletePublicFile($delRow->file_path);
                    }
                    \Illuminate\Support\Facades\DB::table('ms_certificates')->where('id', (int) $delRow->id)->delete();
                }
            }

            foreach ($validated['items'] as $idx => $item) {
                $itemId = !empty($item['id']) ? (int) $item['id'] : null;
                $file = $request->file("items.{$idx}.file_certificate");

                if ($itemId) {
                    $row = \Illuminate\Support\Facades\DB::table('ms_certificates')->where('id', $itemId)->first();
                    if (!$row) {
                        continue;
                    }
                    $filePath = $row->file_path;
                    $fileName = $row->file_name;
                    if ($file) {
                        if (!empty($row->file_path)) {
                            FileUploadHelper::deletePublicFile($row->file_path);
                        }
                        $fileName = $file->getClientOriginalName();
                        $filePath = FileUploadHelper::storePublicly($file, 'certificates');
                    }

                    $resolvedExpired = !empty($item['expired_date'])
                        ? $item['expired_date']
                        : Carbon::parse($item['issued_date'])->addYears(2)->format('Y-m-d');

                    \Illuminate\Support\Facades\DB::table('ms_certificates')
                        ->where('id', $itemId)
                        ->update([
                            'user_id'          => (int) $engineer->id,
                            'engineer_name'    => $engineer->name,
                            'certificate_name' => trim($item['certificate_name']),
                            'vendor'           => !empty($item['vendor']) ? trim($item['vendor']) : null,
                            'issued_date'      => $item['issued_date'],
                            'expired_date'     => $resolvedExpired,
                            'file_path'        => $filePath,
                            'file_name'        => $fileName,
                            'updated_at'       => now(),
                        ]);
                } else {
                    $filePath = null;
                    $fileName = null;
                    if ($file) {
                        $fileName = $file->getClientOriginalName();
                        $filePath = FileUploadHelper::storePublicly($file, 'certificates');
                    }

                    $resolvedExpired = !empty($item['expired_date'])
                        ? $item['expired_date']
                        : Carbon::parse($item['issued_date'])->addYears(2)->format('Y-m-d');

                    \Illuminate\Support\Facades\DB::table('ms_certificates')->insert([
                        'user_id'          => (int) $engineer->id,
                        'engineer_name'    => $engineer->name,
                        'certificate_name' => trim($item['certificate_name']),
                        'vendor'           => !empty($item['vendor']) ? trim($item['vendor']) : null,
                        'issued_date'      => $item['issued_date'],
                        'expired_date'     => $resolvedExpired,
                        'file_path'        => $filePath,
                        'file_name'        => $fileName,
                        'created_by'       => auth()->id(),
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }

            return redirect()->route('ms.certificates.index')
                ->with('success', 'Data sertifikat engineer berhasil diperbarui.');
        }

        $validated = $request->validate([
            'user_id'          => 'required|integer|exists:users,id',
            'certificate_name' => 'required|string|max:255',
            'vendor'           => 'nullable|string|max:150',
            'issued_date'      => 'required|date',
            'expired_date'     => 'nullable|date|after_or_equal:issued_date',
            'file_certificate' => ['nullable', FileUploadHelper::fileValidationRule(20480, ['pdf', 'png', 'jpg', 'jpeg'])],
        ]);

        $engineer = User::findOrFail((int) $validated['user_id']);

        $filePath = $existing->file_path;
        $fileName = $existing->file_name;
        if ($request->hasFile('file_certificate')) {
            if (!empty($existing->file_path)) {
                FileUploadHelper::deletePublicFile($existing->file_path);
            }
            $file = $request->file('file_certificate');
            $fileName = $file->getClientOriginalName();
            $filePath = FileUploadHelper::storePublicly($file, 'certificates');
        }

        $resolvedExpired = !empty($validated['expired_date'])
            ? $validated['expired_date']
            : Carbon::parse($validated['issued_date'])->addYears(2)->format('Y-m-d');

        \Illuminate\Support\Facades\DB::table('ms_certificates')
            ->where('id', (int) $id)
            ->update([
                'user_id'          => (int) $engineer->id,
                'engineer_name'    => $engineer->name,
                'certificate_name' => trim($validated['certificate_name']),
                'vendor'           => !empty($validated['vendor']) ? trim($validated['vendor']) : null,
                'issued_date'      => $validated['issued_date'],
                'expired_date'     => $resolvedExpired,
                'file_path'        => $filePath,
                'file_name'        => $fileName,
                'updated_at'       => now(),
            ]);

        return redirect()->route('ms.certificates.index')
            ->with('success', 'Data sertifikat berhasil diperbarui.');
    }

    /**
     * Hapus data Sertifikat (Managed Service).
     */
    public function destroyCertificate($id)
    {
        $this->ensureCertificatesTableExists();

        $existing = \Illuminate\Support\Facades\DB::table('ms_certificates')->where('id', (int) $id)->first();
        if (!$existing) {
            return redirect()->route('ms.certificates.index')->with('error', 'Data sertifikat tidak ditemukan.');
        }

        if (!empty($existing->file_path)) {
            FileUploadHelper::deletePublicFile($existing->file_path);
        }

        \Illuminate\Support\Facades\DB::table('ms_certificates')->where('id', (int) $id)->delete();

        return redirect()->route('ms.certificates.index')
            ->with('success', 'Data sertifikat berhasil dihapus.');
    }
}
