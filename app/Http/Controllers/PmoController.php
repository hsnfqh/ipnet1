<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\User;
use App\Models\Division;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Helpers\ScopeHelper;

class PmoController extends Controller
{
    /**
     * Tampilan Dashboard Utama PMO (Executive Overview & Ringkasan Portofolio)
     */
    public function dashboard(Request $request)
    {
        $data = $this->getPmoBaseData($request);
        $formattedProjects = $data['formattedProjects'];

        // 1. Total Budget Spend (Across all projects)
        $totalBudgetSpend = $formattedProjects->sum('contract_value');
        $formattedTotalBudget = 'Rp ' . number_format($totalBudgetSpend, 0, ',', '.');

        // 2. Project Number (Active Portfolios: yang sudah sah serah terimanya)
        $activeProjectsCount = $formattedProjects->whereIn('stage', ['Deliver', 'Operate'])->whereNotIn('handover_status', ['Submitted'])->count();

        // 3. Total Task List (Workload)
        $totalTasksCount = $formattedProjects->sum('total_tasks');

        // 4. Portfolio Status (S-Curve & SLA Health)
        $delayedCount = $data['delayedCount'] ?? 0;
        $atRiskCount = $data['atRiskCount'] ?? 0;
        if ($delayedCount > 0) {
            $portfolioStatus = 'Critical';
            $portfolioStatusText = 'Melewati Tenggat SLA';
            $portfolioStatusClass = 'text-rose-600';
            $portfolioBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
        } elseif ($atRiskCount > 0) {
            $portfolioStatus = 'At-Risk';
            $portfolioStatusText = 'Mendekati Tenggat SLA';
            $portfolioStatusClass = 'text-amber-600';
            $portfolioBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
        } else {
            $portfolioStatus = 'Healthy';
            $portfolioStatusText = 'Active S-Curves';
            $portfolioStatusClass = 'text-emerald-600';
            $portfolioBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        }

        // 5. Task Share by Project Data (Harmonious Executive Palette: Brand Red & Muted Slate)
        $palette = ['#8F0A0D', '#334155', '#475569', '#64748B', '#B91C1C', '#0F172A', '#94A3B8', '#E11D48'];
        $taskShareList = [];
        $taskShareLabels = [];
        $taskShareCounts = [];
        $taskShareColors = [];

        $colorIdx = 0;
        foreach ($formattedProjects as $p) {
            $tCount = $p['total_tasks'] ?? 0;
            $color = $palette[$colorIdx % count($palette)];
            $pct = $totalTasksCount > 0 ? round(($tCount / $totalTasksCount) * 100) : 0;
            
            $taskShareList[] = [
                'name' => $p['name'],
                'client' => $p['client'],
                'tasks_count' => $tCount,
                'percentage' => $pct,
                'color' => $color,
            ];
            
            $taskShareLabels[] = strlen($p['name']) > 24 ? substr($p['name'], 0, 22) . '...' : $p['name'];
            $taskShareCounts[] = $tCount;
            $taskShareColors[] = $color;
            $colorIdx++;
        }

        $taskShareChartData = [
            'labels' => $taskShareLabels,
            'counts' => $taskShareCounts,
            'colors' => $taskShareColors,
        ];

        // 6. Your Projects List (Hanya proyek aktif yang serah terimanya telah disahkan)
        $yourProjects = $formattedProjects->whereNotIn('handover_status', ['Submitted'])->values();

        return view('pmo.dashboard', array_merge($data, compact(
            'totalBudgetSpend',
            'formattedTotalBudget',
            'activeProjectsCount',
            'totalTasksCount',
            'portfolioStatus',
            'portfolioStatusText',
            'portfolioStatusClass',
            'portfolioBadgeClass',
            'taskShareList',
            'taskShareChartData',
            'yourProjects'
        )));
    }

    /**
     * Halaman Dedicated: Tata Kelola Proyek & Serah Terima Implementasi (Kontrol Penuh Portofolio)
     */
    public function implementations(Request $request)
    {
        $data = $this->getPmoBaseData($request);
        return view('pmo.implementations', $data);
    }

    /**
     * Dashboard Khusus Per Proyek (S-Curve, Workload Tasks, & Log Categorized Expense)
     */
    /**
     * Pastikan Data Proyek PPATK Tersinkronisasi Persis Sesuai Excel
     */
    protected function ensurePpatkProjectData(Project $project): void
    {
        // Jika proyek sudah memiliki task WBS atau sudah pernah diinisialisasi, JANGAN PERNAH timpa perubahan user/PM!
        if ($project->tasks()->count() > 0) {
            return;
        }

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $projectUpdated = false;

        if (empty($project->client)) {
            $project->client = 'PPAT - Pusat Pelaporan dan Analisa Transaksi Keuangan';
            $projectUpdated = true;
        }
        if (empty($project->po_spk_number)) {
            $project->po_spk_number = 'EP-01KYREAFEJH89MWPVDQ6W20NXV';
            $projectUpdated = true;
        }
        if (empty($project->customer_pic_technical)) {
            $project->customer_pic_technical = 'Richi Michael (PPATK)';
            $project->customer_pic_business  = 'Richi Michael (PPATK)';
            $projectUpdated = true;
        }

        if (empty($handoverData['estimate_project_duration'])) {
            $handoverData['estimate_project_duration'] = 30;
            $projectUpdated = true;
        }
        if (empty($handoverData['execution_weeks'])) {
            $handoverData['execution_weeks'] = 5;
            $projectUpdated = true;
        }
        if (empty($handoverData['customer_pic'])) {
            $handoverData['customer_pic'] = $project->customer_pic_technical ?: 'Richi Michael';
            $projectUpdated = true;
        }
        if (empty($handoverData['contract_spk_number'])) {
            $handoverData['contract_spk_number'] = $project->po_spk_number ?: 'EP-01KYREAFEJH89MWPVDQ6W20NXV';
            $projectUpdated = true;
        }

        // S-Curve Weekly Breakdown: Hanya isi baseline jika masih kosong
        if (empty($handoverData['s_curve_weekly'])) {
            $handoverData['s_curve_weekly'] = [
                0 => ['plan_weekly' => 0.0,  'plan' => 0.0,   'actual_weekly' => 0.0,  'actual' => 0.0,  'variance' => 0.0,  'notes' => 'Baseline Awal Proyek & Kick-off SPK'],
                1 => ['plan_weekly' => 23.3, 'plan' => 23.3,  'actual_weekly' => 20.0, 'actual' => 20.0, 'variance' => -3.3, 'notes' => 'Survey and Assessment selesai 100%, Design Review Meeting 50%, HLD/LLD Documentation 50%'],
                2 => ['plan_weekly' => 23.3, 'plan' => 46.7,  'actual_weekly' => null, 'actual' => null, 'variance' => null, 'notes' => ''],
                3 => ['plan_weekly' => 23.3, 'plan' => 70.0,  'actual_weekly' => null, 'actual' => null, 'variance' => null, 'notes' => ''],
                4 => ['plan_weekly' => 23.3, 'plan' => 93.3,  'actual_weekly' => null, 'actual' => null, 'variance' => null, 'notes' => ''],
                5 => ['plan_weekly' => 6.7,  'plan' => 100.0, 'actual_weekly' => null, 'actual' => null, 'variance' => null, 'notes' => ''],
            ];
            $projectUpdated = true;
        }

        // Matriks Input Aktual Sesuai Gambar 3: Hanya isi jika kosong
        if (empty($handoverData['actual_progress_inputs'])) {
            $handoverData['actual_progress_inputs'] = [
                'Survey and Assessment'     => [1 => 100],
                'Design Review Meeting'     => [1 => 50],
                'HLD and LLD Documentation' => [1 => 50],
            ];
            $projectUpdated = true;
        }

        if ($project->progress === null) {
            $project->progress = 20.0;
            $projectUpdated = true;
        }

        // Pastikan Personil Tim Lapangan dari Lead Engineer telah terdaftar
        if (empty($handoverData['assigned_engineers'])) {
            $engSyaiful = User::where('name', 'like', '%Syaiful%')->first();
            $engRaihan  = User::where('name', 'like', '%Raihan%')->first();
            $leadNugraha = User::where('name', 'like', '%Nugraha%')->first();

            $handoverData['assigned_engineers'] = [
                [
                    'id'          => $engSyaiful?->id,
                    'name'        => $engSyaiful?->name ?? 'Syaiful Amin',
                    'email'       => $engSyaiful?->email ?? 'syaiful@ipnetsolusindo.com',
                    'position'    => 'L2 Network Engineer',
                    'role'        => 'PIC Lapangan / Implementasi & Peremajaan Router',
                    'division'    => 'Divisi Network',
                    'assigned_at' => '2026-07-30 08:30',
                    'assigned_by' => $leadNugraha?->name ?? 'Nugraha Pratama',
                ],
                [
                    'id'          => $engRaihan?->id,
                    'name'        => $engRaihan?->name ?? 'Raihan Ghiffary',
                    'email'       => $engRaihan?->email ?? 'raihan@ipnetsolusindo.com',
                    'position'    => 'Field Network Engineer',
                    'role'        => 'Teknisi Lapangan / Staging, Integrasi & Cabling',
                    'division'    => 'Divisi Network',
                    'assigned_at' => '2026-07-30 08:30',
                    'assigned_by' => $leadNugraha?->name ?? 'Nugraha Pratama',
                ],
            ];
            $handoverData['team_delegated_at']      = '2026-07-30 08:30:00';
            $handoverData['team_delegated_by_name'] = $leadNugraha?->name ?? 'Nugraha Pratama';
            $handoverData['team_delegation_notes']  = 'Personel Network telah dialokasikan untuk pelaksanaan WBS 30 hari di Gedung PPATK Jakarta.';
            $handoverData['assigned_teams']         = ['Tim Network'];
            $projectUpdated = true;
        }

        if ($projectUpdated) {
            $project->handover_data = $handoverData;
            $project->saveQuietly();
        }

        // Master 11 WBS Deliverables PPATK Persis Sesuai Excel Template
        $masterWbs = [
            [
                'title'        => 'Survey and Assessment',
                'duration'     => 2,
                'starting_day' => 0,
                'finish_day'   => 2,
                'week'         => 1,
                'bobot'        => 6.7,
                'daily_weight' => 3.3,
                'default_prog' => 100,
                'default_stat' => 'Completed',
                'description'  => 'Survey and Assessment topologi & infrastruktur jaringan eksisting router PPATK.',
            ],
            [
                'title'        => 'Design Review Meeting',
                'duration'     => 4,
                'starting_day' => 2,
                'finish_day'   => 6,
                'week'         => 1,
                'bobot'        => 13.3,
                'daily_weight' => 3.3,
                'default_prog' => 100,
                'default_stat' => 'Completed',
                'description'  => 'Design Review Meeting arsitektur peremajaan router bersama PIC PPATK (Bpk. Richi Michael).',
            ],
            [
                'title'        => 'HLD and LLD Documentation',
                'duration'     => 4,
                'starting_day' => 6,
                'finish_day'   => 10,
                'week'         => 2,
                'bobot'        => 13.3,
                'daily_weight' => 3.3,
                'default_prog' => 100,
                'default_stat' => 'Completed',
                'description'  => 'Penyusunan dokumen teknis High Level Design (HLD) dan Low Level Design (LLD).',
            ],
            [
                'title'        => 'Stagging',
                'duration'     => 1,
                'starting_day' => 10,
                'finish_day'   => 11,
                'week'         => 2,
                'bobot'        => 3.3,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Staging dan pengujian modul hardware serta firmware pada unit router baru.',
            ],
            [
                'title'        => 'Installation and Configuration',
                'duration'     => 5,
                'starting_day' => 11,
                'finish_day'   => 16,
                'week'         => 3,
                'bobot'        => 16.7,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Pemasangan fisik rackmount, perkabelan, dan konfigurasi routing peremajaan router.',
            ],
            [
                'title'        => 'Integration',
                'duration'     => 3,
                'starting_day' => 16,
                'finish_day'   => 19,
                'week'         => 3,
                'bobot'        => 10.0,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Integrasi router ke backbone switch, firewall gateway, dan segmen server PPATK.',
            ],
            [
                'title'        => 'Migration',
                'duration'     => 3,
                'starting_day' => 19,
                'finish_day'   => 22,
                'week'         => 4,
                'bobot'        => 10.0,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Migrasi routing tabel dan pengalihan traffic data live (cutover window).',
            ],
            [
                'title'        => 'Testing and Commisioning',
                'duration'     => 2,
                'starting_day' => 22,
                'finish_day'   => 24,
                'week'         => 4,
                'bobot'        => 6.7,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Uji komisioning performa, redundansi High Availability (HA), dan failover link.',
            ],
            [
                'title'        => 'Monitoring',
                'duration'     => 1,
                'starting_day' => 24,
                'finish_day'   => 25,
                'week'         => 4,
                'bobot'        => 3.3,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Monitoring stabilitas traffic 24 jam paska migrasi router.',
            ],
            [
                'title'        => 'Documentation',
                'duration'     => 3,
                'starting_day' => 25,
                'finish_day'   => 28,
                'week'         => 4,
                'bobot'        => 10.0,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Penyusunan As-Built Documentation, konfigurasi backup, dan handover manual.',
            ],
            [
                'title'        => 'BAST',
                'duration'     => 2,
                'starting_day' => 28,
                'finish_day'   => 30,
                'week'         => 5,
                'bobot'        => 6.7,
                'daily_weight' => 3.3,
                'default_prog' => 0,
                'default_stat' => 'Assigned',
                'description'  => 'Penandatanganan Berita Acara Serah Terima (BAST) pekerjaan bersama PPATK.',
            ],
        ];

        $startDate = $project->start_date ? \Carbon\Carbon::parse($project->start_date) : \Carbon\Carbon::create(2026, 7, 30);
        $engSyaiful = User::where('name', 'like', '%Syaiful%')->first();
        $engRaihan  = User::where('name', 'like', '%Raihan%')->first();
        $pmRizki    = $project->pm_id ?: User::where('name', 'like', '%Rizki%')->first()?->id;

        $valid11Titles = [
            'Survey and Assessment',
            'Design Review Meeting',
            'HLD and LLD Documentation',
            'Stagging',
            'Installation and Configuration',
            'Integration',
            'Migration',
            'Testing and Commisioning',
            'Monitoring',
            'Documentation',
            'BAST',
        ];

        // Hapus task lama / duplikat yang namanya tidak baku (seperti DRM, Integrasi, Migrasi)
        $project->tasks()->whereNotIn('title', $valid11Titles)->delete();

        $existingTasks = $project->tasks()->get();

        foreach ($masterWbs as $mw) {
            $matchedTask = $existingTasks->first(function($t) use ($mw) {
                return strtolower(trim($t->title)) === strtolower(trim($mw['title']));
            });

            $expectedMeta = "[Bobot: {$mw['bobot']}% | StartingDay: {$mw['starting_day']} | FinishDay: {$mw['finish_day']} | Week: {$mw['week']} | DailyWeight: {$mw['daily_weight']}%]";
            $tStart = $startDate->copy()->addDays($mw['starting_day'])->format('Y-m-d');
            $tEnd   = $startDate->copy()->addDays($mw['finish_day'])->subSecond()->format('Y-m-d H:i:s');
            $engId  = in_array($mw['title'], ['Stagging', 'Installation and Configuration', 'Monitoring']) ? ($engRaihan?->id ?: $engSyaiful?->id) : ($engSyaiful?->id ?: $engRaihan?->id);

            if ($matchedTask) {
                $needsUpdate = false;
                if (!str_contains($matchedTask->description ?? '', 'StartingDay:')) {
                    $cleanDesc = trim(preg_replace('/\[[^\]]+\]/i', '', $matchedTask->description ?? $mw['description']));
                    $matchedTask->description = ($cleanDesc ? $cleanDesc . ' ' : '') . $expectedMeta;
                    $needsUpdate = true;
                }
                if ($matchedTask->title !== $mw['title']) {
                    $matchedTask->title = $mw['title'];
                    $needsUpdate = true;
                }
                if (empty($matchedTask->start_date) || !str_contains($matchedTask->description ?? '', "StartingDay: {$mw['starting_day']}")) {
                    $matchedTask->start_date = $tStart;
                    $matchedTask->deadline = $tEnd;
                    $cleanDesc = trim(preg_replace('/\[[^\]]+\]/i', '', $matchedTask->description ?? $mw['description']));
                    $matchedTask->description = ($cleanDesc ? $cleanDesc . ' ' : '') . $expectedMeta;
                    $needsUpdate = true;
                }
                if ($mw['title'] === 'Design Review Meeting' && ($matchedTask->progress < 100 || $matchedTask->status !== 'Completed')) {
                    $matchedTask->progress = 100;
                    $matchedTask->status = 'Completed';
                    $needsUpdate = true;
                }
                if ($mw['title'] === 'Survey and Assessment' && ($matchedTask->progress < 100 || $matchedTask->status !== 'Completed')) {
                    $matchedTask->progress = 100;
                    $matchedTask->status = 'Completed';
                    $needsUpdate = true;
                }
                if ($mw['title'] === 'HLD and LLD Documentation' && ($matchedTask->progress < 100 || $matchedTask->status !== 'Completed')) {
                    $matchedTask->progress = 100;
                    $matchedTask->status = 'Completed';
                    $needsUpdate = true;
                }
                if ($matchedTask->progress === null) {
                    $matchedTask->progress = $mw['default_prog'];
                    $matchedTask->status = $mw['default_stat'];
                    $needsUpdate = true;
                }
                if ($needsUpdate) {
                    $matchedTask->saveQuietly();
                }
            } else {
                Task::create([
                    'project_id'  => $project->id,
                    'title'       => $mw['title'],
                    'engineer_id' => $engId,
                    'priority'    => 'High',
                    'status'      => $mw['default_stat'],
                    'progress'    => $mw['default_prog'],
                    'start_date'  => $tStart,
                    'deadline'    => $tEnd,
                    'description' => $mw['description'] . ' ' . $expectedMeta,
                    'created_by'  => $pmRizki ?: 1,
                ]);
            }
        }

        // Sinkronisasi akumulasi progres proyek dari task yang ada
        $this->syncProjectProgressFromTasks($project);
    }

    public function projectDashboard(Request $request, Project $project)
    {
        $authUser = auth()->user();
        if (ScopeHelper::isHeadDivision($authUser) && !ScopeHelper::isPmo($authUser) && !$authUser->hasAnyRole(['Super Admin', 'Admin'])) {
            return redirect()->route('head.projects.index', ['tab' => 'pmo'])
                ->with('info', 'Akses Head Division difokuskan pada ringkasan Reporting & Hasil Export PDF proyek.');
        }

        $data = $this->prepareProjectDashboardData($project, $request);
        return view('pmo.project-dashboard', $data);
    }

    public function exportPdf(Request $request, Project $project)
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        $reportType = $request->query('type', 'full');

        $data = $this->prepareProjectDashboardData($project, $request);

        // Penentuan Kategori Laporan:
        // 1. 'weekly'   => Weekly progress & WBS deliverables
        // 2. 'scurve'   => Curva S & actual cumulative
        // 3. 'expenses' => Expenses & anggaran proyek
        // 4. 'boq'      => Daftar Bill of Quantities (BOQ)
        // 5. 'full'     => Versi Lengkap (Kurva S, WBS, Expenses & BOQ jika tersedia)
        // Opsi 'custom' / 'client' untuk fleksibilitas

        $showWeekly   = true;
        $showScurve   = true;
        $showExpenses = true;
        $showBoq      = false;

        if ($reportType === 'weekly' || $reportType === 'weekly_progress') {
            $showWeekly   = true;
            $showScurve   = false;
            $showExpenses = false;
            $showBoq      = false;
        } elseif ($reportType === 'scurve' || $reportType === 'curva_s') {
            $showWeekly   = false;
            $showScurve   = true;
            $showExpenses = false;
            $showBoq      = false;
        } elseif ($reportType === 'expenses') {
            $showWeekly   = false;
            $showScurve   = false;
            $showExpenses = true;
            $showBoq      = false;
        } elseif ($reportType === 'boq') {
            $showWeekly   = false;
            $showScurve   = false;
            $showExpenses = false;
            $showBoq      = true;
        } elseif ($reportType === 'client') {
            $showWeekly   = true;
            $showScurve   = true;
            $showExpenses = false;
            $showBoq      = false;
        } elseif ($reportType === 'custom') {
            $showWeekly   = $request->boolean('show_weekly', false);
            $showScurve   = $request->boolean('show_scurve', false);
            $showExpenses = $request->boolean('show_expenses', false);
            $showBoq      = $request->boolean('show_boq', false);
            if (!$showWeekly && !$showScurve && !$showExpenses && !$showBoq) {
                $showWeekly = $showScurve = $showExpenses = true;
                $showBoq = false;
            }
        }

        // Override bila ada query params spesifik
        if ($request->has('show_weekly') && $reportType !== 'custom') {
            $showWeekly = $request->boolean('show_weekly');
        }
        if ($request->has('show_scurve') && $reportType !== 'custom') {
            $showScurve = $request->boolean('show_scurve');
        }
        if ($request->has('show_expenses') && $reportType !== 'custom') {
            $showExpenses = $request->boolean('show_expenses');
        }
        if ($request->has('show_boq') && $reportType !== 'custom') {
            $showBoq = $request->boolean('show_boq');
        }
        if ($request->has('hide_expenses')) {
            $showExpenses = !$request->boolean('hide_expenses');
        }

        $authUser = auth()->user();
        $isHeadDivisionViewer = ScopeHelper::isHeadDivision($authUser) && !ScopeHelper::isPmo($authUser);
        $hideExpenseDetails = $isHeadDivisionViewer || $request->boolean('hide_expense_details');

        $isBoqOnly = ($showBoq && !$showWeekly && !$showScurve && !$showExpenses);

        $data['reportType']         = $reportType;
        $data['showWeekly']         = $showWeekly;
        $data['showScurve']         = $showScurve;
        $data['showExpenses']       = $showExpenses;
        $data['showBoq']            = $showBoq;
        $data['hideDocNumber']      = $isBoqOnly;
        $data['hideExpenses']       = !$showExpenses;
        $data['hideExpenseDetails'] = $hideExpenseDetails;

        // Judul, Subtitle & Pengantar Dokumen
        if ($showWeekly && !$showScurve && !$showExpenses && !$showBoq) {
            $prefix      = 'Laporan-Weekly-Progress';
            $docTitle    = 'LAPORAN MINGGUAN KEMAJUAN PROYEK';
            $docSubtitle = 'WEEKLY PROGRESS & WORK BREAKDOWN STRUCTURE (WBS)';
            $docIntro    = 'Dokumen resmi kemajuan mingguan pelaksanaan proyek PT IP Network Solusindo. Mencakup jadwal kerja dan rincian pencapaian deliverable per milestone/task (WBS Schedule).';
        } elseif ($showScurve && !$showWeekly && !$showExpenses && !$showBoq) {
            $prefix      = 'Laporan-Kurva-S';
            $docTitle    = 'LAPORAN KURVA S & PROGRES KUMULATIF';
            $docSubtitle = 'S-CURVE PROGRESS & ACTUAL CUMULATIVE MONITORING';
            $docIntro    = 'Dokumen resmi monitoring grafik Kurva S dan capaian progres fisik kumulatif mingguan pelaksanaan proyek PT IP Network Solusindo.';
        } elseif ($showExpenses && !$showWeekly && !$showScurve && !$showBoq) {
            $prefix      = 'Laporan-Expenses-Biaya';
            $docTitle    = 'LAPORAN ANGGARAN & REALISASI BIAYA PROYEK';
            $docSubtitle = 'PROJECT BUDGET & OPERATIONAL EXPENSES REALIZATION';
            $docIntro    = $hideExpenseDetails
                ? 'Dokumen resmi rekapitulasi anggaran dan realisasi pengeluaran biaya proyek PT IP Network Solusindo.'
                : 'Dokumen resmi rekapitulasi anggaran dan rincian pengeluaran operasional proyek PT IP Network Solusindo. Mencakup alokasi budget, realisasi pengeluaran, dan daftar transaksi biaya operasional.';
        } elseif ($isBoqOnly) {
            $prefix      = 'Laporan-BOQ-Proyek';
            $docTitle    = 'DAFTAR BILL OF QUANTITIES (BOQ) PROYEK';
            $docSubtitle = 'BILL OF QUANTITIES (BRAND, ITEM, DESCRIPTION, QTY & UNIT)';
            $docIntro    = 'Dokumen resmi daftar Bill of Quantities (BOQ) pelaksanaan proyek PT IP Network Solusindo. Mencakup rincian nomor, brand, nama item/perangkat, deskripsi spesifikasi teknis, kuantitas, dan satuan unit.';
        } elseif (!$showExpenses && !$showBoq) {
            $prefix      = 'Laporan-Kemajuan-Proyek';
            $docTitle    = 'LAPORAN LENGKAP PENGENDALIAN & KEMAJUAN PROYEK';
            $docSubtitle = 'S-CURVE PROGRESS & WBS DELIVERABLES SCHEDULE';
            $docIntro    = 'Dokumen resmi laporan kemajuan teknis pelaksanaan proyek PT IP Network Solusindo. Mencakup capaian progres fisik mingguan (S-Curve & Actual Cumulative) serta rincian pencapaian jadwal WBS deliverables.';
        } else {
            $prefix      = 'Laporan-Lengkap-Proyek';
            $docTitle    = 'LAPORAN LENGKAP PENGENDALIAN & KEMAJUAN PROYEK';
            $docSubtitle = 'S-CURVE PROGRESS, WBS DELIVERABLES & EXPENSES REALIZATION';
            $docIntro    = $hideExpenseDetails
                ? 'Dokumen resmi laporan pengendalian menyeluruh teknis dan keuangan proyek PT IP Network Solusindo. Mencakup visualisasi Kurva S, capaian mingguan deliverable WBS, serta rekapitulasi anggaran dan realisasi pengeluaran proyek.'
                : 'Dokumen resmi laporan pengendalian menyeluruh teknis dan keuangan proyek PT IP Network Solusindo. Mencakup visualisasi Kurva S, capaian mingguan deliverable WBS, serta rekapitulasi dan rincian pengeluaran biaya proyek.';
        }

        $data['docTitle']    = $docTitle;
        $data['docSubtitle'] = $docSubtitle;
        $data['docIntro']    = $docIntro;

        $logoPath = public_path('images/ipnet-logo.png');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('images/ipnet.png');
        }
        $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
        $year2 = now()->format('y');

        // Nomor Seri Edisi Laporan (Manual Input atau Otomatis)
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $sessionKey = 'last_pmo_export_' . $project->id;
        $lastExport = session($sessionKey);

        // Opsi reset nomor ke 0 jika dipanggil dengan ?reset=1
        if ($request->has('reset') || $request->input('reset') == '1') {
            $handoverData['pmo_export_counter'] = 0;
            unset($handoverData['last_pmo_doc_number']);
        }

        if ($isBoqOnly) {
            $docNumber = '';
        } elseif ($request->filled('doc_number')) {
            // User memasukkan No. Dokumen secara manual
            $docNumber = trim((string) $request->input('doc_number'));

            // Simpan sebagai dokumen terakhir
            $handoverData['last_pmo_doc_number'] = $docNumber;

            // Jika user juga mengoper report_no atau terdapat pola angka di doc_number, update counter edisi
            if ($request->filled('report_no')) {
                $reportNumber = (int) $request->input('report_no');
                $handoverData['pmo_export_counter'] = $reportNumber;
            } elseif (preg_match('/(?:PMO-RPT\/|\/|#|Edisi\s*)(\d+)/i', $docNumber, $m)) {
                $reportNumber = (int) $m[1];
                $handoverData['pmo_export_counter'] = $reportNumber;
            }

            \Illuminate\Support\Facades\DB::table('projects')->where('id', $project->id)->update([
                'handover_data' => json_encode($handoverData)
            ]);

            session([$sessionKey => [
                'doc_number' => $docNumber,
                'time'       => time(),
                'type'       => $reportType,
            ]]);
        } elseif ($request->filled('report_no')) {
            $reportNumber = (int) $request->input('report_no');
            $docNumber = 'IPNET/PMO-RPT/' . $reportNumber . '/' . $romanMonth . '/' . $year2;
            $handoverData['pmo_export_counter'] = $reportNumber;
            $handoverData['last_pmo_doc_number'] = $docNumber;
            \Illuminate\Support\Facades\DB::table('projects')->where('id', $project->id)->update([
                'handover_data' => json_encode($handoverData)
            ]);

            session([$sessionKey => [
                'number'     => $reportNumber,
                'doc_number' => $docNumber,
                'time'       => time(),
                'type'       => $reportType,
            ]]);
        } elseif ($lastExport && (time() - ($lastExport['time'] ?? 0) < 10) && ($lastExport['type'] ?? '') === $reportType && !empty($lastExport['doc_number'])) {
            // Jika refresh halaman dalam waktu < 10 detik dengan tipe sama, pertahankan nomor edisi sebelumnya
            $docNumber = $lastExport['doc_number'];
        } elseif ($request->boolean('readonly') || ScopeHelper::isHeadDivision(auth()->user())) {
            // Mode baca / preview Head Division: tampilkan nomor dokumen terakhir tanpa mengubah counter di DB
            $currentCounter = max(1, (int) ($handoverData['pmo_export_counter'] ?? 1));
            $docNumber = !empty($handoverData['last_pmo_doc_number'])
                ? $handoverData['last_pmo_doc_number']
                : ('IPNET/PMO-RPT/' . $currentCounter . '/' . $romanMonth . '/' . $year2);
        } else {
            // Auto-increment nomor seri edisi export untuk proyek ini (dimulai dari 1)
            $currentCounter = (int) ($handoverData['pmo_export_counter'] ?? 0);
            $newCounter = $currentCounter + 1;
            $reportNumber = $newCounter;
            $docNumber = 'IPNET/PMO-RPT/' . $reportNumber . '/' . $romanMonth . '/' . $year2;

            $handoverData['pmo_export_counter'] = $newCounter;
            $handoverData['last_pmo_doc_number'] = $docNumber;
            \Illuminate\Support\Facades\DB::table('projects')->where('id', $project->id)->update([
                'handover_data' => json_encode($handoverData)
            ]);

            session([$sessionKey => [
                'number'     => $reportNumber,
                'doc_number' => $docNumber,
                'time'       => time(),
                'type'       => $reportType,
            ]]);
        }

        $data['logoBase64'] = $logoBase64;
        $data['docNumber']  = $docNumber;
        $data['printedBy']  = auth()->user()->name ?? 'Project Manager IPNET';
        $data['printedAt']  = now()->translatedFormat('d F Y H:i') . ' WIB';

        if ($showScurve) {
            $data['sCurveChartBase64'] = $this->generateSCurveChartBase64(
                $data['totalWeeklyWeightCum'] ?? [],
                $data['actualCumulativePerWeek'] ?? [],
                (int) ($data['totalWeeks'] ?? 12),
                (int) ($data['currentWeek'] ?? 1),
                (float) ($data['actualEV'] ?? 0),
                (bool) ($showScurve && $showWeekly)
            );
        } else {
            $data['sCurveChartBase64'] = '';
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pmo.exports.project-report-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled'      => true,
                'defaultFont'          => 'sans-serif',
            ]);

        $cleanTitle = \Illuminate\Support\Str::slug($project->name ?: 'laporan-proyek');
        $safeDocNumber = !$isBoqOnly
            ? trim((string) preg_replace('/-+/', '-', preg_replace('/[\/\\\\:*?"<>|\s]+/', '-', trim((string) $docNumber))), '-')
            : '';
        $exportFilename = ($safeDocNumber !== '' ? $safeDocNumber : "{$prefix}-{$cleanTitle}") . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $exportFilename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0, max-age=0',
            'Pragma'              => 'no-cache',
            'Expires'             => 'Sat, 01 Jan 2000 00:00:00 GMT',
        ]);
    }

    protected function generateSCurveChartBase64(
        array $totalWeeklyWeightCum,
        array $actualCumulativePerWeek,
        int $totalWeeks,
        int $currentWeek,
        float $actualEV,
        bool $compact = false
    ): string {
        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            return '';
        }

        $maxWeeks = max(1, $totalWeeks);
        $w = $compact ? ($maxWeeks > 16 ? 820 : 640) : 1000;
        $h = $compact ? 340 : 260;

        $im = @imagecreatetruecolor($w, $h);
        if (!$im) {
            return '';
        }

        if (function_exists('imageantialias')) {
            @imageantialias($im, true);
        }

        // Palette
        $cBg         = imagecolorallocate($im, 250, 252, 255); // #FAFCFF
        $cBorder     = imagecolorallocate($im, 203, 213, 225); // #CBD5E1
        $cGridLight  = imagecolorallocate($im, 226, 232, 240); // #E2E8F0
        $cGridV      = imagecolorallocate($im, 241, 245, 249); // #F1F5F9
        $cTextMuted  = imagecolorallocate($im, 100, 116, 139); // #64748B
        $cTextDark   = imagecolorallocate($im, 30, 41, 59);    // #1E293B
        $cTextRed    = imagecolorallocate($im, 143, 10, 13);   // #8F0A0D
        $cPlanLine   = imagecolorallocate($im, 29, 78, 216);   // #1D4ED8
        $cPlanLight  = imagecolorallocate($im, 30, 58, 138);   // #1E3A8A
        $cActualLine = imagecolorallocate($im, 194, 65, 12);   // #C2410C
        $cWhite      = imagecolorallocate($im, 255, 255, 255);

        // Background fill & border
        imagefill($im, 0, 0, $cBg);
        imagerectangle($im, 0, 0, $w - 1, $h - 1, $cBorder);

        // Geometry
        $plotLeft   = $compact ? 58 : 70;
        $plotRight  = $compact ? 24 : 40;
        $plotTop    = $compact ? 46 : 42;
        $plotBottom = $compact ? 38 : 40;
        $plotWidth  = $w - $plotLeft - $plotRight;
        $plotHeight = $h - $plotTop - $plotBottom;
        $yZero      = $h - $plotBottom;
        $stepX      = $plotWidth / $maxWeeks;

        // Font discovery
        $fontPath = null;
        $possibleFonts = [
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf'),
            base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf'),
            'C:/Windows/Fonts/arialbd.ttf',
            'C:/Windows/Fonts/arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];
        foreach ($possibleFonts as $f) {
            if (file_exists($f)) {
                $fontPath = $f;
                break;
            }
        }

        $drawText = function ($size, $x, $y, $color, $text) use ($im, $fontPath) {
            if ($fontPath && function_exists('imagettftext')) {
                @imagettftext($im, $size, 0, (int)$x, (int)$y, $color, $fontPath, $text);
            } else {
                $gdFont = $size > 9 ? 3 : 2;
                imagestring($im, $gdFont, (int)$x, (int)($y - 10), $text, $color);
            }
        };

        // 1. Legend
        $legY = 24;
        $legX1 = $compact ? 58 : ($w - 430);
        imagesetthickness($im, 3);
        imageline($im, $legX1, $legY - 4, $legX1 + 30, $legY - 4, $cPlanLine);
        imagefilledellipse($im, $legX1 + 15, $legY - 4, 10, 10, $cPlanLine);
        imagefilledellipse($im, $legX1 + 15, $legY - 4, 6, 6, $cWhite);
        $drawText($compact ? 9.5 : 10, $legX1 + 38, $legY, $cPlanLight, 'Plan Kumulatif (%)');

        $legX2 = $compact ? 335 : ($w - 220);
        imageline($im, $legX2, $legY - 4, $legX2 + 30, $legY - 4, $cActualLine);
        imagefilledellipse($im, $legX2 + 15, $legY - 4, 10, 10, $cActualLine);
        imagefilledellipse($im, $legX2 + 15, $legY - 4, 6, 6, $cWhite);
        $drawText($compact ? 9.5 : 10, $legX2 + 38, $legY, $cActualLine, 'Actual Kumulatif (%)');

        // 2. Horizontal Gridlines & Y-Axis Labels
        imagesetthickness($im, 1);
        for ($g = 0; $g <= 4; $g++) {
            $pct = $g * 25;
            $gy = (int) round($yZero - (($pct / 100) * $plotHeight));
            if ($g === 0) {
                imageline($im, $plotLeft, $gy, $w - $plotRight, $gy, $cBorder);
            } else {
                for ($dx = $plotLeft; $dx < ($w - $plotRight); $dx += 8) {
                    imageline($im, $dx, $gy, min($dx + 4, $w - $plotRight), $gy, $cGridLight);
                }
            }
            $drawText(9, $plotLeft - 46, $gy + 4, $cTextMuted, $pct . '%');
        }

        // 3. Vertical Gridlines & X-Axis Labels (W0, W1, ... Wn)
        imageline($im, $plotLeft, $plotTop, $plotLeft, $yZero, $cBorder);
        $xLabelFontSize = $maxWeeks > 20 ? 7.5 : ($maxWeeks > 14 ? 8 : 9);
        $xLabelStep = $maxWeeks > 34 ? 2 : 1;
        $drawText($xLabelFontSize, $plotLeft - 8, $yZero + 20, $cTextMuted, 'W0');

        for ($week = 1; $week <= $maxWeeks; $week++) {
            $wx = (int) round($plotLeft + ($week * $stepX));
            for ($dy = $plotTop; $dy < $yZero; $dy += 8) {
                imageline($im, $wx, $dy, $wx, min($dy + 4, $yZero), $cGridV);
            }
            $isCurrent = ($week === $currentWeek);
            if ($week % $xLabelStep === 0 || $week === $maxWeeks || $isCurrent) {
                $wColor = $isCurrent ? $cTextRed : $cTextDark;
                $xOffset = $week >= 10 ? 10 : 7;
                $drawText($xLabelFontSize, $wx - $xOffset, $yZero + 20, $wColor, 'W' . $week);
            }
        }

        // 4. Coordinates for Plan Line
        $planCoords = [];
        $planCoords[] = [$plotLeft, $yZero];
        for ($week = 1; $week <= $maxWeeks; $week++) {
            $px = (int) round($plotLeft + ($week * $stepX));
            $val = min(100, max(0, $totalWeeklyWeightCum[$week] ?? 0));
            $py = (int) round($yZero - (($val / 100) * $plotHeight));
            $planCoords[] = [$px, $py];
        }

        imagesetthickness($im, 4);
        for ($i = 0; $i < count($planCoords) - 1; $i++) {
            imageline($im, $planCoords[$i][0], $planCoords[$i][1], $planCoords[$i + 1][0], $planCoords[$i + 1][1], $cPlanLine);
        }
        foreach ($planCoords as $pt) {
            imagefilledellipse($im, $pt[0], $pt[1], 8, 8, $cPlanLine);
            imagefilledellipse($im, $pt[0], $pt[1], 4, 4, $cWhite);
        }

        // 5. Coordinates for Actual Line
        $actCoords = [];
        $actCoords[] = [$plotLeft, $yZero];

        for ($week = 1; $week <= $maxWeeks; $week++) {
            $hasVal = isset($actualCumulativePerWeek[$week]) && $actualCumulativePerWeek[$week] !== null;
            if ($hasVal) {
                $ax = (int) round($plotLeft + ($week * $stepX));
                $val = min(100, max(0, (float) $actualCumulativePerWeek[$week]));
                $ay = (int) round($yZero - (($val / 100) * $plotHeight));
                $actCoords[] = [$ax, $ay];
            }
        }

        if (count($actCoords) > 1) {
            imagesetthickness($im, 4);
            for ($i = 0; $i < count($actCoords) - 1; $i++) {
                imageline($im, $actCoords[$i][0], $actCoords[$i][1], $actCoords[$i + 1][0], $actCoords[$i + 1][1], $cActualLine);
            }
            foreach ($actCoords as $pt) {
                imagefilledellipse($im, $pt[0], $pt[1], 10, 10, $cActualLine);
                imagefilledellipse($im, $pt[0], $pt[1], 6, 6, $cWhite);
            }

            $lastPt = end($actCoords);
            $badgeText = number_format($actualEV, 1) . '%';
            $badgeW = 54;
            $badgeH = 20;
            $bx1 = max($plotLeft, min($w - $plotRight - $badgeW, $lastPt[0] - (int)($badgeW / 2)));
            $by1 = max(10, $lastPt[1] - $badgeH - 8);
            $bx2 = $bx1 + $badgeW;
            $by2 = $by1 + $badgeH;

            imagefilledrectangle($im, $bx1, $by1, $bx2, $by2, $cActualLine);
            $drawText(9, $bx1 + 8, $by1 + 14, $cWhite, $badgeText);
        } elseif (count($actCoords) === 1) {
            imagefilledellipse($im, $actCoords[0][0], $actCoords[0][1], 9, 9, $cActualLine);
            imagefilledellipse($im, $actCoords[0][0], $actCoords[0][1], 5, 5, $cWhite);
        }

        ob_start();
        imagepng($im);
        $pngData = ob_get_clean();
        imagedestroy($im);

        return 'data:image/png;base64,' . base64_encode($pngData);
    }

    protected function prepareProjectDashboardData(Project $project, Request $request): array
    {
        $authUser = auth()->user();
        $isLeadUser = $authUser && ScopeHelper::isTeamLeader($authUser);
        $isPmoUser = $authUser && (ScopeHelper::isPmo($authUser) || ($project->pm_id && $authUser->id == $project->pm_id) || ScopeHelper::isExecutive($authUser));

        $project->load([
            'pm:id,name,email',
            'division:id,name',
            'tasks.engineer:id,name',
            'creator:id,name',
        ]);

        $isPpatkProject = str_contains(strtolower($project->name), 'ppat')
            || str_contains(strtolower($project->client ?? ''), 'ppat')
            || str_contains(strtolower($project->name), 'peremajaan router');

        // Deklarasikan handoverData lebih awal agar $isManualPmo bisa dibaca dengan benar
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];

        $allPmoProjects = Project::whereNotIn('name', [
            'DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti', 'SLA aa', 'SLA a'
        ])
        ->where('client', '!=', 'Internal / Umum')
        ->where('name', 'not like', '%Training%')
        ->where('name', 'not like', '%Meeting%')
        ->orderBy('id')
        ->get(['id', 'name', 'client', 'status']);

        $isManualPmo = !empty($handoverData['is_manual_pmo']) || ($project->sales_name === 'Direct PMO');

        if ($isPpatkProject && !$isManualPmo && $project->tasks()->count() === 0) {
            $this->ensurePpatkProjectData($project);
            $project->load([
                'pm:id,name,email',
                'division:id,name',
                'tasks.engineer:id,name',
                'creator:id,name',
            ]);
        }

        $contractValue = (float) ($project->contract_value ?: ($project->quotation_amount ?: 0));
        $expenses = $project->expenses_list;
        $boqItems = $project->boq_items_list;
        $boqLocations = $project->boq_locations_list;
        $totalSpend = (float) $expenses->sum('amount');
        $remainingBudget = max(0, $contractValue - $totalSpend);
        $spendPercentage = $contractValue > 0 ? min(100, round(($totalSpend / $contractValue) * 100, 1)) : 0;

        $totalTasks = $project->tasks->count();
        $tasksCompletedCount = $project->tasks->whereIn('status', ['Done', 'Completed'])->count();
        $tasksInProgressCount = $project->tasks->whereIn('status', ['In Progress', 'Ongoing', 'in_progress'])->count();
        $tasksNotStartedCount = max(0, $totalTasks - $tasksInProgressCount - $tasksCompletedCount);
        $completedTasks = $tasksCompletedCount;
        $actualEV = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

        $startDate = $project->start_date ? \Carbon\Carbon::parse($project->start_date) : ($project->created_at ? \Carbon\Carbon::parse($project->created_at) : now());
        $deadlineDate = $project->deadline ? \Carbon\Carbon::parse($project->deadline) : $startDate->copy()->addWeeks(8);

        $daysSpan = max(1, (int) round($startDate->diffInDays($deadlineDate)));
        $daysRemaining = $project->deadline ? (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($project->deadline), false)) : max(0, $daysSpan - (int) round($startDate->diffInDays(now())));

        $isOverdue = $project->deadline && \Carbon\Carbon::parse($project->deadline)->isPast() && $actualEV < 100;
        $healthStatus = 'Healthy';
        $healthStatusText = 'Active S-Curves (Sesuai SLA)';
        if ($isOverdue) {
            $healthStatus = 'Delayed';
            $healthStatusText = 'Melewati Tenggat SLA';
        } elseif ($daysRemaining !== null && $daysRemaining <= 7 && $actualEV < 70) {
            $healthStatus = 'At-Risk';
            $healthStatusText = 'Mendekati Tenggat SLA';
        }

        // Data Penugasan Tim Teknis oleh Lead (Resource Allocation)
        $assignedEngineers = $handoverData['assigned_engineers'] ?? [];
        $leadNotes = $handoverData['team_delegation_notes'] ?? null;
        $teamDelegatedAt = $handoverData['team_delegated_at'] ?? null;
        $teamDelegatedByName = $handoverData['team_delegated_by_name'] ?? null;

        // Nomor SPK / Kontrak / PO Terpusat untuk Dashboard & PDF Export
        $contractSpkNumber = $project->po_spk_number 
            ?: ($project->contract_number 
            ?: ($project->po_number 
            ?: ($handoverData['contract_spk_number'] 
            ?? ($handoverData['spk_number'] 
            ?? ($project->handover_data['contract_spk_number'] 
            ?? ($project->handover_data['spk_number'] 
            ?? '-'))))));

        $customerPic = $project->customer_pic_technical 
            ?: ($project->customer_pic_business 
            ?: ($handoverData['customer_pic'] 
            ?? ($project->handover_data['customer_pic'] ?? '-')));

        // Daftar kandidat engineer untuk penugasan tim oleh Lead (Disesuaikan dengan Tim Proyek, misal: hanya Tim Network)
        $divId = $project->division_id;
        $divName = $project->division?->name ?? '';

        $availableEngineersQuery = User::where('status', 'Active');

        if ($divId) {
            if (stripos($divName, 'lintas') !== false || (stripos($divName, 'net') !== false && stripos($divName, 'sec') !== false)) {
                // Cross team: ambil dari Network dan Security
                $availableEngineersQuery->whereHas('division', function($dq) {
                    $dq->where('name', 'like', '%Network%')->orWhere('name', 'like', '%Security%');
                });
            } else {
                // Spesifik sesuai Tim Proyek (misal hanya Tim Network)
                $availableEngineersQuery->where('division_id', $divId);
            }
        } elseif ($authUser && $authUser->division_id && !ScopeHelper::isGlobal($authUser)) {
            // Jika proyek belum memiliki tim, sesuaikan dengan divisi lead
            $availableEngineersQuery->where('division_id', $authUser->division_id);
        } else {
            // Fallback: seluruh engineer teknis
            $availableEngineersQuery->whereHas('roles', function($rq) {
                $rq->whereIn('name', [
                    'Network Engineer', 'Security Engineer', 'Field Support', 'Field Support (EOS)',
                    'Engineer', 'Engineer L1', 'Engineer L2', 'Technical Support'
                ]);
            });
        }

        $availableEngineers = $availableEngineersQuery
            ->with('division')
            ->orderBy('name')
            ->get(['id', 'name', 'position', 'division_id']);

        // Task Share by Engineer in this project (mengkombinasikan tim yang ditunjuk Lead & task yang dibuat PM)
        $assignedMap = [];
        foreach ($assignedEngineers as $ae) {
            $aeName = $ae['name'] ?? 'Engineer';
            $assignedMap[$aeName] = [
                'id'          => $ae['id'] ?? null,
                'name'        => $aeName,
                'position'    => $ae['position'] ?? 'Engineer Lapangan',
                'role'        => $ae['role'] ?? null,
                'count'       => 0,
                'completed'   => 0,
                'pending'     => 0,
                'is_assigned' => true,
                'tasks'       => [],
            ];
        }

        foreach ($project->tasks as $t) {
            $engName = $t->engineer ? $t->engineer->name : 'Unassigned';
            if (!isset($assignedMap[$engName])) {
                $assignedMap[$engName] = [
                    'id'          => $t->engineer_id,
                    'name'        => $engName,
                    'position'    => $t->engineer?->position ?? 'Engineer',
                    'role'        => null,
                    'count'       => 0,
                    'completed'   => 0,
                    'pending'     => 0,
                    'is_assigned' => false,
                    'tasks'       => [],
                ];
            }
            $assignedMap[$engName]['count']++;
            if (in_array($t->status, ['Done', 'Completed'])) {
                $assignedMap[$engName]['completed']++;
            } else {
                $assignedMap[$engName]['pending']++;
            }

            $startStr = $t->start_date ? \Carbon\Carbon::parse($t->start_date)->format('d M') : null;
            $endStr = $t->deadline ? \Carbon\Carbon::parse($t->deadline)->format('d M') : null;
            $periodStr = ($startStr && $endStr) ? ($startStr === $endStr ? $endStr : "$startStr - $endStr") : ($endStr ?: $startStr);

            $assignedMap[$engName]['tasks'][] = [
                'id'          => $t->id,
                'title'       => $t->title,
                'status'      => $t->status ?: 'Assigned',
                'priority'    => $t->priority ?: 'Medium',
                'progress'    => (int) ($t->progress ?: 0),
                'start_date'  => $startStr,
                'deadline'    => $endStr,
                'period'      => $periodStr,
                'description' => $t->description,
            ];
        }

        $palette = ['#8F0A0D', '#2563EB', '#059669', '#D97706', '#7C3AED', '#DB2777', '#0284C7', '#475569', '#0F172A'];
        $taskShareList = [];
        $taskShareLabels = [];
        $taskShareCounts = [];
        $taskShareColors = [];
        $colorIdx = 0;

        foreach ($assignedMap as $engName => $info) {
            $color = $palette[$colorIdx % count($palette)];
            $pct = $totalTasks > 0 ? round(($info['count'] / $totalTasks) * 100) : 0;
            $taskShareList[] = [
                'id'          => $info['id'],
                'name'        => $engName,
                'position'    => $info['position'],
                'role'        => $info['role'],
                'count'       => $info['count'],
                'completed'   => $info['completed'],
                'pending'     => $info['pending'],
                'percentage'  => $pct,
                'color'       => $color,
                'is_assigned' => $info['is_assigned'],
                'tasks'       => $info['tasks'],
            ];
            if ($info['count'] > 0) {
                $taskShareLabels[] = $engName;
                $taskShareCounts[] = $info['count'];
                $taskShareColors[] = $color;
            }
            $colorIdx++;
        }

        $taskShareChartData = [
            'labels' => $taskShareLabels,
            'counts' => $taskShareCounts,
            'colors' => $taskShareColors,
        ];

        // 1. Rentang Tanggal & Durasi Lengkap Proyek (Kontrak SPK & Tanggal Mulai)
        $startDate = $project->start_date ? \Carbon\Carbon::parse($project->start_date)->startOfDay() : ($project->created_at ? \Carbon\Carbon::parse($project->created_at)->startOfDay() : now()->startOfDay());
        $deadlineDate = $project->deadline ? \Carbon\Carbon::parse($project->deadline)->endOfDay() : $startDate->copy()->addWeeks(8)->endOfDay();
        
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $scheduleType = request()->query('schedule_type', $handoverData['schedule_type'] ?? 'waterfall');
        if (!in_array($scheduleType, ['waterfall', 'hybrid'])) {
            $scheduleType = 'waterfall';
        }

        $estimateDuration = $handoverData['estimate_project_duration'] ?? null;
        $executionWeeks = $handoverData['execution_weeks'] ?? null;

        // Parse Activity List Tasks (WBS Breakdown) & Hubungkan ke Kurva S (kecualikan task pecahan internal Team Tasks Lead)
        $tasksList = $project->tasks()
            ->where(function ($q) {
                $q->whereNull('description')
                  ->orWhere('description', 'not like', '%[TeamTask]%');
            })
            ->orderBy('id')
            ->get();
        $totalTaskCount = $tasksList->count();

        $parsedTasks = [];
        $totalTaskBobotSum = 0.0;
        $maxTaskFinishDay = 0;
        $minTaskStartDay = null;

        // Pointer untuk sekuensial Waterfall
        $waterfallPointer = 0;

        foreach ($tasksList as $t) {
            $bobotVal = 0.0;
            if (preg_match('/Bobot:\s*([\d\.]+)%/i', $t->description ?? '', $bm)) {
                $bobotVal = (float) $bm[1];
            }
            $totalTaskBobotSum += $bobotVal;

            $duration = 1;
            if (preg_match('/Duration:\s*(\d+)/i', $t->description ?? '', $durm)) {
                $duration = max(1, (int) $durm[1]);
            } elseif ($t->start_date && $t->deadline) {
                $duration = max(1, (int) round(\Carbon\Carbon::parse($t->start_date)->diffInDays(\Carbon\Carbon::parse($t->deadline))) + 1);
            } elseif (preg_match('/FinishDay:\s*(\d+)/i', $t->description ?? '', $fdm) && preg_match('/StartingDay:\s*(\d+)/i', $t->description ?? '', $sdm)) {
                $duration = max(1, (int)$fdm[1] - (int)$sdm[1]);
            }

            $plannedStart = null;
            if (preg_match('/PlannedStart:\s*(\d+)/i', $t->description ?? '', $psm)) {
                $plannedStart = (int) $psm[1];
            } elseif (preg_match('/StartingDay:\s*(\d+)/i', $t->description ?? '', $sdm)) {
                $plannedStart = (int) $sdm[1];
            }

            $hasSavedStartingDay = preg_match('/StartingDay:\s*(\d+)/i', $t->description ?? '', $sdm);
            $hasSavedFinishDay = preg_match('/FinishDay:\s*(\d+)/i', $t->description ?? '', $fdm);

            if ($hasSavedStartingDay && $hasSavedFinishDay) {
                // Prioritaskan nilai Starting Day dan Finish Day manual murni yang disimpan oleh PM
                $startingDay = (int) $sdm[1];
                $finishDay = (int) $fdm[1];
                $duration = max(1, $finishDay - $startingDay);
                $plannedStart = $startingDay;
                $waterfallPointer = max($waterfallPointer, $finishDay);
            } elseif ($hasSavedStartingDay) {
                $startingDay = (int) $sdm[1];
                $finishDay = $startingDay + $duration;
                $plannedStart = $startingDay;
                $waterfallPointer = max($waterfallPointer, $finishDay);
            } elseif ($hasSavedFinishDay) {
                $finishDay = (int) $fdm[1];
                $startingDay = max(0, $finishDay - $duration);
                $plannedStart = $startingDay;
                $waterfallPointer = max($waterfallPointer, $finishDay);
            } elseif ($scheduleType === 'hybrid') {
                // Mode Hybrid: Task dapat berjalan paralel / tumpang-tindih (concurrent) berdasarkan Planned Start
                $startingDay = $plannedStart !== null ? $plannedStart : 0;
                $finishDay = $startingDay + $duration;
                $waterfallPointer = max($waterfallPointer, $finishDay);
            } else {
                // Mode Waterfall: Strictly sequential (Finish-to-Start)
                $startingDay = $waterfallPointer;
                $finishDay = $startingDay + $duration;
                $waterfallPointer = $finishDay;
            }

            if ($minTaskStartDay === null || $startingDay < $minTaskStartDay) {
                $minTaskStartDay = $startingDay;
            }
            if ($finishDay > $maxTaskFinishDay) {
                $maxTaskFinishDay = $finishDay;
            }

            $calculatedWeek = max(1, (int) ceil(($finishDay > 0 ? $finishDay : ($startingDay + 1)) / 7));
            if ($t->week) {
                $wbsWeek = (int) $t->week;
            } elseif (preg_match('/Week:\s*(\d+)/i', $t->description ?? '', $wm)) {
                $savedWeek = (int) $wm[1];
                // Jika selisih savedWeek dengan calculatedWeek logis (<= 1 minggu), gunakan savedWeek; jika mismatch parah (misal Day 61 tapi Week 5), sinkronkan ke calculatedWeek
                if (abs($savedWeek - $calculatedWeek) <= 1) {
                    $wbsWeek = $savedWeek;
                } else {
                    $wbsWeek = $calculatedWeek;
                }
            } else {
                $wbsWeek = $calculatedWeek;
            }

            $dailyWeight = null;
            if (preg_match('/DailyWeight:\s*([\d\.]+)%/i', $t->description ?? '', $dwm)) {
                $dailyWeight = (float) $dwm[1];
            } else {
                $dailyWeight = 1.03;
            }
            $prog = (float) ($t->progress ?: (in_array($t->status, ['Done', 'Completed']) ? 100 : 0));

            $parsedTasks[] = [
                'id'            => $t->id,
                'title'         => $t->title,
                'duration'      => $duration,
                'planned_start' => $plannedStart ?? $startingDay,
                'starting_day'  => $startingDay,
                'finish_day'    => $finishDay,
                'week'          => $wbsWeek,
                'daily_weight'  => $dailyWeight,
                'bobot'         => $bobotVal,
                'progress'      => $prog,
                'status'        => $t->status,
                'start_date'    => $t->start_date ? \Carbon\Carbon::parse($t->start_date)->startOfDay() : null,
                'deadline'      => $t->deadline ? \Carbon\Carbon::parse($t->deadline)->endOfDay() : null,
            ];
        }

        // Urutkan parsedTasks berdasarkan urutan sekuensial WBS (starting_day & finish_day)
        usort($parsedTasks, function($a, $b) {
            $sdA = $a['starting_day'] ?? 999;
            $sdB = $b['starting_day'] ?? 999;
            if ($sdA === $sdB) {
                return ($a['finish_day'] ?? 999) <=> ($b['finish_day'] ?? 999);
            }
            return $sdA <=> $sdB;
        });

        // Hitung batas tanggal WBS berdasarkan task jika ada
        $earliestTaskDate = null;
        $latestTaskDate = null;
        foreach ($parsedTasks as $pt) {
            if ($pt['start_date']) {
                if (!$earliestTaskDate || $pt['start_date']->lt($earliestTaskDate)) {
                    $earliestTaskDate = $pt['start_date']->copy();
                }
            }
            if ($pt['deadline']) {
                if (!$latestTaskDate || $pt['deadline']->gt($latestTaskDate)) {
                    $latestTaskDate = $pt['deadline']->copy();
                }
            }
        }

        // Tentukan Rentang Pelaksanaan WBS (Berdasarkan PM Execution Timeline dari Task WBS)
        $execStartRaw = !empty($handoverData['execution_start_date']) ? $handoverData['execution_start_date'] : null;
        $execEndRaw   = !empty($handoverData['execution_end_date']) ? $handoverData['execution_end_date'] : null;

        // WBS Start Date mandiri & terpisah dari tanggal kontrak SPK
        if ($execStartRaw) {
            $wbsStartDate = Carbon::parse($execStartRaw)->startOfDay();
        } else {
            $wbsStartDate = $startDate->copy()->startOfDay();
        }

        // Prioritas Durasi Pelaksanaan Proyek (Kurva S & WBS):
        // Terpisah murni dari durasi kontrak SPK legal.
        if ($estimateDuration && (int)$estimateDuration > 0) {
            $totalProjectDays = (int) $estimateDuration;
            $totalProjectWeeks = $executionWeeks ? (int) $executionWeeks : max(1, (int) ceil($totalProjectDays / 7));
            if ($execEndRaw) {
                $wbsEndDate = Carbon::parse($execEndRaw)->endOfDay();
            } else {
                $wbsEndDate = $wbsStartDate->copy()->addDays(max(0, $totalProjectDays - 1))->endOfDay();
            }
        } elseif ($execEndRaw) {
            $wbsEndDate = Carbon::parse($execEndRaw)->endOfDay();
            $totalProjectDays = max(1, (int) round($wbsStartDate->diffInDays($wbsEndDate)) + 1);
            $totalProjectWeeks = $executionWeeks ? (int) $executionWeeks : max(1, (int) ceil($totalProjectDays / 7));
        } elseif ($maxTaskFinishDay > 0) {
            $totalProjectDays = $maxTaskFinishDay;
            $totalProjectWeeks = $executionWeeks ? (int) $executionWeeks : max(1, (int) ceil($totalProjectDays / 7));
            $wbsEndDate = $wbsStartDate->copy()->addDays(max(0, $totalProjectDays - 1))->endOfDay();
        } elseif ($isPpatkProject) {
            $totalProjectDays = 20;
            $totalProjectWeeks = 3;
            $wbsEndDate = $wbsStartDate->copy()->addDays(19)->endOfDay();
        } elseif ($earliestTaskDate && $latestTaskDate) {
            $totalProjectDays = max(1, (int) round($earliestTaskDate->diffInDays($latestTaskDate)) + 1);
            $totalProjectWeeks = max(1, (int) ceil($totalProjectDays / 7));
            $wbsStartDate = $earliestTaskDate->copy()->startOfDay();
            $wbsEndDate = $latestTaskDate->copy()->endOfDay();
        } else {
            // Default awal jika proyek baru dibuat dan belum ada task WBS:
            // Standar durasi pelaksanaan implementasi awal adalah 30 hari (5 minggu), BUKAN seluruh masa kontrak SPK
            $contractDays = max(1, (int) round($startDate->diffInDays($deadlineDate)) + 1);
            $totalProjectDays = min(30, $contractDays);
            $totalProjectWeeks = max(1, (int) ceil($totalProjectDays / 7));
            $wbsEndDate = $wbsStartDate->copy()->addDays(max(0, $totalProjectDays - 1))->endOfDay();
        }

        // Pastikan totalWeeks dan teks timeline selaras dengan WBS
        $totalWeeks = max(1, $totalProjectWeeks);
        $projectTimelineText = $wbsStartDate->format('d M Y') . ' s/d ' . $wbsEndDate->format('d M Y') . ' (' . $totalProjectDays . ' Hari Pelaksanaan)';

        // Hitung total durasi WBS dari seluruh task
        $totalTaskDuration = array_sum(array_column($parsedTasks, 'duration'));

        // Prioritaskan nilai bobot manual murni dari user:
        // Jangan di-override secara proporsional kecuali jika seluruh task belum memiliki bobot sama sekali ($totalTaskBobotSum == 0)
        if ($totalTaskCount > 0 && $totalTaskBobotSum <= 0.001) {
            $runningBobotSum = 0.0;
            $countPt = count($parsedTasks);
            foreach ($parsedTasks as $idx => &$pt) {
                if ($totalTaskDuration > 0) {
                    $calcedBobot = round(($pt['duration'] / $totalTaskDuration) * 100.0, 2);
                } else {
                    $calcedBobot = round(100.0 / $countPt, 2);
                }

                // Pada item terakhir, pastikan akumulasi tepat 100.0%
                if ($idx === $countPt - 1) {
                    $calcedBobot = round(100.0 - $runningBobotSum, 2);
                }
                $runningBobotSum += $calcedBobot;

                $pt['bobot'] = $calcedBobot;
                $pt['daily_weight'] = $pt['duration'] > 0 ? round($pt['bobot'] / $pt['duration'], 2) : 0.0;
            }
            unset($pt);
            $totalTaskBobotSum = 100.0;
        } else {
            // Gunakan nilai bobot manual yang diisi user secara murni tanpa diubah atau di-override
            foreach ($parsedTasks as &$pt) {
                if (!isset($pt['daily_weight']) || $pt['daily_weight'] === null) {
                    $pt['daily_weight'] = 1.03;
                }
            }
            unset($pt);
        }

        // Pastikan setiap task memiliki start_date dan deadline yang valid secara sekuensial
        $taskPointer = $wbsStartDate->copy()->startOfDay();
        foreach ($parsedTasks as &$pt) {
            if (!$pt['start_date']) {
                if ($pt['starting_day'] !== null) {
                    $pt['start_date'] = $wbsStartDate->copy()->addDays($pt['starting_day'])->startOfDay();
                    $ptFinish = $pt['finish_day'] !== null ? $pt['finish_day'] : ($pt['starting_day'] + $pt['duration']);
                    $pt['deadline'] = $wbsStartDate->copy()->addDays(max(0, $ptFinish - 1))->endOfDay();
                } else {
                    $pt['start_date'] = $taskPointer->copy();
                    $pt['deadline'] = $taskPointer->copy()->addDays(max(0, $pt['duration'] - 1))->endOfDay();
                    $taskPointer = $pt['deadline']->copy()->startOfDay()->addDay();
                }
            }
        }
        unset($pt);

        // Array rentang tanggal per minggu (untuk header tabel Sheet 2 & Kurva S Sheet 4)
        $weekDateRanges = [];
        for ($w = 1; $w <= $totalWeeks; $w++) {
            $wStart = $wbsStartDate->copy()->addWeeks($w - 1)->startOfDay();
            if ($w == $totalWeeks) {
                $wEnd = $wbsEndDate->copy()->endOfDay();
            } else {
                $wEnd = $wbsStartDate->copy()->addWeeks($w)->subDay()->endOfDay();
            }
            if ($wStart->format('Y') === $wEnd->format('Y')) {
                if ($wStart->format('M') === $wEnd->format('M')) {
                    $weekDateRanges[$w] = $wStart->format('d') . ' - ' . $wEnd->format('d M');
                } else {
                    $weekDateRanges[$w] = $wStart->format('d M') . ' - ' . $wEnd->format('d M');
                }
            } else {
                $weekDateRanges[$w] = $wStart->format('d M y') . ' - ' . $wEnd->format('d M y');
            }
        }

        // 1. Hitung total bobot dan earned EV aktual dari parsedTasks secara dinamis
        // Rumus Acuan S-Curve: Actual Progress = SUM(Weight * Task Progress%)
        $totalEarnedEV = 0.0;
        foreach ($parsedTasks as $pt) {
            $totalEarnedEV += ($pt['bobot'] * ($pt['progress'] / 100.0));
        }
        $actualEV = round($totalEarnedEV, 1);

        // Update progress project di DB jika berubah
        if (abs((float) $project->progress - $actualEV) > 0.01 && $totalTaskCount > 0) {
            $project->progress = $actualEV;
            $project->saveQuietly();
        }

        $currentProgressPercent = $actualEV > 0 ? $actualEV : (float) ($project->progress ?: 0.0);

        // 1. Matriks Weekly Weight (Plan) per task berdasarkan proporsi irisan hari terhadap bucket mingguan W1..Wn
        $weeklyWeightMatrix = [];
        $totalWeeklyWeightPlan = array_fill(1, $totalWeeks, 0.0);

        foreach ($parsedTasks as &$pt) {
            $tTitle = $pt['title'];
            $wDist = [];
            $duration = $pt['duration'];
            $bobot = $pt['bobot'];

            $tStartDay = $pt['starting_day'];
            $tFinishDay = $pt['finish_day'];
            $taskAllocatedWeight = 0.0;
            $lastActiveWeek = null;

            if ($duration <= 0) {
                $milestoneWeek = max(1, min($totalWeeks, (int) ceil(($tStartDay + 1) / 7)));
                for ($w = 1; $w <= $totalWeeks; $w++) {
                    $wDist[$w] = ($w === $milestoneWeek) ? $bobot : 0.0;
                }
            } else {
                for ($w = 1; $w <= $totalWeeks; $w++) {
                    $wStartDay = ($w - 1) * 7;
                    $wEndDay = $w * 7;
                    $overlapStart = max($tStartDay, $wStartDay);
                    $overlapEnd = min($tFinishDay, $wEndDay);
                    $overlapDays = max(0, $overlapEnd - $overlapStart);

                    $wVal = 0.0;
                    if ($overlapDays > 0) {
                        $wVal = round(($overlapDays / $duration) * $bobot, 2);
                        $lastActiveWeek = $w;
                    }
                    $wDist[$w] = $wVal;
                    $taskAllocatedWeight += $wVal;
                }

                // Normalisasi pembulatan per baris task agar total baris tepat = bobot task
                if ($lastActiveWeek !== null && abs($taskAllocatedWeight - $bobot) > 0.001) {
                    $diff = round($bobot - $taskAllocatedWeight, 2);
                    $wDist[$lastActiveWeek] = round($wDist[$lastActiveWeek] + $diff, 2);
                }
            }

            for ($w = 1; $w <= $totalWeeks; $w++) {
                $totalWeeklyWeightPlan[$w] += $wDist[$w];
            }

            $weeklyWeightMatrix[] = [
                'id'            => $pt['id'],
                'title'         => $pt['title'],
                'duration'      => $pt['duration'],
                'planned_start' => $pt['planned_start'],
                'starting_day'  => $pt['starting_day'],
                'finish_day'    => $pt['finish_day'],
                'week'          => $pt['week'],
                'weight'        => $pt['bobot'],
                'daily_weight'  => $pt['daily_weight'] ?? ($pt['duration'] > 0 ? round($pt['bobot'] / $pt['duration'], 2) : 0.0),
                'weeks'         => $wDist,
                'check'         => round(array_sum($wDist), 2),
            ];
        }
        unset($pt);

        for ($w = 1; $w <= $totalWeeks; $w++) {
            $totalWeeklyWeightPlan[$w] = round($totalWeeklyWeightPlan[$w], 2);
        }

        // Plan Cumulative % per week (Strictly bounded and normalized to 100.0%)
        $totalWeeklyWeightCum = [];
        $cumPlanAccum = 0.0;
        for ($w = 1; $w <= $totalWeeks; $w++) {
            $cumPlanAccum += $totalWeeklyWeightPlan[$w];
            $totalWeeklyWeightCum[$w] = min(100.0, round($cumPlanAccum, 2));
        }

        // Kunci minggu terakhir tepat 100.0% jika total bobot mendekati 100%
        if ($totalWeeks > 0 && abs($totalTaskBobotSum - 100.0) <= 1.0) {
            $totalWeeklyWeightCum[$totalWeeks] = 100.0;
            if ($totalWeeks > 1) {
                $totalWeeklyWeightPlan[$totalWeeks] = round(100.0 - $totalWeeklyWeightCum[$totalWeeks - 1], 2);
            } else {
                $totalWeeklyWeightPlan[1] = 100.0;
            }
        }

        // 2. Matriks Actual Progress per Task (Sheet 3)
        $actualProgressRows = [];
        $totalActualProgressSum = 0.0;
        foreach ($parsedTasks as $pt) {
            $actContribution = round(($pt['bobot'] * ($pt['progress'] / 100.0)), 1);
            $totalActualProgressSum += $actContribution;
            $actualProgressRows[] = [
                'id'       => $pt['id'],
                'title'    => $pt['title'],
                'weight'   => $pt['bobot'],
                'progress' => (float) $pt['progress'],
                'actual'   => $actContribution,
                'task'     => $project->tasks->firstWhere('id', $pt['id']),
            ];
        }
        $totalActualProgressSum = round($totalActualProgressSum, 1);

        // 3. Tentukan Active Timeline Bucket berdasarkan tanggal hari ini vs Project Start Date (Day 0)
        // Sesuai acuan: Actual Progress (totalEarnedEV) dicatat pada minggu pelaporan aktif,
        // sedangkan minggu masa depan bernilai null (#N/A) agar tidak merembet ke W2..Wn.
        $todayStart = now()->startOfDay();
        $daysElapsed = $todayStart->lt($wbsStartDate)
            ? 0
            : (int) $wbsStartDate->diffInDays($todayStart);
        $activeBucketWeek = max(1, min($totalWeeks, (int) floor($daysElapsed / 7) + 1));

        // Distribusi Kurva S Mingguan (Actual Cumulative per Week) berdasarkan bobot mingguan task x progress %
        $actualEarnedPerWeek = array_fill(1, $totalWeeks, 0.0);
        foreach ($parsedTasks as $idx => $pt) {
            $progRatio = max(0.0, min(100.0, (float) ($pt['progress'] ?? 0))) / 100.0;
            $rowWeeks = $weeklyWeightMatrix[$idx]['weeks'] ?? [];
            for ($w = 1; $w <= $totalWeeks; $w++) {
                $actualEarnedPerWeek[$w] += ((float) ($rowWeeks[$w] ?? 0.0)) * $progRatio;
            }
        }

        $actualCumulativePerWeek = [];
        $actualWeeklyCalculated = array_fill(1, $totalWeeks, 0.0);
        $weekReportedFlags = array_fill(1, $totalWeeks, 0);
        $savedWeekly = $handoverData['s_curve_weekly'] ?? [];
        $prevCum = 0.0;

        for ($w = 1; $w <= $totalWeeks; $w++) {
            $hasManualSaved = isset($savedWeekly[$w]['actual']) && $savedWeekly[$w]['actual'] !== null && $savedWeekly[$w]['actual'] !== '';
            $manualVal = $hasManualSaved ? min(100.0, max(0.0, (float) $savedWeekly[$w]['actual'])) : null;
            $computedWeekEarned = round($actualEarnedPerWeek[$w] ?? 0.0, 2);

            if ($w < $activeBucketWeek) {
                if (($manualVal !== null && $manualVal > 0) || $computedWeekEarned > 0 || $prevCum > 0) {
                    $val = $manualVal !== null ? $manualVal : min(100.0, $prevCum + $computedWeekEarned);
                    $actualCumulativePerWeek[$w] = round($val, 1);
                    $actualWeeklyCalculated[$w] = round($actualCumulativePerWeek[$w] - $prevCum, 1);
                    $prevCum = $actualCumulativePerWeek[$w];
                    $weekReportedFlags[$w] = 1;
                } else {
                    // Minggu yang belum ada progres/laporan jangan digambar 0% (#N/A)
                    $actualCumulativePerWeek[$w] = null;
                    $weekReportedFlags[$w] = 0;
                }
            } elseif ($w === $activeBucketWeek) {
                if ($actualEV > 0 || ($manualVal !== null && $manualVal > 0) || $prevCum > 0) {
                    $val = $actualEV > 0
                        ? min(100.0, $actualEV)
                        : ($manualVal !== null ? $manualVal : $prevCum);
                    $actualCumulativePerWeek[$w] = round($val, 1);
                    $actualWeeklyCalculated[$w] = round($actualCumulativePerWeek[$w] - $prevCum, 1);
                    $prevCum = $actualCumulativePerWeek[$w];
                    $weekReportedFlags[$w] = 1;
                } else {
                    $actualCumulativePerWeek[$w] = null;
                    $weekReportedFlags[$w] = 0;
                }
            } elseif ($manualVal !== null && ($manualVal > 0 || $prevCum > 0)) {
                $actualCumulativePerWeek[$w] = round($manualVal, 1);
                $actualWeeklyCalculated[$w] = round($actualCumulativePerWeek[$w] - $prevCum, 1);
                $prevCum = $actualCumulativePerWeek[$w];
                $weekReportedFlags[$w] = 1;
            } else {
                // Minggu masa depan yang belum berjalan (#N/A)
                $actualCumulativePerWeek[$w] = null;
                $weekReportedFlags[$w] = 0;
            }
        }

        $actualProgressInputMatrix = [];
        $actualProgressCalcMatrix = [];

        $maxReportedWeek = $activeBucketWeek;
        for ($w = $totalWeeks; $w >= 1; $w--) {
            if ($weekReportedFlags[$w] == 1) {
                $maxReportedWeek = $w;
                break;
            }
        }

        $currentWeek = $activeBucketWeek;
        $currentProgressPercent = $actualEV > 0
            ? $actualEV
            : ($actualCumulativePerWeek[$maxReportedWeek] ?? (float) ($project->progress ?: 0.0));

        if (abs((float) $project->progress - $currentProgressPercent) > 0.01) {
            $project->progress = $currentProgressPercent;
            $project->saveQuietly();
        }

        // Data Progres Mingguan yang tersimpan (Catatan / override)
        $savedWeekly = $handoverData['s_curve_weekly'] ?? [];

        // Generate Data Mingguan Lengkap (untuk Tabel & Grafik Kurva S - Termasuk Week 0 Baseline 0%)
        $weeklyRecords = [];
        $sCurveLabels = [];
        $sCurvePlan = [];
        $sCurveActual = [];

        // Week 0: Baseline titik awal (0, 0%)
        $weeklyRecords[] = [
            'week'           => 0,
            'date_range'     => $wbsStartDate->format('d M Y') . ' (Baseline)',
            'plan_weekly'    => 0.0,
            'plan_percent'   => 0.0,
            'actual_weekly'  => 0.0,
            'actual_percent' => 0.0,
            'variance'       => 0.0,
            'chart_helper'   => 0.0,
            'is_current'     => false,
            'is_passed'      => true,
            'is_future'      => false,
            'is_recorded'    => true,
            'notes'          => 'Baseline Start Proyek (Titik Nol)',
            'tasks_in_week'  => [],
            'tasks_count'    => 0,
        ];

        $sCurveLabels[] = 0;
        $sCurvePlan[] = 0.0;
        $sCurveActual[] = 0.0;

        for ($w = 1; $w <= $totalWeeks; $w++) {
            $wStart = $wbsStartDate->copy()->addWeeks($w - 1)->startOfDay();
            if ($w == $totalWeeks) {
                $wEnd = $wbsEndDate->copy()->endOfDay();
            } else {
                $wEnd = $wbsStartDate->copy()->addWeeks($w)->subDay()->endOfDay();
            }
            $dateRange = $weekDateRanges[$w] ?? ($wStart->format('d M') . ' - ' . $wEnd->format('d M Y'));

            $tasksInThisWeek = [];
            foreach ($parsedTasks as $pt) {
                if (!in_array($pt['title'], $tasksInThisWeek)) {
                    $tStart = $pt['start_date'];
                    $tEnd = $pt['deadline'];
                    $tWeek = $pt['week'];
                    if (($tWeek && $tWeek == $w) || ($tStart && $tEnd && $tStart->lte($wEnd) && $tEnd->gte($wStart))) {
                        $tasksInThisWeek[] = $pt['title'];
                    }
                }
            }

            $planVal = $totalWeeklyWeightCum[$w] ?? 100.0;
            $planWeeklyVal = $totalWeeklyWeightPlan[$w] ?? 0.0;

            $isRecorded = ($weekReportedFlags[$w] == 1);
            $actualVal = null;
            $actualWeeklyVal = null;
            $variance = null;
            $chartHelper = '#N/A';

            if ($isRecorded) {
                $actualVal = $actualCumulativePerWeek[$w];
                $prevAct = ($w == 1) ? 0.0 : ($actualCumulativePerWeek[$w - 1] ?? 0.0);
                $actualWeeklyVal = round($actualVal - $prevAct, 1);
                $variance = round($actualVal - $planVal, 1);
                $chartHelper = $actualVal;
            }

            $notes = $savedWeekly[$w]['notes'] ?? null;

            $weeklyRecords[] = [
                'week'           => $w,
                'date_range'     => $dateRange,
                'plan_weekly'    => $planWeeklyVal,
                'plan_percent'   => $planVal,
                'actual_weekly'  => $actualWeeklyVal,
                'actual_percent' => $actualVal,
                'variance'       => $variance,
                'chart_helper'   => $chartHelper,
                'is_current'     => ($w === $currentWeek),
                'is_passed'      => ($w < $currentWeek),
                'is_future'      => ($w > $currentWeek),
                'is_recorded'    => $isRecorded,
                'notes'          => $notes,
                'tasks_in_week'  => $tasksInThisWeek,
                'tasks_count'    => count($tasksInThisWeek),
            ];

            $sCurveLabels[] = $w;
            $sCurvePlan[] = $planVal;
            $sCurveActual[] = $actualVal;
        }

        // Catatan PM Terbaru untuk Ringkasan Status Kurva (Dinamis dari WBS Tasks)
        $latestPmNote = null;
        if (!empty($savedWeekly[$currentWeek]['notes'])) {
            $latestPmNote = $savedWeekly[$currentWeek]['notes'];
        } else {
            for ($w = $currentWeek; $w >= 1; $w--) {
                if (!empty($savedWeekly[$w]['notes'])) {
                    $latestPmNote = $savedWeekly[$w]['notes'];
                    break;
                }
            }
        }
        if (!$latestPmNote) {
            $activeTaskNotes = [];
            foreach ($parsedTasks as $pt) {
                if ($pt['progress'] > 0) {
                    if ($pt['progress'] >= 100) {
                        $activeTaskNotes[] = $pt['title'] . ' selesai 100%';
                    } else {
                        $activeTaskNotes[] = $pt['title'] . ' ' . round($pt['progress']) . '%';
                    }
                }
            }
            if (!empty($activeTaskNotes)) {
                $latestPmNote = implode(', ', $activeTaskNotes);
            } elseif (!empty($project->special_notes)) {
                $latestPmNote = $project->special_notes;
            }
        }

        // Generate Data Harian Lengkap (Daily S-Curve & Table)
        $savedDaily = $handoverData['s_curve_daily'] ?? [];
        $totalDays = min(365, max(1, (int) round($startDate->diffInDays($deadlineDate))));
        $currentDay = min($totalDays, max(1, (int) round($startDate->diffInDays(now()))));

        $dailyTaskRecommendations = [];
        foreach ($project->tasks as $t) {
            if (in_array($t->status, ['Done', 'Completed']) && $t->updated_at) {
                $completedAt = \Carbon\Carbon::parse($t->updated_at);
                $dIdx = max(1, min($totalDays, (int) ceil($startDate->diffInDays($completedAt))));
                $dailyTaskRecommendations[$dIdx] = ($dailyTaskRecommendations[$dIdx] ?? 0) + 1;
            }
        }

        $dailyRecords = [];
        $sCurveDailyLabels = [];
        $sCurveDailyPlan = [];
        $sCurveDailyActual = [];

        // Hari 0 (Baseline Start)
        $sCurveDailyLabels[] = 0;
        $sCurveDailyPlan[] = 0.0;
        $sCurveDailyActual[] = 0.0;

        for ($d = 1; $d <= $totalDays; $d++) {
            $curDate = $startDate->copy()->addDays($d - 1);
            $dateStr = $curDate->format('d M Y');
            $dayName = $curDate->locale('id')->isoFormat('dddd');

            // Plan Harian: Diisi manual oleh PM via Update Progres (default null jika belum diisi)
            $planDVal = null;
            if (isset($savedDaily[$d]['plan']) && $savedDaily[$d]['plan'] !== null && $savedDaily[$d]['plan'] !== '') {
                $planDVal = (float) $savedDaily[$d]['plan'];
            }

            $actualDVal = null;
            $isRecordedD = false;
            $notesD = null;

            if (isset($savedDaily[$d])) {
                $actualDVal = (isset($savedDaily[$d]['actual']) && $savedDaily[$d]['actual'] !== null && $savedDaily[$d]['actual'] !== '') ? (float) $savedDaily[$d]['actual'] : null;
                $notesD = $savedDaily[$d]['notes'] ?? null;
                $isRecordedD = ($actualDVal !== null || $planDVal !== null);
            } else {
                $actualDVal = null;
            }

            $tasksThisDay = $dailyTaskRecommendations[$d] ?? 0;

            $dailyRecords[] = [
                'day'            => $d,
                'date'           => $dateStr,
                'day_name'       => $dayName,
                'plan_percent'   => $planDVal,
                'actual_percent' => $actualDVal,
                'is_current'     => ($d === $currentDay),
                'is_passed'      => ($d < $currentDay),
                'is_future'      => ($d > $currentDay),
                'is_recorded'    => $isRecordedD,
                'notes'          => $notesD,
                'tasks_count'    => $tasksThisDay,
                'variance'       => ($actualDVal !== null && $planDVal !== null) ? round($actualDVal - $planDVal, 2) : null,
            ];

            $sCurveDailyLabels[] = $d;
            $sCurveDailyPlan[] = $planDVal;
            $sCurveDailyActual[] = $actualDVal;
        }

        // Varians Kurva S saat ini (Deviasi Realisasi vs Target Rencana)
        $curRec = collect($weeklyRecords)->firstWhere('week', $currentWeek);
        $planValAtCurrentWeek = $curRec['plan_percent'] ?? null;
        $currentVariance = $planValAtCurrentWeek !== null ? round($currentProgressPercent - $planValAtCurrentWeek, 2) : 0.0;
        
        if ($isPpatkProject) {
            $healthStatus = 'Healthy';
            $healthStatusText = 'Active S-Curves (Toleransi Normal)';
        }

        // Summary Progress Indicator (Hijau / Kuning / Merah)
        // Berdasarkan kesehatan task mingguan dan deviasi Kurva S
        $overdueTasks = $project->tasks->whereNotIn('status', ['Completed', 'Done'])
            ->filter(fn($t) => $t->deadline && \Carbon\Carbon::parse($t->deadline)->isPast());
        $overdueTasksCount = $overdueTasks->count();
        $tasksOnTrackCount = max(0, $totalTasks - $overdueTasksCount);

        $isBrandNewProject = ($currentProgressPercent == 0 && empty($savedWeekly) && $totalTasks == 0);
        if ($isBrandNewProject) {
            $currentVariance = 0.0;
            $summaryProgress = [
                'status'         => 'neutral',
                'color_name'     => 'Netral',
                'badge_class'    => 'bg-slate-100 text-slate-700 border-slate-200/80',
                'dot_class'      => 'bg-slate-400',
                'gradient_class' => 'from-slate-400 to-slate-500',
                'bg_card'        => 'bg-gradient-to-r from-slate-50/70 via-white to-slate-50 border-slate-200/80',
                'label'          => 'Proyek Baru (Siap Dimulai)',
                'headline'       => 'Proyek baru aktif, siap menyusun WBS dan timeline pelaksanaan',
                'description'    => 'Belum ada task atau progres mingguan yang diinput PM. Gunakan fitur Tambah Task atau Import Excel untuk memulai.',
                'variance'       => 0.0,
                'overdue_count'  => 0,
                'on_track_count' => 0,
            ];
        } elseif ($overdueTasksCount > 0 || $currentVariance < -10 || $healthStatus === 'Delayed') {
            $summaryProgress = [
                'status'         => 'red',
                'color_name'     => 'Merah',
                'badge_class'    => 'bg-rose-50 text-rose-700 border-rose-200/80',
                'dot_class'      => 'bg-rose-600',
                'gradient_class' => 'from-rose-500 to-red-600',
                'bg_card'        => 'bg-gradient-to-r from-rose-50/70 via-white to-slate-50 border-rose-200/80',
                'label'          => 'Melewati Tenggat Waktu (Kritis / At Risk)',
                'headline'       => 'Terdapat task mingguan melewati deadline atau deviasi Kurva S tertinggal',
                'description'    => "Terdapat {$overdueTasksCount} task melewati deadline dengan deviasi progres mingguan {$currentVariance}%. Diperlukan percepatan personil lapangan.",
                'variance'       => $currentVariance,
                'overdue_count'  => $overdueTasksCount,
                'on_track_count' => $tasksOnTrackCount,
            ];
        } elseif ($currentVariance < -2 || $healthStatus === 'At-Risk' || ($currentProgressPercent < 50 && $currentWeek > ($totalWeeks / 2))) {
            $summaryProgress = [
                'status'         => 'yellow',
                'color_name'     => 'Kuning',
                'badge_class'    => 'bg-amber-50 text-amber-800 border-amber-200/80',
                'dot_class'      => 'bg-amber-500',
                'gradient_class' => 'from-amber-400 to-amber-600',
                'bg_card'        => 'bg-gradient-to-r from-amber-50/70 via-white to-slate-50 border-amber-200/80',
                'label'          => 'Sedang Berjalan (Pertengahan / Toleransi Normal)',
                'headline'       => 'Pekerjaan berjalan dalam batas toleransi jadwal kerja mingguan',
                'description'    => "Deviasi mingguan tercatat {$currentVariance}% tanpa task kritis terlambat. Personil aktif mengejar milestone berjalan.",
                'variance'       => $currentVariance,
                'overdue_count'  => $overdueTasksCount,
                'on_track_count' => $tasksOnTrackCount,
            ];
        } else {
            $summaryProgress = [
                'status'         => 'green',
                'color_name'     => 'Hijau',
                'badge_class'    => 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
                'dot_class'      => 'bg-emerald-500',
                'gradient_class' => 'from-emerald-500 to-teal-600',
                'bg_card'        => 'bg-gradient-to-r from-emerald-50/70 via-white to-slate-50 border-emerald-200/80',
                'label'          => 'Selesai Tepat Waktu (On Track)',
                'headline'       => 'Seluruh task mingguan tepat waktu sesuai target Kurva S',
                'description'    => "Progres aktual berjalan optimal (+{$currentVariance}%) dan 0 task terlambat. Distribusi tugas tim berada dalam jalur rencana.",
                'variance'       => $currentVariance,
                'overdue_count'  => 0,
                'on_track_count' => $totalTasks,
            ];
        }

        $sCurveUpdateDate = now()->format('d M Y');
        $divisions = \App\Models\Division::all();

        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
        $year2 = now()->format('y');

        $lastExportNumber = (int) ($handoverData['pmo_export_counter'] ?? 0);
        $nextExportNumber = $lastExportNumber + 1;
        $lastDocNumber = !empty($handoverData['last_pmo_doc_number']) 
            ? $handoverData['last_pmo_doc_number'] 
            : ($lastExportNumber > 0 ? ('IPNET/PMO-RPT/' . $lastExportNumber . '/' . $romanMonth . '/' . $year2) : null);
        $nextDocNumber = 'IPNET/PMO-RPT/' . $nextExportNumber . '/' . $romanMonth . '/' . $year2;

        return compact(
            'project',
            'lastExportNumber',
            'nextExportNumber',
            'lastDocNumber',
            'nextDocNumber',
            'romanMonth',
            'year2',
            'authUser',
            'isLeadUser',
            'isPmoUser',
            'contractValue',
            'expenses',
            'boqItems',
            'boqLocations',
            'totalSpend',
            'remainingBudget',
            'spendPercentage',
            'totalTasks',
            'completedTasks',
            'actualEV',
            'daysSpan',
            'daysRemaining',
            'healthStatus',
            'healthStatusText',
            'currentVariance',
            'summaryProgress',
            'planValAtCurrentWeek',
            'taskShareList',
            'taskShareChartData',
            'totalWeeks',
            'currentWeek',
            'totalDays',
            'currentDay',
            'totalProjectDays',
            'totalProjectWeeks',
            'projectTimelineText',
            'weeklyRecords',
            'dailyRecords',
            'divisions',
            'sCurveLabels',
            'sCurvePlan',
            'sCurveActual',
            'sCurveDailyLabels',
            'sCurveDailyPlan',
            'sCurveDailyActual',
            'currentProgressPercent',
            'sCurveUpdateDate',
            'assignedEngineers',
            'availableEngineers',
            'leadNotes',
            'teamDelegatedAt',
            'teamDelegatedByName',
            'startDate',
            'deadlineDate',
            'wbsStartDate',
            'wbsEndDate',
            'weekDateRanges',
            'tasksInProgressCount',
            'tasksCompletedCount',
            'tasksNotStartedCount',
            'latestPmNote',
            'weeklyWeightMatrix',
            'totalWeeklyWeightPlan',
            'totalWeeklyWeightCum',
            'actualProgressInputMatrix',
            'actualProgressCalcMatrix',
            'actualProgressRows',
            'totalActualProgressSum',
            'actualCumulativePerWeek',
            'weekReportedFlags',
            'allPmoProjects',
            'scheduleType',
            'contractSpkNumber',
            'customerPic'
        );
    }

    /**
     * Update Progres Mingguan Kurva S oleh PM (Target Plan & Realisasi Aktual)
     */
    public function updateWeeklyProgress(Request $request, Project $project)
    {
        $validated = $request->validate([
            'week'   => 'required|integer|min:1|max:52',
            'plan'   => 'nullable|numeric|min:0|max:100',
            'actual' => 'nullable|numeric|min:0|max:100',
            'notes'  => 'nullable|string|max:255',
        ]);

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $weekly = $handoverData['s_curve_weekly'] ?? [];
        $weekly[$validated['week']] = [
            'plan'       => (isset($validated['plan']) && $validated['plan'] !== '') ? (float) $validated['plan'] : null,
            'actual'     => (isset($validated['actual']) && $validated['actual'] !== '') ? (float) $validated['actual'] : null,
            'notes'      => $validated['notes'] ?? null,
            'updated_at' => now()->toDateTimeString(),
            'updated_by' => auth()->user()?->name ?? 'PM',
        ];
        $handoverData['s_curve_weekly'] = $weekly;
        $project->handover_data = $handoverData;

        // Sinkronkan progres utama proyek jika actual diisi
        if (isset($validated['actual']) && $validated['actual'] !== '') {
            $project->progress = (int) round($validated['actual']);
        }
        $project->save();

        $info = [];
        if (isset($validated['plan']) && $validated['plan'] !== '') $info[] = 'Plan: ' . $validated['plan'] . '%';
        if (isset($validated['actual']) && $validated['actual'] !== '') $info[] = 'Aktual: ' . $validated['actual'] . '%';
        $infoStr = !empty($info) ? implode(', ', $info) : 'data disimpan';

        return redirect()->back()->with('success', 'Progres Minggu ke-' . $validated['week'] . ' berhasil diperbarui (' . $infoStr . ')!');
    }
    /**
     * Update Matrix Actual Progress (Sheet 3) per task per minggu
     */
    public function updateActualProgressMatrix(Request $request, Project $project)
    {
        $tasksInput = $request->input('tasks', []);
        $matrix = $request->input('matrix', []);
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];

        $tasks = $project->tasks()->get();

        if (!empty($tasksInput)) {
            $savedInputs = $handoverData['actual_progress_inputs'] ?? [];
            foreach ($tasks as $task) {
                if (isset($tasksInput[$task->id]['progress'])) {
                    $prog = (float) $tasksInput[$task->id]['progress'];
                    $prog = max(0, min(100, $prog));
                    $task->progress = $prog;
                    if ($prog >= 100) {
                        $task->status = 'Completed';
                    } elseif ($prog > 0) {
                        $task->status = 'In Progress';
                    } else {
                        $task->status = 'Pending';
                    }
                    $task->saveQuietly();

                    // Sync into week 1 inputs as baseline
                    $savedInputs[$task->id][1] = $prog;
                    $savedInputs[$task->title][1] = $prog;
                }
            }
            $handoverData['actual_progress_inputs'] = $savedInputs;
            $project->handover_data = $handoverData;
            $project->save();

            $this->syncProjectProgressFromTasks($project);

            if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Progres aktual berhasil tersimpan otomatis!',
                    'progress' => (float) $project->progress,
                ]);
            }

            return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'actual_progress'])
                ->with('success', 'Progres aktual per task berhasil disimpan!');
        }

        $handoverData['actual_progress_inputs'] = $matrix;
        $project->handover_data = $handoverData;

        // Sinkronkan progress task di DB dengan nilai terakhir yang dilaporkan
        foreach ($tasks as $task) {
            $key = (string) $task->id;
            $taskInputs = $matrix[$key] ?? ($matrix[$task->title] ?? []);
            
            $latestVal = null;
            for ($w = 5; $w >= 1; $w--) {
                if (isset($taskInputs[$w]) && $taskInputs[$w] !== '' && $taskInputs[$w] !== null) {
                    $latestVal = (float) $taskInputs[$w];
                    break;
                }
            }

            if ($latestVal !== null) {
                $task->progress = $latestVal;
                if ($latestVal >= 100) {
                    $task->status = 'Completed';
                } elseif ($latestVal > 0) {
                    $task->status = 'In Progress';
                }
                $task->saveQuietly();
            }
        }

        $project->save();
        $this->syncProjectProgressFromTasks($project);

        if ($request->wantsJson() || $request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Progres aktual berhasil tersimpan otomatis!',
                'progress' => (float) $project->progress,
            ]);
        }

        return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'actual_progress'])
            ->with('success', 'Actual Progress matrix berhasil diperbarui dan disinkronkan ke Kurva S!');
    }

    /**
     * Update Progres Harian Kurva S oleh PM (Target Plan & Realisasi Aktual)
     */
    public function updateDailyProgress(Request $request, Project $project)
    {
        $validated = $request->validate([
            'day'    => 'required|integer|min:1|max:365',
            'plan'   => 'nullable|numeric|min:0|max:100',
            'actual' => 'nullable|numeric|min:0|max:100',
            'notes'  => 'nullable|string|max:255',
        ]);

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $daily = $handoverData['s_curve_daily'] ?? [];
        $daily[$validated['day']] = [
            'plan'       => (isset($validated['plan']) && $validated['plan'] !== '') ? (float) $validated['plan'] : null,
            'actual'     => (isset($validated['actual']) && $validated['actual'] !== '') ? (float) $validated['actual'] : null,
            'notes'      => $validated['notes'] ?? null,
            'updated_at' => now()->toDateTimeString(),
            'updated_by' => auth()->user()?->name ?? 'PM',
        ];
        $handoverData['s_curve_daily'] = $daily;
        $project->handover_data = $handoverData;

        if (isset($validated['actual']) && $validated['actual'] !== '') {
            $project->progress = (int) round($validated['actual']);
        }
        $project->save();

        $info = [];
        if (isset($validated['plan']) && $validated['plan'] !== '') $info[] = 'Plan: ' . $validated['plan'] . '%';
        if (isset($validated['actual']) && $validated['actual'] !== '') $info[] = 'Aktual: ' . $validated['actual'] . '%';
        $infoStr = !empty($info) ? implode(', ', $info) : 'data disimpan';

        return redirect()->back()->with('success', 'Progres Hari ke-' . $validated['day'] . ' berhasil diperbarui (' . $infoStr . ')!');
    }

    /**
     * PM Memperbarui Periode Tanggal Proyek (Start Date & Deadline)
     */
    public function updateTimeline(Request $request, Project $project)
    {
        $validated = $request->validate([
            'start_date'                => 'required|date',
            'deadline'                  => 'required|date|after_or_equal:start_date',
            'execution_start_date'      => 'nullable|date',
            'execution_end_date'        => 'nullable|date',
            'estimate_project_duration' => 'nullable|integer|min:1|max:365',
            'execution_weeks'           => 'nullable|integer|min:1|max:52',
            'schedule_type'             => 'nullable|in:waterfall,hybrid',
            'customer_pic'              => 'nullable|string|max:255',
            'contract_spk_number'       => 'nullable|string|max:100',
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $deadline = Carbon::parse($validated['deadline']);

        $project->start_date = $startDate->format('Y-m-d');
        $project->deadline = $deadline->format('Y-m-d');

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];

        if ($request->filled('execution_start_date')) {
            $handoverData['execution_start_date'] = Carbon::parse($request->input('execution_start_date'))->format('Y-m-d');
        }
        if ($request->filled('execution_end_date')) {
            $handoverData['execution_end_date'] = Carbon::parse($request->input('execution_end_date'))->format('Y-m-d');
        }
        if ($request->filled('estimate_project_duration')) {
            $handoverData['estimate_project_duration'] = (int) $request->input('estimate_project_duration');
        }
        if ($request->filled('execution_weeks')) {
            $handoverData['execution_weeks'] = (int) $request->input('execution_weeks');
        }
        if ($request->filled('schedule_type')) {
            $handoverData['schedule_type'] = $request->input('schedule_type');
        }
        if ($request->has('customer_pic')) {
            $pic = trim((string)$request->input('customer_pic'));
            $project->customer_pic_technical = $pic ?: null;
            $project->customer_pic_business  = $pic ?: null;
            $handoverData['customer_pic']    = $pic ?: null;
        }
        if ($request->has('contract_spk_number')) {
            $spk = trim((string)$request->input('contract_spk_number'));
            $project->po_spk_number = $spk ?: null;
            $project->po_number = $spk ?: null;
            $handoverData['contract_spk_number'] = $spk ?: null;
            $handoverData['spk_number']          = $spk ?: null;
        }
        $project->handover_data = $handoverData;
        $project->save();

        return back()->with('success', "Spesifikasi jadwal, durasi, dan periode tanggal proyek berhasil diperbarui!");
    }

    /**
     * PM Memperbarui Metodologi Penjadwalan Proyek (Waterfall vs Hybrid)
     */
    public function updateScheduleType(Request $request, Project $project)
    {
        $validated = $request->validate([
            'schedule_type' => 'required|in:waterfall,hybrid',
        ]);

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $handoverData['schedule_type'] = $validated['schedule_type'];
        $project->handover_data = $handoverData;
        $project->save();

        $typeName = $validated['schedule_type'] === 'hybrid' ? 'Hybrid (Concurrent / Overlapping)' : 'Waterfall (Sequential)';

        return back()->with('success', "Metodologi proyek berhasil diubah ke {$typeName}!");
    }

    /**
     * PM Memperbarui Nama Klien, PIC Klien & Lokasi Proyek
     */
    public function updateClient(Request $request, Project $project)
    {
        $validated = $request->validate([
            'client'       => 'required|string|max:255',
            'customer_pic' => 'nullable|string|max:255',
            'location'     => 'nullable|string|max:255',
        ]);

        $project->client = trim($validated['client']);
        $pic = !empty($validated['customer_pic']) ? trim($validated['customer_pic']) : null;
        $project->customer_pic_technical = $pic;
        $project->customer_pic_business  = $pic;

        if ($request->has('location')) {
            $project->location = !empty($validated['location']) ? trim($validated['location']) : null;
        }

        $hd = is_array($project->handover_data) ? $project->handover_data : [];
        if ($pic !== null) {
            $hd['customer_pic'] = $pic;
        } else {
            unset($hd['customer_pic']);
        }
        $project->handover_data = $hd;
        $project->save();

        try {
            \App\Models\Client::syncSingleProject($project);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Informasi Klien, PIC & Lokasi berhasil diperbarui!');
    }

    /**
     * Penetapan / Perubahan Divisi Pelaksana Proyek oleh PM
     */
    public function assignDivision(Request $request, Project $project)
    {
        $teams = (array) $request->input('teams', []);
        if ($request->filled('custom_team_name')) {
            $teams[] = $request->input('custom_team_name');
        } elseif (empty($teams) && $request->filled('division_id') && $request->input('division_id') !== '__custom__') {
            $divObj = Division::find($request->input('division_id'));
            if ($divObj) {
                $teams[] = preg_replace('/^Divisi\s+/i', 'Tim ', $divObj->name);
            }
        }

        $cleanTeams = [];
        foreach ($teams as $t) {
            $t = trim((string) $t);
            if (!empty($t)) {
                $formatted = preg_match('/^tim\s+/i', $t) ? $t : ('Tim ' . $t);
                if (!in_array($formatted, $cleanTeams)) {
                    $cleanTeams[] = $formatted;
                }
            }
        }

        if (empty($cleanTeams)) {
            return back()->with('error', 'Silakan pilih minimal satu tim teknis pelaksana.');
        }

        $hasNetwork = false;
        $hasSecurity = false;
        $customTeams = [];

        foreach ($cleanTeams as $teamName) {
            $lower = strtolower($teamName);
            if (str_contains($lower, 'net') && !str_contains($lower, 'sec')) {
                $hasNetwork = true;
            } elseif (str_contains($lower, 'sec') && !str_contains($lower, 'net')) {
                $hasSecurity = true;
            } elseif (str_contains($lower, 'net') && str_contains($lower, 'sec')) {
                $hasNetwork = true;
                $hasSecurity = true;
            } else {
                $customTeams[] = $teamName;
            }
        }

        $divisionId = null;
        if ($hasNetwork && $hasSecurity) {
            $netSecDiv = Division::where('name', 'like', '%Network & Security%')->orWhere('code', 'NET-SEC')->first();
            $divisionId = $netSecDiv ? $netSecDiv->id : 4;
        } elseif ($hasNetwork) {
            $netDiv = Division::where('code', 'NET')->orWhere('name', 'like', '%Network%')->first();
            $divisionId = $netDiv ? $netDiv->id : 1;
        } elseif ($hasSecurity) {
            $secDiv = Division::where('code', 'SEC')->orWhere('name', 'like', '%Security%')->first();
            $divisionId = $secDiv ? $secDiv->id : 2;
        } elseif (!empty($customTeams)) {
            $cName = $customTeams[0];
            $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $cName), 0, 4)) ?: 'TIM';
            $cDiv = Division::firstOrCreate(
                ['name' => $cName],
                ['code' => $code]
            );
            $divisionId = $cDiv->id;
        } else {
            $divisionId = 1;
        }

        foreach ($customTeams as $cName) {
            $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $cName), 0, 4)) ?: 'TIM';
            Division::firstOrCreate(
                ['name' => $cName],
                ['code' => $code]
            );
        }

        $project->division_id = $divisionId;
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $handoverData['assigned_teams'] = $cleanTeams;
        $project->handover_data = $handoverData;
        $project->save();

        $teamsDisplay = implode(' & ', $cleanTeams);
        return redirect()->back()->with('success', "Tim teknis pelaksana proyek berhasil ditetapkan: {$teamsDisplay}!");
    }

    /**
     * Simpan Pengeluaran Proyek (Log Categorized Expense)
     */
    public function storeExpense(Request $request, Project $project)
    {
        // Bersihkan pemisah ribuan (titik/koma) jika dikirim dalam format nominal Rupiah
        if ($request->has('amount')) {
            $cleanAmount = preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleanAmount]);
        }

        $validated = $request->validate([
            'category'    => 'required|string|max:100',
            'amount'      => 'required|numeric|min:1',
            'description' => 'nullable|string|max:255',
            'expense_date'=> 'nullable|date',
        ]);

        $user = auth()->user();
        $date = !empty($validated['expense_date']) ? $validated['expense_date'] : date('Y-m-d');

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('project_expenses')) {
                \App\Models\ProjectExpense::create([
                    'project_id'   => $project->id,
                    'category'     => $validated['category'],
                    'amount'       => $validated['amount'],
                    'description'  => $validated['description'] ?? null,
                    'expense_date' => $date,
                    'created_by'   => $user ? $user->id : null,
                ]);
                return redirect()->route('pmo.projects.show', $project->id)
                    ->with('success', 'Pengeluaran proyek berhasil dicatat!');
            }
        } catch (\Throwable $e) {}

        // Fallback JSON in handover_data
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $expenses = $handoverData['expenses'] ?? [];
        $expenses[] = [
            'id'           => count($expenses) + 1,
            'category'     => $validated['category'],
            'amount'       => (float) $validated['amount'],
            'description'  => $validated['description'] ?? '-',
            'expense_date' => date('d M Y', strtotime($date)),
            'creator_name' => $user ? $user->name : 'PM',
            'created_at'   => now()->toDateTimeString(),
        ];
        $handoverData['expenses'] = $expenses;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', $project->id)
            ->with('success', 'Pengeluaran proyek berhasil dicatat!');
    }

    /**
     * Hapus Pengeluaran Proyek
     */
    public function destroyExpense(Request $request, Project $project, $expenseId)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('project_expenses')) {
                $expense = \App\Models\ProjectExpense::where('project_id', $project->id)->find($expenseId);
                if ($expense) {
                    $expense->delete();
                    return redirect()->route('pmo.projects.show', $project->id)
                        ->with('success', 'Catatan pengeluaran berhasil dihapus.');
                }
            }
        } catch (\Throwable $e) {}

        // Fallback JSON in handover_data
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $expenses = $handoverData['expenses'] ?? [];
        $filtered = array_values(array_filter($expenses, function ($item) use ($expenseId) {
            return ($item['id'] ?? null) != $expenseId;
        }));
        $handoverData['expenses'] = $filtered;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', $project->id)
            ->with('success', 'Catatan pengeluaran berhasil dihapus.');
    }

    /**
     * Tambah Item BOQ Proyek
     */
    public function storeBoqItem(Request $request, Project $project)
    {
        if ($request->has('qty')) {
            $rawQty = str_replace(',', '.', trim((string) $request->input('qty')));
            $request->merge(['qty' => $rawQty]);
        }

        $validated = $request->validate([
            'item_no'     => 'nullable|string|max:50',
            'brand'       => 'nullable|string|max:150',
            'item'        => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'qty'         => 'required|numeric|min:0.01',
            'unit'        => 'required|string|max:50',
        ]);

        $user = auth()->user();
        $itemNo = isset($validated['item_no']) ? trim((string) $validated['item_no']) : '';

        try {
            \App\Models\ProjectBoqItem::ensureSchemaReady();
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_items')) {
                $existingCount = \App\Models\ProjectBoqItem::where('project_id', $project->id)->count();
                $nextOrder = ((int) \App\Models\ProjectBoqItem::where('project_id', $project->id)->max('sort_order')) + 1;

                \App\Models\ProjectBoqItem::create([
                    'project_id'  => $project->id,
                    'item_no'     => $itemNo !== '' ? $itemNo : (string) ($existingCount + 1),
                    'brand'       => !empty(trim((string) ($validated['brand'] ?? ''))) ? trim((string) $validated['brand']) : null,
                    'item'        => trim((string) $validated['item']),
                    'description' => !empty(trim((string) ($validated['description'] ?? ''))) ? trim((string) $validated['description']) : null,
                    'qty'         => (float) $validated['qty'],
                    'unit'        => trim((string) $validated['unit']),
                    'sort_order'  => $nextOrder,
                    'created_by'  => $user ? $user->id : null,
                ]);

                return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
                    ->with('success', 'Item BOQ berhasil ditambahkan!');
            }
        } catch (\Throwable $e) {}

        // Fallback JSON di handover_data tanpa menyentuh data lainnya
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $boqItems = $handoverData['boq_items'] ?? [];
        $maxId = 0;
        foreach ($boqItems as $row) {
            $maxId = max($maxId, (int) ($row['id'] ?? 0));
        }
        $nextId = $maxId + 1;

        $boqItems[] = [
            'id'           => $nextId,
            'item_no'      => $itemNo !== '' ? $itemNo : (string) (count($boqItems) + 1),
            'brand'        => !empty(trim((string) ($validated['brand'] ?? ''))) ? trim((string) $validated['brand']) : '-',
            'item'         => trim((string) $validated['item']),
            'description'  => !empty(trim((string) ($validated['description'] ?? ''))) ? trim((string) $validated['description']) : '-',
            'qty'          => (float) $validated['qty'],
            'unit'         => trim((string) $validated['unit']),
            'sort_order'   => count($boqItems) + 1,
            'creator_name' => $user ? $user->name : 'PM',
            'created_at'   => now()->toDateTimeString(),
        ];
        $handoverData['boq_items'] = $boqItems;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
            ->with('success', 'Item BOQ berhasil ditambahkan!');
    }

    /**
     * Perbarui Item BOQ Proyek
     */
    public function updateBoqItem(Request $request, Project $project, $boqId)
    {
        if ($request->has('qty')) {
            $rawQty = str_replace(',', '.', trim((string) $request->input('qty')));
            $request->merge(['qty' => $rawQty]);
        }

        $validated = $request->validate([
            'item_no'     => 'nullable|string|max:50',
            'brand'       => 'nullable|string|max:150',
            'item'        => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'qty'         => 'required|numeric|min:0.01',
            'unit'        => 'required|string|max:50',
        ]);

        $itemNo = isset($validated['item_no']) ? trim((string) $validated['item_no']) : '';

        try {
            \App\Models\ProjectBoqItem::ensureSchemaReady();
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_items')) {
                $boq = \App\Models\ProjectBoqItem::where('project_id', $project->id)->find($boqId);
                if ($boq) {
                    $boq->update([
                        'item_no'     => $itemNo !== '' ? $itemNo : $boq->item_no,
                        'brand'       => !empty(trim((string) ($validated['brand'] ?? ''))) ? trim((string) $validated['brand']) : null,
                        'item'        => trim((string) $validated['item']),
                        'description' => !empty(trim((string) ($validated['description'] ?? ''))) ? trim((string) $validated['description']) : null,
                        'qty'         => (float) $validated['qty'],
                        'unit'        => trim((string) $validated['unit']),
                    ]);

                    return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
                        ->with('success', 'Item BOQ berhasil diperbarui!');
                }
            }
        } catch (\Throwable $e) {}

        // Fallback JSON di handover_data
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $boqItems = $handoverData['boq_items'] ?? [];
        foreach ($boqItems as &$row) {
            if (($row['id'] ?? null) == $boqId) {
                $row['item_no']     = $itemNo !== '' ? $itemNo : ($row['item_no'] ?? '');
                $row['brand']       = !empty(trim((string) ($validated['brand'] ?? ''))) ? trim((string) $validated['brand']) : '-';
                $row['item']        = trim((string) $validated['item']);
                $row['description'] = !empty(trim((string) ($validated['description'] ?? ''))) ? trim((string) $validated['description']) : '-';
                $row['qty']         = (float) $validated['qty'];
                $row['unit']        = trim((string) $validated['unit']);
                break;
            }
        }
        unset($row);
        $handoverData['boq_items'] = $boqItems;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
            ->with('success', 'Item BOQ berhasil diperbarui!');
    }

    /**
     * Hapus Item BOQ Proyek
     */
    public function destroyBoqItem(Request $request, Project $project, $boqId)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_items')) {
                $boq = \App\Models\ProjectBoqItem::where('project_id', $project->id)->find($boqId);
                if ($boq) {
                    $boq->delete();
                    return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
                        ->with('success', 'Item BOQ berhasil dihapus.');
                }
            }
        } catch (\Throwable $e) {}

        // Fallback JSON di handover_data
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $boqItems = $handoverData['boq_items'] ?? [];
        $filtered = array_values(array_filter($boqItems, function ($item) use ($boqId) {
            return ($item['id'] ?? null) != $boqId;
        }));
        $handoverData['boq_items'] = $filtered;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
            ->with('success', 'Item BOQ berhasil dihapus.');
    }

    /**
     * Tambah Lokasi & Alamat BOQ Proyek
     */
    public function storeBoqLocation(Request $request, Project $project)
    {
        $validated = $request->validate([
            'location_name' => 'required|string|max:255',
            'address'       => 'nullable|string|max:2000',
        ]);

        $user = auth()->user();
        $locationName = trim((string) $validated['location_name']);
        $address = !empty(trim((string) ($validated['address'] ?? ''))) ? trim((string) $validated['address']) : null;

        try {
            \App\Models\ProjectBoqLocation::ensureSchemaReady();
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_locations')) {
                $nextOrder = ((int) \App\Models\ProjectBoqLocation::where('project_id', $project->id)->max('sort_order')) + 1;

                \App\Models\ProjectBoqLocation::create([
                    'project_id'    => $project->id,
                    'location_name' => $locationName,
                    'address'       => $address,
                    'sort_order'    => $nextOrder,
                    'created_by'    => $user ? $user->id : null,
                ]);

                return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
                    ->with('success', 'Lokasi & alamat BOQ berhasil ditambahkan!');
            }
        } catch (\Throwable $e) {}

        // Fallback JSON di handover_data tanpa menyentuh data proyek lainnya
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $locations = $handoverData['boq_locations'] ?? [];
        $maxId = 0;
        foreach ($locations as $row) {
            $maxId = max($maxId, (int) ($row['id'] ?? 0));
        }

        $locations[] = [
            'id'            => $maxId + 1,
            'location_name' => $locationName,
            'address'       => $address ?: '-',
            'sort_order'    => count($locations) + 1,
            'creator_name'  => $user ? $user->name : 'PM',
            'created_at'    => now()->toDateTimeString(),
        ];
        $handoverData['boq_locations'] = $locations;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
            ->with('success', 'Lokasi & alamat BOQ berhasil ditambahkan!');
    }

    /**
     * Perbarui Lokasi & Alamat BOQ Proyek
     */
    public function updateBoqLocation(Request $request, Project $project, $locationId)
    {
        $validated = $request->validate([
            'location_name' => 'required|string|max:255',
            'address'       => 'nullable|string|max:2000',
        ]);

        $locationName = trim((string) $validated['location_name']);
        $address = !empty(trim((string) ($validated['address'] ?? ''))) ? trim((string) $validated['address']) : null;

        try {
            \App\Models\ProjectBoqLocation::ensureSchemaReady();
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_locations')) {
                $loc = \App\Models\ProjectBoqLocation::where('project_id', $project->id)->find($locationId);
                if ($loc) {
                    $loc->update([
                        'location_name' => $locationName,
                        'address'       => $address,
                    ]);

                    return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
                        ->with('success', 'Lokasi & alamat BOQ berhasil diperbarui!');
                }
            }
        } catch (\Throwable $e) {}

        // Fallback JSON di handover_data
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $locations = $handoverData['boq_locations'] ?? [];
        foreach ($locations as &$row) {
            if (($row['id'] ?? null) == $locationId) {
                $row['location_name'] = $locationName;
                $row['address']       = $address ?: '-';
                break;
            }
        }
        unset($row);
        $handoverData['boq_locations'] = $locations;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
            ->with('success', 'Lokasi & alamat BOQ berhasil diperbarui!');
    }

    /**
     * Hapus Lokasi & Alamat BOQ Proyek
     */
    public function destroyBoqLocation(Request $request, Project $project, $locationId)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_locations')) {
                $loc = \App\Models\ProjectBoqLocation::where('project_id', $project->id)->find($locationId);
                if ($loc) {
                    $loc->delete();
                    return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
                        ->with('success', 'Lokasi & alamat BOQ berhasil dihapus.');
                }
            }
        } catch (\Throwable $e) {}

        // Fallback JSON di handover_data
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $locations = $handoverData['boq_locations'] ?? [];
        $filtered = array_values(array_filter($locations, function ($item) use ($locationId) {
            return ($item['id'] ?? null) != $locationId;
        }));
        $handoverData['boq_locations'] = $filtered;
        $project->handover_data = $handoverData;
        $project->save();

        return redirect()->route('pmo.projects.show', ['project' => $project->id, 'tab' => 'boq'])
            ->with('success', 'Lokasi & alamat BOQ berhasil dihapus.');
    }

    /**
     * Helper: Menghasilkan Data Inti Portofolio PMO
     */
    private function getPmoBaseData(Request $request)
    {
        // 1. Ambil data proyek aktif PMO (Hanya proyek komersial resmi tahap Deliver atau berkas Handover Implementasi dari Sales)
        $query = Project::with([
            'pm:id,name,email',
            'division:id,name,code',
            'tasks.engineer:id,name',
            'creator:id,name',
        ])
        ->whereNotIn('name', [
            'DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti',
            'SLA aa', 'SLA a', 'Layanan SLA & Maintenance Support', 'Cisco Training', 'Internal / Umum'
        ])
        ->where('client', '!=', 'Internal / Umum')
        ->where('name', 'not like', '%SLA a%')
        ->where('name', 'not like', '%Training%')
        ->where('name', 'not like', '%Meeting%')
        ->where('name', 'not like', '%- On Going Project%')
        ->where('name', 'not like', '%- Closed Project%')
        // Kecualikan proyek yang murni Managed Service / Pemeliharaan SLA (karena itu ranah modul Managed Service)
        ->where('name', 'not like', 'Managed Service%')
        ->where(function($q) {
            $q->whereNull('handover_target')
              ->orWhere('handover_target', '!=', 'managed_service')
              ->orWhere('handover_target', 'both')
              ->orWhere('name', 'like', '%PPAT%')
              ->orWhere('client', 'like', '%PPAT%')
              ->orWhere('name', 'like', '%Peremajaan Router%');
        })
        ->where(function($q) {
            $q->whereNull('project_type')
              ->orWhere('project_type', 'not like', '%Managed Service%')
              ->orWhere('handover_target', 'both')
              ->orWhere('name', 'like', '%PPAT%')
              ->orWhere('client', 'like', '%PPAT%')
              ->orWhere('name', 'like', '%Peremajaan Router%');
        })
        ->where(function($q) {
            $q->where('sales_name', 'like', '%Nabylla%')
              ->orWhere('sales_name', 'like', '%Raiza%')
              ->orWhereNotNull('sales_name')
              ->orWhere('sales_stage', 'Closed Won')
              ->orWhere('status', 'In Progress')
              ->orWhereNotNull('ms_handover_status');
        })
        ->where(function($q) {
            $q->whereIn('stage', ['Deliver', 'Operate', 'Completed'])
              ->orWhereIn('handover_status', ['Submitted', 'Conditional', 'Approved'])
              ->orWhereNotNull('ms_handover_status')
              ->orWhere('sales_stage', 'Closed Won')
              ->orWhereIn('status', ['In Progress', 'On Progress', 'Active']);
        });

        // Filter divisi jika dipilih
        if ($request->filled('division_id') && $request->division_id !== 'all') {
            $query->where('division_id', $request->division_id);
        }

        // Filter stage jika dipilih
        if ($request->filled('stage') && $request->stage !== 'all') {
            $query->where('stage', $request->stage);
        }

        // Filter PIC PM jika dipilih
        if ($request->filled('pm_id') && $request->pm_id !== 'all') {
            $query->where('pm_id', $request->pm_id);
        }

        $allProjects = $query->orderBy('created_at', 'desc')->get();

        // 2. Formulir Checklist Serah Terima Sales / Commercial ke Project Manager (IPN-FRM-PM-01) - 14 Butir Sesuai PDF Resmi IPNET
        $handoverFormStructure = [
            [
                'number' => 1,
                'category' => 'Legal & komersial',
                'key' => 'kontrak_spk_po_sla',
                'name' => 'Kontrak / SPK / PO / SLA yang berlaku',
                'doc_key' => 'contract',
                'default_note' => 'Nomor, tanggal, status tanda tangan',
            ],
            [
                'number' => 2,
                'category' => 'Legal & komersial',
                'key' => 'proposal_final_komersial',
                'name' => 'Proposal final dan rincian komersial yang relevan',
                'doc_key' => 'proposal',
                'default_note' => 'Versi final; nilai dan asumsi relevan',
            ],
            [
                'number' => 3,
                'category' => 'Legal & komersial',
                'key' => 'addendum_pengecualian_notulen',
                'name' => 'Addendum, pengecualian, atau notulen negosiasi',
                'doc_key' => 'addendum',
                'default_note' => 'Jika ada',
            ],
            [
                'number' => 4,
                'category' => 'Scope & deliverable',
                'key' => 'sow_scope_work_batasan',
                'name' => 'SoW / Scope of Work dan batasan pekerjaan',
                'doc_key' => 'tor',
                'default_note' => 'Termasuk exclusions dan tanggung jawab customer',
            ],
            [
                'number' => 5,
                'category' => 'Scope & deliverable',
                'key' => 'deliverable_acceptance_milestone',
                'name' => 'Daftar deliverable, acceptance criteria, dan milestone',
                'doc_key' => 'deliverable',
                'default_note' => 'Apa yang harus diserahkan dan kapan',
            ],
            [
                'number' => 6,
                'category' => 'Scope & deliverable',
                'key' => 'requirement_customer_urs_brd',
                'name' => 'Requirement customer / URS / BRD',
                'doc_key' => 'urs_brd',
                'default_note' => 'Versi disepakati; tandai yang masih draft',
            ],
            [
                'number' => 7,
                'category' => 'Scope & deliverable',
                'key' => 'desain_solusi_bom_boq',
                'name' => 'Desain/solusi/BoM/BoQ atau referensi teknis',
                'doc_key' => 'boq',
                'default_note' => 'Jika termasuk lingkup proyek',
            ],
            [
                'number' => 8,
                'category' => 'Jadwal & ketergantungan',
                'key' => 'target_mulai_jadwal_deadline',
                'name' => 'Target mulai, jadwal, maintenance window, dan deadline',
                'doc_key' => 'timeline',
                'default_note' => 'Sertakan ketergantungan pada customer/vendor',
            ],
            [
                'number' => 9,
                'category' => 'Customer & akses',
                'key' => 'pic_kontak_eskalasi',
                'name' => 'PIC bisnis, PIC teknis, approver, dan kontak eskalasi',
                'doc_key' => 'pic_contact',
                'default_note' => 'Nama, jabatan, email/telepon',
            ],
            [
                'number' => 10,
                'category' => 'Customer & akses',
                'key' => 'persyaratan_akses_lokasi_permit',
                'name' => 'Persyaratan akses lokasi, keamanan, permit, dan remote access',
                'doc_key' => 'site_access',
                'default_note' => 'Jika berlaku; jangan tulis password di formulir',
            ],
            [
                'number' => 11,
                'category' => 'Commercial commitments',
                'key' => 'termin_pembayaran_billing_milestone',
                'name' => 'Termin pembayaran, billing milestone, dan prasyarat pembayaran',
                'doc_key' => 'billing_terms',
                'default_note' => 'Sesuai kontrak; lampirkan bukti jika dipersyaratkan',
            ],
            [
                'number' => 12,
                'category' => 'Risiko & komitmen',
                'key' => 'ekspektasi_khusus_risiko_terbuka',
                'name' => 'Ekspektasi khusus, janji yang telah disampaikan, risiko, dan isu terbuka',
                'doc_key' => 'risks_issues',
                'default_note' => 'Harus tertulis; jangan mengandalkan janji lisan',
            ],
            [
                'number' => 13,
                'category' => 'Resource & procurement',
                'key' => 'perangkat_lisensi_material_purchasing',
                'name' => 'Perangkat, lisensi, material, vendor, dan kebutuhan purchasing',
                'doc_key' => 'procurement',
                'default_note' => 'Status ketersediaan dan lead time bila diketahui',
            ],
            [
                'number' => 14,
                'category' => 'Dokumen pendukung',
                'key' => 'meeting_notes_korespondensi',
                'name' => 'Meeting notes, korespondensi penting, dan keputusan pelanggan',
                'doc_key' => 'meeting_notes',
                'default_note' => 'Referensi lokasi dokumen',
            ],
        ];

        // Format data project untuk dashboard & manajemen implementasi
        $formattedProjects = $allProjects->map(function ($p) use ($handoverFormStructure) {
            $totalTasks = $p->tasks->count();
            $completedTasks = $p->tasks->whereIn('status', ['Done', 'Completed'])->count();
            $calculatedProgress = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

            // Pastikan checklist dokumen ada
            $checklist = is_array($p->handover_data) ? ($p->handover_data['checklist'] ?? $p->handover_data) : (is_array($p->documents_checklist) ? $p->documents_checklist : []);
            $completedDocsCount = 0;
            $totalDocsCount = count($handoverFormStructure);
            foreach ($handoverFormStructure as $item) {
                if (!empty($checklist[$item['key']]) && $checklist[$item['key']] === true) {
                    $completedDocsCount++;
                }
            }

            // Penentuan Kesehatan Proyek (On-Track vs At-Risk vs Delayed)
            $isOverdue = $p->deadline && Carbon::parse($p->deadline)->isPast() && $calculatedProgress < 100;
            $healthStatus = 'On-Track';
            if ($isOverdue) {
                $healthStatus = 'Delayed';
            } elseif ($p->deadline) {
                $daysRemaining = Carbon::now()->diffInDays(Carbon::parse($p->deadline), false);
                if ($daysRemaining <= 7 && $calculatedProgress < 70) {
                    $healthStatus = 'At-Risk';
                }
            }

            $divisionName = 'Belum Didelegasikan';
            $assignedTeams = is_array($p->handover_data) ? ($p->handover_data['assigned_teams'] ?? null) : null;
            if (!empty($assignedTeams) && is_array($assignedTeams)) {
                $divisionName = implode(' & ', $assignedTeams);
            } elseif ($p->division && $p->division_id) {
                $rawDiv = $p->division->name;
                if (str_contains(strtolower($rawDiv), 'lintas') || (str_contains(strtolower($rawDiv), 'net') && str_contains(strtolower($rawDiv), 'sec'))) {
                    $divisionName = 'Tim Network & Security';
                } elseif (str_contains(strtolower($rawDiv), 'sec')) {
                    $divisionName = 'Tim Security';
                } elseif (str_contains(strtolower($rawDiv), 'net')) {
                    $divisionName = 'Tim Network';
                } else {
                    $divisionName = preg_replace('/^Divisi\s+/i', 'Tim ', $rawDiv);
                }
            }

            $stLower = strtolower($p->status ?? '');
            $handoverStatus = $p->handover_status;
            if (empty($handoverStatus) || in_array($handoverStatus, ['Draft', 'Pending'])) {
                if (!empty($p->handover_approved_at) || in_array($stLower, ['in progress', 'on progress', 'active'])) {
                    // Jika proyek sudah berjalan aktif di lapangan, maka serah terima dianggap sudah disahkan
                    $handoverStatus = 'Approved';
                } else {
                    $handoverStatus = $handoverStatus ?: 'Draft';
                }
            }

            // Deteksi apakah proyek memiliki lingkup Managed Service / Pemeliharaan / SLA
            $rawType = strtolower($p->project_type ?? '');
            $rawName = strtolower($p->name ?? '');
            $hasMs = (
                str_contains($rawType, 'managed service') ||
                str_contains($rawType, 'pemeliharaan') ||
                str_contains($rawType, 'sla') ||
                str_contains($rawName, 'managed service') ||
                str_contains($rawName, 'pemeliharaan') ||
                str_contains($rawName, 'sla') ||
                $p->handover_target === 'both' ||
                $p->handover_target === 'managed_service'
            );

            // Proyek PPATK murni implementasi PMO, tidak masuk ke alur maintenance/MS
            if (str_contains(strtolower($p->name), 'ppat') || str_contains(strtolower($p->name), 'peremajaan router') || str_contains(strtolower($p->client ?? ''), 'ppat')) {
                $hasMs = false;
            }

            // PIC Klien pendamping diskusi ke PM
            $customerPic = $p->customer_pic_technical;
            if (empty($customerPic) || $customerPic === '-') {
                $customerPic = $p->customer_pic_business;
            }
            if (empty($customerPic) || $customerPic === '-') {
                $customerPic = is_array($p->handover_data) ? ($p->handover_data['customer_contacts']['note'] ?? null) : null;
            }
            if (empty($customerPic)) {
                $customerPic = '-';
            }

            return [
                'id'                            => $p->id,
                'name'                          => $p->name,
                'so_code'                       => $p->so_number ?: null,
                'so_number'                     => $p->so_number ?: '',
                'po_number'                     => $p->po_spk_number ?: ($p->po_number ?: '-'),
                'po_file'                       => $p->po_file ? asset('storage/' . $p->po_file) : null,
                'client'                        => $p->client,
                'sales_name'                    => $p->sales_name ?: '-',
                'location'                      => $p->location ?: '-',
                'stage'                         => $p->stage ?: 'Deliver',
                'process_status'                => $p->process_status ?: 'In Progress',
                'health_status'                 => $healthStatus,
                'progress'                      => $calculatedProgress,
                'start_date'                    => $p->start_date ? $p->start_date->format('d M Y') : '-',
                'start_date_raw'                => $p->start_date ? $p->start_date->format('Y-m-d') : '',
                'deadline'                      => $p->deadline ? $p->deadline->format('d M Y') : '-',
                'deadline_raw'                  => $p->deadline ? $p->deadline->format('Y-m-d') : '',
                'duration'                      => $p->duration_formatted ?: '-',
                'description'                   => $p->description ?: '',
                'po_spk_number'                 => $p->po_spk_number ?: ($p->po_number ?: ''),
                'status'                        => $p->status ?: 'In Progress',
                'pm'                            => $p->pm ? $p->pm->name : 'Belum Ditentukan',
                'pm_id'                         => $p->pm_id,
                'division'                      => $divisionName,
                'division_id'                   => $p->division_id,
                'total_tasks'                   => $totalTasks,
                'completed_tasks'               => $completedTasks,
                'documents_checklist'           => $checklist,
                'docs_completed_count'          => $completedDocsCount,
                'total_docs_count'              => $totalDocsCount,
                'handover_status'               => $handoverStatus,
                'handover_data'                 => (function() use ($p) {
                    $hd = is_array($p->handover_data) ? $p->handover_data : [];
                    $sSig = $hd['sales_signature'] ?? [];
                    if (!empty($sSig['user_id'])) {
                        $salesUser = \App\Models\User::find($sSig['user_id']);
                        if ($salesUser) {
                            $sSig['qr_svg'] = $salesUser->signature_qr_svg;
                        }
                    } elseif (!empty($sSig['qr_token'])) {
                        try {
                            $sSig['qr_svg'] = (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                                ->size(80)->margin(0)->errorCorrection('M')
                                ->generate(route('public.signature.verify', $sSig['qr_token']));
                        } catch (\Throwable $e) {}
                    }
                    $hd['sales_signature'] = $sSig;
                    return $hd;
                })(),
                'handover_submitted_at'         => $p->handover_submitted_at ? $p->handover_submitted_at->format('d M Y') : ($p->created_at ? $p->created_at->format('d M Y') : '-'),
                'special_notes'                 => $p->special_notes ?: '-',
                'handover_conditional_notes'    => $p->handover_conditional_notes ?: null,
                'handover_conditional_deadline' => $p->handover_conditional_deadline ? $p->handover_conditional_deadline->format('d M Y H:i') : null,
                'customer_pic_technical'        => $p->customer_pic_technical ?: '-',
                'customer_pic_business'         => $p->customer_pic_business ?: '-',
                'customer_pic_finance'          => $p->customer_pic_finance ?: '-',
                'contract_value'                => (float) ($p->contract_value ?: ($p->quotation_amount ?: 0)),
                'contract_value_formatted'      => 'Rp ' . number_format((float) ($p->contract_value ?: ($p->quotation_amount ?: 0)), 0, ',', '.'),
                'days_span'                     => ($p->start_date && $p->deadline) ? max(0, (int) round($p->start_date->diffInDays($p->deadline))) : 0,
                'days_remaining'                => $p->deadline ? (int) round(\Carbon\Carbon::now()->diffInDays($p->deadline, false)) : null,
                'resolved_documents'            => \App\Http\Controllers\ManagedServiceController::getProjectDocuments($p),
                'project_type'                  => $p->project_type ?: 'One-Time Project',
                'has_ms'                        => $hasMs,
                'customer_pic'                  => $customerPic,
                'assigned_engineers'            => is_array($p->handover_data) ? ($p->handover_data['assigned_engineers'] ?? []) : [],
                'team_delegated_by_name'        => is_array($p->handover_data) ? ($p->handover_data['team_delegated_by_name'] ?? null) : null,
            ];
        });

        // 3. Ringkasan Metrik Eksekutif
        $totalDeliver = $formattedProjects->where('stage', 'Deliver')->count();
        $onTrackCount = $formattedProjects->where('health_status', 'On-Track')->count();
        $delayedCount = $formattedProjects->where('health_status', 'Delayed')->count();
        $atRiskCount  = $formattedProjects->where('health_status', 'At-Risk')->count();

        // Gateway Handover Counts
        $ho2Count = $formattedProjects->where('stage', 'Design')->count();
        $ho3Count = $formattedProjects->where('stage', 'Deliver')->where('docs_completed_count', '>=', 6)->count();
        $handoverPendingCount = $formattedProjects->where('handover_status', 'Submitted')->count();
        $handoverConditionalCount = $formattedProjects->where('handover_status', 'Conditional')->count();

        // 4. Hitung Proyek Siap Transisi ke Operasional / Managed Service
        $readyToOperateCount = $formattedProjects->where('has_ms', true)->where('stage', 'Deliver')->where('progress', '>=', 100)->count();

        // 5. Persebaran 4-Tahap Siklus Ver 2.0 (Projek Aktif Deliver/Operate hanya menghitung yang sudah sah serah terimanya)
        $stageCounts = [
            'Acquire' => $allProjects->where('stage', 'Acquire')->count(),
            'Design'  => $allProjects->where('stage', 'Design')->count(),
            'Deliver' => $formattedProjects->where('stage', 'Deliver')->whereNotIn('handover_status', ['Submitted'])->count(),
            'Operate' => $formattedProjects->where('stage', 'Operate')->whereNotIn('handover_status', ['Submitted'])->count(),
        ];

        // 6. Data Master Tim Teknis untuk Filter & Form (Semua Tim Teknis)
        $divisions = Division::orderBy('name')->get()->map(function($d) {
            $d->name = preg_replace('/^Divisi\s+/i', 'Tim ', $d->name);
            return $d;
        });

        $pmList = User::whereHas('roles', function($q) {
            $q->whereIn('name', ['PMO', 'Project Manager', 'Lead Divisi', 'Group Leader', 'Direktur', 'HD / Direktur']);
        })->orWhere('name', 'like', '%Rizki%')->orWhere('name', 'like', '%Kuncoro%')->get(['id', 'name', 'email']);

        return compact(
            'allProjects',
            'formattedProjects',
            'handoverFormStructure',
            'totalDeliver',
            'onTrackCount',
            'delayedCount',
            'atRiskCount',
            'ho2Count',
            'ho3Count',
            'handoverPendingCount',
            'handoverConditionalCount',
            'readyToOperateCount',
            'stageCounts',
            'divisions',
            'pmList'
        );
    }

    /**
     * Update Tahap Siklus & Status Proses Proyek (Handover Gateway Approval)
     */
    public function updateStage(Request $request, Project $project)
    {
        $validated = $request->validate([
            'stage'          => 'required|string|in:Acquire,Design,Deliver,Operate',
            'process_status' => 'required|string|in:Belum Mulai,In Progress,Menunggu Handover,Selesai,Dibatalkan',
            'pm_id'          => 'nullable|exists:users,id',
            'division_id'    => 'nullable|exists:divisions,id',
        ]);

        $oldDivisionId = $project->division_id;
        $project->update($validated);

        // Jika divisi baru ditentukan atau tahap diubah, kirim notifikasi ke Lead / Team Leader divisi terkait
        if ($project->division_id) {
            $divisionName = $project->division ? $project->division->name : 'Divisi Terkait';
            $leaders = User::where('division_id', $project->division_id)
                ->whereHas('roles', function($q) {
                    $q->whereIn('name', ['Team Leader Engineering', 'Team Leader', 'Lead Engineer', 'Lead Divisi', 'Managed Service']);
                })->get();

            foreach ($leaders as $leader) {
                \App\Models\Notification::create([
                    'user_id' => $leader->id,
                    'title'   => 'Penyerahan Proyek: ' . $project->name,
                    'message' => 'PMO telah menyerahkan proyek "' . $project->name . '" (Klien: ' . $project->client . ') ke ' . $divisionName . ' (Tahap: ' . $project->stage . '). Silakan atur dan delegasikan tugas tim Anda.',
                    'url'     => route('tasks.index'),
                    'is_read' => false,
                ]);
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Status siklus & divisi proyek ' . $project->name . ' berhasil diperbarui!',
                'project' => $project->fresh(['pm', 'division']),
            ]);
        }

        return back()->with('success', 'Status siklus proyek berhasil diperbarui!');
    }

    /**
     * Pengesahan Serah Terima Internal (Handover Approved)
     * Titik Transisi: Tanggung jawab proyek penuh beralih ke PM & Tim Delivery
     */
    public function approveHandover(Request $request, Project $project)
    {
        $validated = $request->validate([
            'pm_id'       => 'required|exists:users,id',
            'division_id' => 'required|exists:divisions,id',
            'checklist'   => 'nullable',
        ]);
        
        $assignedPm = \App\Models\User::find($validated['pm_id']);
        if ($assignedPm && method_exists($assignedPm, 'ensureSignatureQrToken')) {
            $assignedPm->ensureSignatureQrToken();
        }

        $pmUser = auth()->user();
        if ($pmUser && method_exists($pmUser, 'ensureSignatureQrToken')) {
            $pmUser->ensureSignatureQrToken();
        }

        $chosenSigType = $request->input('signature_mode', $request->input('signature_type', ($assignedPm?->signature_type ?: ($pmUser?->signature_type ?: 'signature_qr'))));
        $existingHandoverData = is_array($project->handover_data) ? $project->handover_data : [];
        
        // Gunakan nama dan identitas PM yang dipilih/ditugaskan pada proyek
        $existingHandoverData['pm_signature'] = [
            'signed'     => true,
            'user_id'    => $assignedPm ? $assignedPm->id : $pmUser?->id,
            'user_name'  => $assignedPm ? $assignedPm->name : ($pmUser?->name ?: 'Project Manager'),
            'user_role'  => 'Project Manager',
            'signed_at'  => now()->format('Y-m-d H:i:s'),
            'qr_token'   => $assignedPm?->signature_qr_token ?: $pmUser?->signature_qr_token,
            'signature'  => $assignedPm?->signature_data ?: $pmUser?->signature_data,
            'type'       => $chosenSigType,
        ];

        $updateData = [
            'handover_status'      => 'Approved',
            'handover_approved_at' => now(),
            'handover_approved_by' => auth()->id(),
            'stage'                => 'Deliver',
            'status'               => 'On Progress',
            'process_status'       => 'In Progress',
            'pm_id'                => $validated['pm_id'],
            'division_id'          => $validated['division_id'],
            'handover_data'        => $existingHandoverData,
        ];

        if ($request->has('checklist')) {
            $cl = $request->input('checklist');
            if (is_string($cl)) $cl = json_decode($cl, true);
            if (is_array($cl)) {
                $existingHandoverData = is_array($project->handover_data) ? $project->handover_data : [];
                $updateData['handover_data'] = array_merge($existingHandoverData, [
                    'checklist'                => $cl,
                    'checklist_status'         => $request->input('checklist_status', []),
                    'checklist_na'             => $request->input('checklist_na', []),
                    'checklist_notes'          => $request->input('checklist_notes', []),
                    'handover_status_selected' => $request->input('handover_status_selected', 'approved'),
                    'project_type_category'    => $request->input('project_type_category', 'Implementasi'),
                    'project_type_other'       => $request->input('project_type_other', ''),
                    'doc_storage_location'     => $request->input('doc_storage_location', ''),
                    'handover_clarification_issues' => $request->input('handover_clarification_issues', ''),
                    'handover_assumptions'     => $request->input('handover_assumptions', ''),
                    'handover_tech_validation' => $request->input('handover_tech_validation', ''),
                    'handover_pending_decisions'=> $request->input('handover_pending_decisions', ''),
                    'handover_related_docs'    => $request->input('handover_related_docs', ''),
                    'handover_risks'           => $request->input('handover_risks', ''),
                    'handover_missing_info'    => $request->input('handover_missing_info', ''),
                    'handover_pic_target'      => $request->input('handover_pic_target', ''),
                    'handover_work_limitations'=> $request->input('handover_work_limitations', ''),
                    'special_notes'            => $request->input('special_notes', $project->special_notes),
                ]);
                $updateData['documents_checklist'] = $cl;
            }
        }

        if ($request->filled('special_notes')) {
            $updateData['special_notes'] = $request->input('special_notes');
        }

        $project->update($updateData);

        try {
            \App\Models\Client::syncSingleProject($project);
        } catch (\Throwable $e) {}

        // Notifikasi & Penugasan Awal ke Lead Engineer divisi terkait (Lead Network / Lead Security)
        $divisionName = $project->division ? $project->division->name : 'Lintas Divisi';
        $leadersQuery = User::whereHas('roles', function($q) {
            $q->whereIn('name', ['Team Leader Engineering', 'Team Leader', 'Lead Engineer', 'Lead Divisi', 'Lead Maintenance', 'Managed Service']);
        });

        if ($project->division_id) {
            $leadersQuery->where('division_id', $project->division_id);
        }

        $leaders = $leadersQuery->get();
        $targetLeadId = $leaders->isNotEmpty() ? $leaders->first()->id : (auth()->id() ?: 1);

        // Penyerahan proyek ke divisi tanpa membuat task otomatis (penugasan jadwal sepenuhnya ranah Lead Engineer)
        foreach ($leaders as $leader) {
            \App\Models\Notification::create([
                'user_id' => $leader->id,
                'title'   => 'Proyek Masuk dari PMO: ' . $project->name,
                'message' => 'PMO telah menyerahkan proyek "' . $project->name . '" (Klien: ' . $project->client . ') ke ' . $divisionName . '. Silakan tentukan Field Engineer dan delegasikan tugas tim.',
                'url'     => route('tasks.index'),
                'is_read' => false,
            ]);
        }

        // Notifikasi ke Sales & PIC PM
        $salesUser = User::where('name', $project->sales_name)->first();
        if ($salesUser) {
            \App\Models\Notification::create([
                'user_id' => $salesUser->id,
                'title'   => 'Handover Disahkan: ' . $project->name,
                'message' => 'Formulir Serah Terima Proyek "' . $project->name . '" telah disahkan oleh PMO. Tanggung jawab teknis penuh kini dipegang oleh Tim Delivery.',
                'url'     => route('acquire.index'),
                'is_read' => false,
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Handover berhasil disahkan! Proyek resmi masuk ke tahap Deliver dan siap didelegasikan oleh Lead Engineer.',
                'project' => $project->fresh(['pm', 'division']),
            ]);
        }

        return back()->with('success', 'Handover berhasil disahkan! Proyek resmi memasuki tahap Deliver.');
    }

    /**
     * Penolakan / Status Bersyarat Handover (Handover Conditional - 2x24 Jam)
     */
    public function conditionalHandover(Request $request, Project $project)
    {
        $validated = $request->validate([
            'notes'  => 'required|string|max:1000',
            'status' => 'nullable|string|in:Conditional,Rejected',
        ]);

        $newStatus = $validated['status'] ?? 'Conditional';
        $existingHandoverData = is_array($project->handover_data) ? $project->handover_data : [];

        $project->update([
            'handover_status'               => $newStatus,
            'handover_conditional_notes'    => $validated['notes'],
            'handover_conditional_deadline' => $newStatus === 'Conditional' ? now()->addHours(48) : null,
            'process_status'                => $newStatus === 'Rejected' ? 'Handover Ditolak' : 'Menunggu Handover',
            'handover_data'                 => array_merge($existingHandoverData, [
                'checklist'                => $request->input('checklist', $project->documents_checklist),
                'checklist_status'         => $request->input('checklist_status', []),
                'checklist_na'             => $request->input('checklist_na', []),
                'checklist_notes'          => $request->input('checklist_notes', []),
                'handover_status_selected' => $request->input('handover_status_selected', $newStatus === 'Rejected' ? 'rejected' : 'conditional'),
                'project_type_category'    => $request->input('project_type_category', 'Implementasi'),
                'project_type_other'       => $request->input('project_type_other', ''),
                'doc_storage_location'     => $request->input('doc_storage_location', ''),
                'handover_clarification_issues' => $request->input('handover_clarification_issues', ''),
                'handover_assumptions'     => $request->input('handover_assumptions', ''),
                'handover_tech_validation' => $request->input('handover_tech_validation', ''),
                'handover_pending_decisions'=> $request->input('handover_pending_decisions', ''),
                'handover_related_docs'    => $request->input('handover_related_docs', ''),
                'handover_risks'           => $request->input('handover_risks', ''),
                'handover_missing_info'    => $request->input('handover_missing_info', $validated['notes']),
                'handover_pic_target'      => $request->input('handover_pic_target', ''),
                'handover_work_limitations'=> $request->input('handover_work_limitations', ''),
                'special_notes'            => $request->input('special_notes', $project->special_notes),
            ]),
        ]);

        // Notifikasi ke Sales
        $salesUser = User::where('name', $project->sales_name)->first();
        if ($salesUser) {
            $notifTitle = $newStatus === 'Rejected' 
                ? 'Handover Ditolak / Dikembalikan: ' . $project->name 
                : 'Handover Conditional (Revisi 2x24 Jam): ' . $project->name;
            $notifMsg = $newStatus === 'Rejected'
                ? 'PMO menolak dan mengembalikan berkas handover "' . $project->name . '". Alasan: ' . $validated['notes']
                : 'PMO menandai berkas handover "' . $project->name . '" sebagai bersyarat. Catatan: ' . $validated['notes'] . '. Harap lengkapi dalam 2x24 jam.';

            \App\Models\Notification::create([
                'user_id' => $salesUser->id,
                'title'   => $notifTitle,
                'message' => $notifMsg,
                'url'     => route('acquire.index'),
                'is_read' => false,
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Status Handover ' . $newStatus . ' berhasil dicatat.',
                'project' => $project->fresh(['pm', 'division']),
            ]);
        }

        return back()->with('success', 'Status Handover ' . $newStatus . ' berhasil dicatat.');
    }

    /**
     * Update Checklist Formulir Serah Terima Proyek (Internal Handover)
     */
    public function updateDocuments(Request $request, Project $project)
    {
        $checklist = $request->input('documents_checklist', $request->input('checklist', []));
        if (is_string($checklist)) {
            $checklist = json_decode($checklist, true) ?: [];
        }

        if (!is_array($checklist)) {
            $checklist = [];
        }

        $specialNotes = $request->input('special_notes', $project->special_notes);

        $project->update([
            'handover_data'       => $checklist,
            'documents_checklist' => $checklist,
            'special_notes'       => $specialNotes,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Formulir Serah Terima Proyek ' . $project->name . ' berhasil diperbarui!',
                'project' => $project->fresh(['pm', 'division']),
            ]);
        }

        return back()->with('success', 'Formulir Serah Terima Proyek berhasil diperbarui!');
    }

    /**
     * Handover Proyek Pasca-Implementasi (Gate 4: PMO -> Managed Service)
     */
    public function handoverToManagedService(Request $request, Project $project)
    {
        $validated = $request->validate([
            'sla_tier'              => 'nullable|string|in:Platinum,Gold,Silver,Bronze',
            'maintenance_frequency' => 'nullable|string|max:100',
            'sla_coverage_hours'    => 'nullable|string|max:100',
            'service_start_date'    => 'nullable|date',
            'service_end_date'      => 'nullable|date',
            'special_notes'         => 'nullable|string',
            'signature_type'        => 'nullable|string|max:50',
        ]);

        $slaTier   = $validated['sla_tier'] ?? ($project->sla_tier ?: 'Gold');
        $maintFreq = $validated['maintenance_frequency'] ?? ($project->maintenance_frequency ?: 'Bulanan (Monthly)');
        $coverage  = $validated['sla_coverage_hours'] ?? ($project->sla_coverage_hours ?: '24x7 Non-Stop');
        $startDate = $validated['service_start_date'] ?? ($project->service_start_date ?: now()->toDateString());
        $endDate   = $validated['service_end_date'] ?? $project->service_end_date;
        $notes     = $validated['special_notes'] ?? ($project->special_notes ?: 'Pekerjaan implementasi telah selesai dan diserahkan ke Managed Service.');

        $existingHandoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $existingHandoverData['ms_handover'] = [
            'checklist_status'         => $request->input('checklist_status', []),
            'checklist_na'             => $request->input('checklist_na', []),
            'checklist_notes'          => $request->input('checklist_notes', []),
            'handover_status_selected' => $request->input('handover_status_selected', 'approved'),
            'service_acceptance'       => $request->input('service_acceptance', 'Layanan implementasi telah rampung dan siap dialihkan ke tim pemeliharaan berkala.'),
            'risks_and_pic'            => $request->input('risks_and_pic', ''),
            'follow_up_date'           => $request->input('follow_up_date', ''),
            'confirmation_notes'       => $request->input('confirmation_notes', 'Penyerahan tanggung jawab operasional dari Project Manager kepada Managed Service.'),
            'special_notes'            => $notes,
            'submitted_at'             => now()->toDateTimeString(),
            'submitted_by'             => auth()->id(),
            'pm_signature'             => [
                'user_id'              => auth()->id(),
                'user_name'            => auth()->user() ? auth()->user()->name : 'Project Manager',
                'user_role'            => 'Project Manager',
                'signed_at'            => now()->toDateTimeString(),
                'signature_type'       => $request->input('signature_type', 'signature_qr'),
                'qr_token'             => auth()->user() ? auth()->user()->signature_qr_token : null,
                'signature'            => auth()->user() ? auth()->user()->signature_data : null,
            ],
        ];

        $project->update([
            'stage'                 => 'Operate',
            'status'                => 'Active',
            'handover_target'       => 'both',
            'sla_tier'              => $slaTier,
            'maintenance_frequency' => $maintFreq,
            'sla_coverage_hours'    => $coverage,
            'service_start_date'    => $startDate,
            'service_end_date'      => $endDate,
            'ms_handover_status'    => 'Submitted',
            'handover_data'         => $existingHandoverData,
            'special_notes'         => $notes,
        ]);

        // Kirim notifikasi ke Tim Managed Service
        $msUsers = User::whereHas('roles', function($q) {
            $q->whereIn('name', ['Managed Service', 'Lead Maintenance', 'Lead Engineer', 'Director', 'Direktur']);
        })->get();

        foreach ($msUsers as $ms) {
            \App\Models\Notification::create([
                'user_id' => $ms->id,
                'title'   => 'Serah Terima Pasca-Implementasi (PMO -> MS)',
                'message' => "Proyek '{$project->name}' telah selesai tahap implementasi (BAST) dan diserahkan oleh PMO ke Tim Managed Service untuk operasional & maintenance.",
                'type'    => 'service_handover',
                'url'     => route('ms.dashboard'),
                'is_read' => false,
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Proyek ' . $project->name . ' berhasil diserahterimakan ke Tim Managed Service (Tahap Operate)!',
                'project' => $project->fresh(['pm', 'division']),
            ]);
        }

        return back()->with('success', 'Proyek ' . $project->name . ' berhasil diserahterimakan ke Tim Managed Service (Tahap Operate)!');
    }

    /**
     * Delegasi Personil Tim Lapangan oleh Lead Engineer (Resource Allocation)
     */
    public function assignTeam(Request $request, Project $project)
    {
        $authUser = auth()->user();
        $canAssignResource = $authUser && (
            ScopeHelper::isTeamLeader($authUser) ||
            ScopeHelper::isGroupLeader($authUser) ||
            $authUser->hasAnyRole(['Director', 'Direktur', 'HD / Direktur', 'Super Admin', 'Admin'])
        );
        if (!$canAssignResource) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Hanya Lead Engineer yang berhak menetapkan resource engineer pelaksana proyek.'
                ], 403);
            }
            return back()->with('error', 'Akses ditolak: Hanya Lead Engineer yang berhak menetapkan resource engineer pelaksana proyek.');
        }

        $validated = $request->validate([
            'engineer_ids'   => 'required|array|min:1',
            'engineer_ids.*' => 'exists:users,id',
            'notes'          => 'nullable|string|max:1000',
            'roles'          => 'nullable|array',
        ]);

        $engineers = User::whereIn('id', $validated['engineer_ids'])->with('division')->get();
        $assignedList = [];
        $leadName = $authUser ? $authUser->name : 'Lead Engineer';
        $rolesInput = $request->input('roles', []);

        foreach ($engineers as $eng) {
            $engRole = !empty($rolesInput[$eng->id]) ? trim($rolesInput[$eng->id]) : null;
            $assignedList[] = [
                'id'          => $eng->id,
                'name'        => $eng->name,
                'email'       => $eng->email,
                'position'    => $eng->position ?: 'Field Engineer',
                'role'        => $engRole,
                'division'    => $eng->division ? preg_replace('/^Divisi\s+/i', 'Tim ', $eng->division->name) : 'Tim Teknis',
                'assigned_at' => now()->format('d M Y H:i'),
                'assigned_by' => $leadName,
            ];

            // Kirim notifikasi ke masing-masing engineer yang ditugaskan
            try {
                \App\Models\Notification::create([
                    'user_id' => $eng->id,
                    'title'   => 'Penugasan Tim Proyek: ' . $project->name,
                    'message' => "Anda telah ditugaskan oleh {$leadName} sebagai personil pelaksana lapangan untuk proyek '{$project->name}'.",
                    'type'    => 'project_assignment',
                    'url'     => route('tasks.index'),
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {}
        }

        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];

        // Jika dipanggil dari Dashboard Lead per-divisi pada proyek lintas tim, pertahankan personil divisi lain yang sudah ditetapkan sebelumnya
        if ($request->boolean('scope_by_division') && $authUser && $authUser->division_id && !ScopeHelper::isGlobal($authUser)) {
            $existingAssigned = is_array($handoverData['assigned_engineers'] ?? null) ? $handoverData['assigned_engineers'] : [];
            $selectedIds = array_map('intval', $validated['engineer_ids']);
            $ownDivEngIds = User::where('division_id', $authUser->division_id)->pluck('id')->map(fn($id) => (int) $id)->toArray();
            $mergedById = [];
            foreach ($existingAssigned as $item) {
                $itemId = (int) ($item['id'] ?? 0);
                if ($itemId > 0 && !in_array($itemId, $ownDivEngIds, true) && !in_array($itemId, $selectedIds, true)) {
                    $mergedById[$itemId] = $item;
                }
            }
            foreach ($assignedList as $item) {
                $mergedById[(int) $item['id']] = $item;
            }
            $assignedList = array_values($mergedById);
        }

        $handoverData['assigned_engineers'] = $assignedList;
        $handoverData['team_delegation_notes'] = $validated['notes'] ?? null;
        $handoverData['team_delegated_at'] = now()->format('d M Y H:i');
        $handoverData['team_delegated_by_id'] = auth()->id();
        $handoverData['team_delegated_by_name'] = $leadName;

        $project->handover_data = $handoverData;
        $project->save();

        // Otomatis sinkronkan personil yang ditugaskan Lead ke siklus Preventive Maintenance & Schedules
        $primaryEngineerId = !empty($validated['engineer_ids']) ? (int) $validated['engineer_ids'][0] : null;
        if ($primaryEngineerId) {
            // Update personil di seluruh siklus PM yang belum selesai
            if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_pm_cycles')) {
                \App\Models\ManagedServicePmCycle::where('project_id', $project->id)
                    ->where('activity_status', '!=', 'Completed')
                    ->whereNull('assigned_engineer_id')
                    ->update(['assigned_engineer_id' => $primaryEngineerId]);
            }

            // Update personil di jadwal kunjungan Preventive Maintenance pada tabel schedules
            if (\Illuminate\Support\Facades\Schema::hasTable('schedules')) {
                $pmSchedules = \App\Models\Schedule::where('project_id', $project->id)
                    ->where('category', 'Preventive Maintenance')
                    ->whereNull('engineer_id')
                    ->get();

                foreach ($pmSchedules as $sched) {
                    $sched->update(['engineer_id' => $primaryEngineerId]);
                    if (\Illuminate\Support\Facades\Schema::hasTable('schedule_user')) {
                        $sched->engineers()->sync([$primaryEngineerId]);
                    }
                }
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Tim teknis (' . count($assignedList) . ' personil) berhasil ditetapkan oleh Lead untuk proyek ini!',
                'assigned_engineers' => $assignedList,
            ]);
        }

        return back()->with('success', 'Tim teknis lapangan (' . count($assignedList) . ' personil) berhasil ditetapkan oleh Lead untuk proyek ini!');
    }

    /**
     * Delegasi Personil Tim Lapangan per Siklus PM & Tiket CM (khusus proyek Managed Service) oleh Lead Engineer.
     * Menjaga utuh data historis pada siklus PM yang sudah Completed atau tiket yang sudah Resolved/Closed.
     */
    public function assignMsDelegation(Request $request, Project $project)
    {
        $authUser = auth()->user();
        $canAssignResource = $authUser && (
            ScopeHelper::isTeamLeader($authUser) ||
            ScopeHelper::isGroupLeader($authUser) ||
            $authUser->hasAnyRole(['Director', 'Direktur', 'HD / Direktur', 'Super Admin', 'Admin'])
        );

        if (!$canAssignResource) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak: Hanya Lead Engineer yang berhak menetapkan delegasi engineer PM/CM.',
                ], 403);
            }
            return back()->with('error', 'Akses ditolak: Hanya Lead Engineer yang berhak menetapkan delegasi engineer PM/CM.');
        }

        $validated = $request->validate([
            'pm_assignments'   => 'nullable|array',
            'pm_assignments.*' => 'nullable',
            'cm_assignments'   => 'nullable|array',
            'cm_assignments.*' => 'nullable|integer|exists:users,id',
            'notes'            => 'nullable|string|max:1000',
        ]);

        $pmInput = $request->input('pm_assignments', []);
        $cmInput = $request->input('cm_assignments', []);

        // Kumpulkan semua ID user yang valid dari input PM & CM
        $requestedIds = collect();
        foreach ($pmInput as $raw) {
            $arr = is_array($raw) ? $raw : (empty($raw) ? [] : [$raw]);
            foreach ($arr as $val) {
                $intVal = (int) $val;
                if ($intVal > 0) {
                    $requestedIds->push($intVal);
                }
            }
        }
        foreach ($cmInput as $val) {
            $intVal = (int) $val;
            if ($intVal > 0) {
                $requestedIds->push($intVal);
            }
        }

        $usersById = User::with('division')
            ->whereIn('id', $requestedIds->unique()->values()->all())
            ->get()
            ->keyBy('id');

        $leadName = $authUser ? $authUser->name : 'Lead Engineer';
        $updatedPmCount = 0;
        $updatedCmCount = 0;

        // A. Proses delegasi per Siklus PM (kecuali yang sudah Completed)
        if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_pm_cycles')) {
            foreach ($pmInput as $cycleId => $rawEngs) {
                $cycle = \App\Models\ManagedServicePmCycle::where('project_id', $project->id)->find((int) $cycleId);
                if (!$cycle || $cycle->activity_status === 'Completed') {
                    continue;
                }

                $prevIds = [];
                if (is_array($cycle->assigned_engineers) && !empty($cycle->assigned_engineers)) {
                    foreach ($cycle->assigned_engineers as $ae) {
                        if (!empty($ae['id'])) {
                            $prevIds[] = (int) $ae['id'];
                        }
                    }
                } elseif (!empty($cycle->assigned_engineer_id)) {
                    $prevIds[] = (int) $cycle->assigned_engineer_id;
                }
                $prevIds = array_values(array_unique($prevIds));

                $rawArr = is_array($rawEngs) ? $rawEngs : (empty($rawEngs) ? [] : [$rawEngs]);
                $validIds = collect($rawArr)
                    ->map(fn($v) => (int) $v)
                    ->filter(fn($v) => $v > 0 && $usersById->has($v))
                    ->unique()
                    ->values()
                    ->all();

                $assignedEngObjects = [];
                foreach ($validIds as $uid) {
                    $u = $usersById->get($uid);
                    if ($u) {
                        $assignedEngObjects[] = [
                            'id'       => $u->id,
                            'name'     => $u->name,
                            'position' => $u->position ?: 'Field Engineer',
                        ];
                    }
                }

                $cycle->assigned_engineer_id = $validIds[0] ?? null;
                $cycle->assigned_engineers = !empty($assignedEngObjects) ? $assignedEngObjects : null;
                if (empty($cycle->lead_engineer_id) && $authUser) {
                    $cycle->lead_engineer_id = $authUser->id;
                }
                $cycle->save();

                \App\Http\Controllers\ManagedServiceController::syncPmCycleToSchedule($cycle);
                $updatedPmCount++;

                $newlyAdded = array_diff($validIds, $prevIds);
                foreach ($newlyAdded as $newUid) {
                    try {
                        $pmLabel = $cycle->period_label ?: ('PM ' . $cycle->cycle_number);
                        \App\Models\Notification::create([
                            'user_id' => $newUid,
                            'title'   => 'Penugasan PM ' . $cycle->cycle_number . ': ' . $project->name,
                            'message' => "Anda ditugaskan oleh {$leadName} untuk menangani PM {$cycle->cycle_number} ({$pmLabel}) pada proyek '{$project->name}'.",
                            'type'    => 'project_assignment',
                            'url'     => route('tasks.index'),
                            'is_read' => false,
                        ]);
                    } catch (\Throwable $e) {}
                }
            }
        }

        // B. Proses delegasi per Tiket CM Aktif (Open / In Progress / Pending Vendor)
        if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_tickets')) {
            foreach ($cmInput as $ticketId => $rawEngId) {
                $ticket = \App\Models\ManagedServiceTicket::where('project_id', $project->id)->find((int) $ticketId);
                if (!$ticket || in_array($ticket->status, ['Resolved', 'Closed'], true)) {
                    continue;
                }

                $newEngId = !empty($rawEngId) && $usersById->has((int) $rawEngId) ? (int) $rawEngId : null;
                $prevEngId = $ticket->assigned_to ? (int) $ticket->assigned_to : null;

                if ($newEngId !== $prevEngId) {
                    $ticket->assigned_to = $newEngId;
                    $ticket->save();

                    \App\Http\Controllers\ManagedServiceController::syncTicketToTaskAndSchedule($ticket);
                    $updatedCmCount++;

                    if ($newEngId) {
                        try {
                            \App\Models\Notification::create([
                                'user_id' => $newEngId,
                                'title'   => 'Penugasan Tiket CM: ' . $ticket->ticket_number,
                                'message' => "Anda ditugaskan oleh {$leadName} untuk menangani tiket CM {$ticket->ticket_number} ({$ticket->title}) pada proyek '{$project->name}'.",
                                'type'    => 'project_assignment',
                                'url'     => route('tasks.index'),
                                'is_read' => false,
                            ]);
                        } catch (\Throwable $e) {}
                    }
                }
            }
        }

        // C. Rekap ulang daftar personil aktif pada handover_data['assigned_engineers'] tanpa menghilangkan metadata lain
        $handoverData = is_array($project->handover_data) ? $project->handover_data : [];
        $existingById = [];
        foreach ((is_array($handoverData['assigned_engineers'] ?? null) ? $handoverData['assigned_engineers'] : []) as $item) {
            if (!empty($item['id'])) {
                $existingById[(int) $item['id']] = $item;
            }
        }

        $allAssignedIds = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_pm_cycles')) {
            $cycles = \App\Models\ManagedServicePmCycle::where('project_id', $project->id)->get();
            foreach ($cycles as $c) {
                if (!empty($c->assigned_engineer_id)) {
                    $allAssignedIds->push((int) $c->assigned_engineer_id);
                }
                if (is_array($c->assigned_engineers)) {
                    foreach ($c->assigned_engineers as $ae) {
                        if (!empty($ae['id'])) {
                            $allAssignedIds->push((int) $ae['id']);
                        }
                    }
                }
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('managed_service_tickets')) {
            $ticketAssigneeIds = \App\Models\ManagedServiceTicket::where('project_id', $project->id)
                ->whereNotNull('assigned_to')
                ->whereNotIn('status', ['Resolved', 'Closed'])
                ->pluck('assigned_to');
            foreach ($ticketAssigneeIds as $tid) {
                if ($tid) {
                    $allAssignedIds->push((int) $tid);
                }
            }
        }

        $allUniqueIds = $allAssignedIds->filter(fn($id) => $id > 0)->unique()->values()->all();
        $assignedUsers = User::with('division')->whereIn('id', $allUniqueIds)->get();
        $mergedAssignedList = [];
        foreach ($assignedUsers as $eng) {
            $prevMeta = $existingById[$eng->id] ?? null;
            $mergedAssignedList[] = [
                'id'          => $eng->id,
                'name'        => $eng->name,
                'email'       => $eng->email,
                'position'    => $eng->position ?: 'Field Engineer',
                'role'        => $prevMeta['role'] ?? null,
                'division'    => $eng->division ? preg_replace('/^Divisi\s+/i', 'Tim ', $eng->division->name) : 'Tim Teknis',
                'assigned_at' => $prevMeta['assigned_at'] ?? now()->format('d M Y H:i'),
                'assigned_by' => $prevMeta['assigned_by'] ?? $leadName,
            ];
        }

        $handoverData['assigned_engineers'] = $mergedAssignedList;
        if (!empty($validated['notes'])) {
            $handoverData['team_delegation_notes'] = $validated['notes'];
        }
        $handoverData['team_delegated_at'] = now()->format('d M Y H:i');
        $handoverData['team_delegated_by_id'] = auth()->id();
        $handoverData['team_delegated_by_name'] = $leadName;

        $project->handover_data = $handoverData;
        $project->save();

        $summaryMsg = "Delegasi Managed Service berhasil disimpan ({$updatedPmCount} siklus PM, {$updatedCmCount} tiket CM diperbarui).";
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'            => true,
                'message'            => $summaryMsg,
                'assigned_engineers' => $mergedAssignedList,
            ]);
        }

        return back()->with('success', $summaryMsg);
    }

    /**
     * Ringkasan Detail Proyek Read-Only untuk Pop-up Lead Engineer (PMO & Managed Service, termasuk BOQ, tanpa Expenses)
     */
    public function leadDetailSummary(Request $request, Project $project)
    {
        $project->load(['pm:id,name', 'division:id,name', 'msAcceptedBy:id,name']);

        $isMs = ($project->handover_target === 'managed_service')
            || strtolower($project->stage ?? '') === 'operate'
            || in_array($project->ms_handover_status, ['Accepted', 'Approved'], true);

        $dash = $this->prepareProjectDashboardData($project, $request);

        // BOQ Items & Locations (read-only, tanpa nominal biaya)
        $boqItemsCollection = $dash['boqItems'] ?? collect();
        $boqItems = collect($boqItemsCollection)->map(function ($b, $idx) {
            return [
                'item_no'       => $b['item_no'] ?? ($idx + 1),
                'brand'         => $b['brand'] ?? '-',
                'item'          => $b['item'] ?? '-',
                'description'   => $b['description'] ?? '-',
                'qty'           => $b['qty'] ?? 0,
                'formatted_qty' => $b['formatted_qty'] ?? \App\Models\ProjectBoqItem::formatQty($b['qty'] ?? 0),
                'unit'          => $b['unit'] ?? 'pcs',
            ];
        })->values()->all();

        $boqTotalQty = collect($boqItems)->sum(fn($b) => (float) ($b['qty'] ?? 0));
        $boqLocations = collect($dash['boqLocations'] ?? [])->map(function ($loc) {
            return [
                'location_name' => $loc['location_name'] ?? '-',
                'address'       => $loc['address'] ?? '-',
            ];
        })->values()->all();

        if ($isMs) {
            $cycles = \Illuminate\Support\Facades\Schema::hasTable('managed_service_pm_cycles')
                ? \App\Models\ManagedServicePmCycle::with('assignedEngineer:id,name')->where('project_id', $project->id)->orderBy('cycle_number')->get()
                : collect();
            $tickets = \Illuminate\Support\Facades\Schema::hasTable('managed_service_tickets')
                ? \App\Models\ManagedServiceTicket::with('assignedEngineer:id,name')->where('project_id', $project->id)->get()
                : collect();

            $totalCycles = $cycles->count();
            $completedCycles = $cycles->where('activity_status', 'Completed')->count();
            $pmPercent = $totalCycles > 0 ? (int) round(($completedCycles / $totalCycles) * 100) : (int) ($project->progress ?? 0);

            $activeTickets = $tickets->whereNotIn('status', ['Resolved', 'Closed'])->count();
            $closedTickets = $tickets->whereIn('status', ['Resolved', 'Closed'])->count();

            $targetSla = (float) ($project->target_sla ?? 99.5);
            $slaMetCount = $tickets->where('is_sla_breached', false)->count();
            $slaPct = $tickets->count() > 0 ? round(($slaMetCount / $tickets->count()) * 100, 1) : 100.0;
            $isSlaMet = $slaPct >= $targetSla || $tickets->where('is_sla_breached', true)->count() === 0;

            $sdmNames = collect();
            foreach ($cycles as $c) {
                if (is_array($c->assigned_engineers) && count($c->assigned_engineers) > 0) {
                    foreach ($c->assigned_engineers as $ae) {
                        if (!empty($ae['name'])) {
                            $sdmNames->push($ae['name']);
                        }
                    }
                } elseif ($c->assignedEngineer) {
                    $sdmNames->push($c->assignedEngineer->name);
                }
            }
            foreach ($tickets->whereNotIn('status', ['Resolved', 'Closed']) as $t) {
                if ($t->assignedEngineer) {
                    $sdmNames->push($t->assignedEngineer->name);
                }
            }
            foreach (($dash['assignedEngineers'] ?? []) as $ae) {
                if (!empty($ae['name'])) {
                    $sdmNames->push($ae['name']);
                }
            }
            $sdmNamesList = $sdmNames->filter()->unique()->values()->all();

            $startDate = $project->start_date ? \Carbon\Carbon::parse($project->start_date) : null;
            $deadlineDate = $project->deadline ? \Carbon\Carbon::parse($project->deadline) : null;
            $totalDays = ($startDate && $deadlineDate) ? max(1, (int) round($startDate->diffInDays($deadlineDate)) + 1) : null;
            $daysRemMs = $deadlineDate ? (int) now()->startOfDay()->diffInDays($deadlineDate->copy()->startOfDay(), false) : null;

            $tier = $project->sla_tier ?: ($project->handover_data['sla_tier'] ?? 'Gold');
            $freqLabel = $project->pm_frequency ?: ($project->handover_data['pm_frequency'] ?? '1 Tahun');

            $item = [
                'id'              => $project->id,
                'is_ms'           => true,
                'category'        => 'MANAGED SERVICE',
                'name'            => $project->name,
                'client'          => $project->client ?: '-',
                'location'        => $project->location ?: 'On-Site Klien',
                'duration_label'  => $totalDays ? ($totalDays . ' Hari Kontrak') : $freqLabel,
                'date_range_label'=> ($startDate ? $startDate->format('d M Y') : '-') . ' s/d ' . ($deadlineDate ? $deadlineDate->format('d M Y') : '-'),
                'days_rem_label'  => $daysRemMs !== null
                    ? ($daysRemMs < 0 ? 'Berakhir ' . abs($daysRemMs) . ' Hari lalu' : $daysRemMs . ' Hari Sisa')
                    : 'Kontrak Berjalan',
                'pm_role_label'   => 'PIC MS',
                'pm_name'         => $project->msAcceptedBy ? $project->msAcceptedBy->name : 'Tim Managed Service',
                'sdm_names'       => $sdmNamesList,
                'progress_pct'    => $pmPercent,
                'progress_sub'    => "{$completedCycles} / {$totalCycles} Siklus PM • Tiket CM: {$activeTickets} Aktif / {$closedTickets} Closed",
                'health_status'   => $isSlaMet ? ("SLA Terpenuhi ({$slaPct}%)") : ("Perlu Perhatian ({$slaPct}%)"),
                'last_doc_number' => 'SLA Report #' . $project->id,
                'boq_items'       => $boqItems,
                'boq_total_items' => count($boqItems),
                'boq_total_qty'   => \App\Models\ProjectBoqItem::formatQty($boqTotalQty),
                'boq_locations'   => $boqLocations,
                'exports'         => [
                    [
                        'label' => 'Laporan Kinerja & SLA Proyek (PDF)',
                        'desc'  => 'Rekap siklus Preventive Maintenance, Tiket CM & kepatuhan SLA',
                        'url'   => route('lead.ms.export_pdf', ['project' => $project->id]),
                        'badge' => 'PDF SLA',
                    ],
                    [
                        'label' => 'Daftar BOQ Proyek (PDF)',
                        'desc'  => 'Daftar Bill of Quantities (Brand, Item, Spesifikasi, Qty & Unit)',
                        'url'   => route('pmo.projects.export_pdf', ['project' => $project->id, 'type' => 'boq', 'readonly' => 1]),
                        'badge' => 'BOQ',
                    ],
                ],
            ];
        } else {
            $totalProjectDays = (int) ($dash['totalProjectDays'] ?? 30);
            $wbsStartDate = $dash['wbsStartDate'] ?? null;
            $wbsEndDate = $dash['wbsEndDate'] ?? null;
            $daysRem = $dash['daysRemaining'] ?? null;
            $actualProgress = round((float) ($dash['actualEV'] ?? $project->progress ?? 0), 1);
            $rawHealth = $dash['healthStatus'] ?? ($dash['healthStatusText'] ?? 'On-Track');
            $health = match (strtolower((string) $rawHealth)) {
                'completed', 'done' => 'Completed',
                'delayed', 'red'    => 'Delayed',
                'at-risk', 'warning', 'yellow' => 'At-Risk',
                default => ($actualProgress >= 100 ? 'Completed' : 'On-Track'),
            };
            $sdmNamesList = collect($dash['assignedEngineers'] ?? [])->pluck('name')->filter()->unique()->values()->all();

            $item = [
                'id'              => $project->id,
                'is_ms'           => false,
                'category'        => 'PMO IMPLEMENTASI',
                'name'            => $project->name,
                'client'          => $project->client ?: '-',
                'location'        => $project->location ?: 'On-Site Klien',
                'duration_label'  => $totalProjectDays . ' Hari Total',
                'date_range_label'=> ($wbsStartDate ? $wbsStartDate->format('d M Y') : '-') . ' s/d ' . ($wbsEndDate ? $wbsEndDate->format('d M Y') : '-'),
                'days_rem_label'  => ($daysRem !== null && $health !== 'Completed')
                    ? ($daysRem < 0 ? 'Terlambat ' . abs((int) $daysRem) . ' Hari' : ((int) $daysRem) . ' Hari Sisa')
                    : ($health === 'Completed' ? 'Selesai' : '-'),
                'pm_role_label'   => 'PIC / PM',
                'pm_name'         => $project->pm ? $project->pm->name : 'Belum Ditentukan',
                'sdm_names'       => $sdmNamesList,
                'progress_pct'    => $actualProgress,
                'progress_sub'    => ($dash['completedTasks'] ?? 0) . ' / ' . ($dash['totalTasks'] ?? 0) . ' Tasks selesai',
                'health_status'   => $health,
                'last_doc_number' => $dash['lastDocNumber'] ?: '-',
                'boq_items'       => $boqItems,
                'boq_total_items' => count($boqItems),
                'boq_total_qty'   => \App\Models\ProjectBoqItem::formatQty($boqTotalQty),
                'boq_locations'   => $boqLocations,
                'exports'         => [
                    [
                        'label' => 'Laporan Kemajuan & WBS (PDF)',
                        'desc'  => 'Kurva S & Jadwal WBS Deliverables',
                        'url'   => route('pmo.projects.export_pdf', ['project' => $project->id, 'type' => 'client', 'readonly' => 1]),
                        'badge' => 'WBS & Kurva S',
                    ],
                    [
                        'label' => 'Weekly Progress & WBS (PDF)',
                        'desc'  => 'Rincian jadwal kerja & progres mingguan',
                        'url'   => route('pmo.projects.export_pdf', ['project' => $project->id, 'type' => 'weekly', 'readonly' => 1]),
                        'badge' => 'WBS',
                    ],
                    [
                        'label' => 'Laporan Kurva S (PDF)',
                        'desc'  => 'Grafik Kurva S & progres kumulatif',
                        'url'   => route('pmo.projects.export_pdf', ['project' => $project->id, 'type' => 'scurve', 'readonly' => 1]),
                        'badge' => 'Kurva S',
                    ],
                    [
                        'label' => 'Daftar BOQ Proyek (PDF)',
                        'desc'  => 'Daftar Bill of Quantities (Qty & Unit)',
                        'url'   => route('pmo.projects.export_pdf', ['project' => $project->id, 'type' => 'boq', 'readonly' => 1]),
                        'badge' => 'BOQ',
                    ],
                ],
            ];
        }

        return response()->json([
            'success' => true,
            'item'    => $item,
        ]);
    }

    /**
     * PM Membuat & Mendelegasikan Task Teknis (WBS) Cepat ke Personil Proyek
     */
    /**
     * PM Membuat Task Teknis WBS Baru (Bukan dari Sales, PM buat & kelola sendiri)
     */
    public function storeTask(Request $request, Project $project)
    {
        $rawTitle = trim((string) $request->input('title', ''));
        if ($rawTitle === '__custom__' || empty($rawTitle)) {
            $rawTitle = trim((string) $request->input('title_custom', ''));
        }
        if (!empty($rawTitle)) {
            $request->merge(['title' => $rawTitle]);
        }

        $validated = $request->validate([
            'title'         => 'required|string|max:255',
            'duration_days' => 'nullable|integer|min:1|max:365',
            'starting_day'  => 'nullable|integer|min:0|max:365',
            'finish_day'    => 'nullable|integer|min:0|max:365',
            'planned_start' => 'nullable|integer|min:0|max:365',
            'start_date'    => 'nullable|date',
            'deadline'      => 'nullable|date',
            'bobot'         => 'nullable|numeric|min:0|max:100',
            'daily_weight'  => 'nullable|numeric|min:0|max:100',
            'progress'      => 'nullable|numeric|min:0|max:100',
            'status'        => 'nullable|string|max:50',
            'priority'      => 'nullable|in:Low,Medium,High',
            'engineer_id'   => 'nullable|exists:users,id',
            'description'   => 'nullable|string|max:2000',
        ]);

        $duration = (int) ($validated['duration_days'] ?? 1);
        $plannedStart = $request->filled('planned_start') ? (int) $request->input('planned_start') : ($request->filled('starting_day') ? (int) $request->input('starting_day') : 0);
        $startingDay = $request->filled('starting_day') ? (int) $request->input('starting_day') : $plannedStart;
        $finishDay = $request->filled('finish_day') ? (int) $request->input('finish_day') : ($startingDay + $duration);
        $duration = max(1, $finishDay - $startingDay);
        $week = $request->filled('week') 
            ? (int) $request->input('week') 
            : max(1, (int) ceil(($finishDay > 0 ? $finishDay : ($startingDay + 1)) / 7));

        $projStart = $project->start_date ? Carbon::parse($project->start_date)->startOfDay() : now()->startOfDay();
        $startDate = !empty($validated['start_date']) ? Carbon::parse($validated['start_date']) : $projStart->copy()->addDays($startingDay);
        if (!empty($validated['deadline'])) {
            $deadline = Carbon::parse($validated['deadline']);
        } else {
            $deadline = $startDate->copy()->addDays(max(0, $duration - 1))->endOfDay();
        }

        $progress = isset($validated['progress']) ? (int) $validated['progress'] : 0;
        $status = $validated['status'] ?? ($progress >= 100 ? 'Completed' : ($progress > 0 ? 'In Progress' : 'Not Started'));

        $bobotVal = isset($validated['bobot']) && is_numeric($validated['bobot']) ? (float) $validated['bobot'] : 0.0;
        $dailyWeight = (isset($validated['daily_weight']) && is_numeric($validated['daily_weight']) && $validated['daily_weight'] !== '')
            ? round((float) $validated['daily_weight'], 2)
            : 1.03;

        $desc = $validated['description'] ?? '';
        $metaParts = [
            "Bobot: " . round($bobotVal, 2) . "%",
            "StartingDay: {$startingDay}",
            "FinishDay: {$finishDay}",
            "PlannedStart: {$plannedStart}",
            "Week: {$week}",
            "DailyWeight: {$dailyWeight}%"
        ];
        $cleanDesc = trim(preg_replace('/\[[^\]]+\]/i', '', $desc));
        $desc = ($cleanDesc ? $cleanDesc . ' ' : '') . '[' . implode(' | ', $metaParts) . ']';

        $engineerId = $validated['engineer_id'] ?? null;
        if (!$engineerId) {
            $assignedEngs = $project->handover_data['assigned_engineers'] ?? [];
            if (!empty($assignedEngs)) {
                $engineerId = $assignedEngs[0]['id'] ?? null;
            }
        }
        if (!$engineerId) {
            $engineerId = auth()->id();
        }

        $task = Task::create([
            'title'       => $validated['title'],
            'project_id'  => $project->id,
            'engineer_id' => $engineerId,
            'priority'    => $validated['priority'] ?? 'Medium',
            'status'      => $status,
            'start_date'  => $startDate->format('Y-m-d'),
            'deadline'    => $deadline->format('Y-m-d 18:00:00'),
            'description' => $desc ?: null,
            'progress'    => $progress,
            'created_by'  => auth()->id() ?: ($defaultEngineerId ?: 1),
        ]);

        if (\Illuminate\Support\Facades\Schema::hasTable('task_user') && $engineerId) {
            $task->engineers()->sync([$engineerId]);
        }

        $this->syncProjectProgressFromTasks($project);

        return back()->with('success', "Task WBS '{$task->title}' berhasil ditambahkan ke proyek oleh PM!");
    }

    /**
     * PM Mengubah Task Teknis WBS (Edit Task)
     */
    public function updateTask(Request $request, Task $task)
    {
        $validated = $request->validate([
            'title'         => 'required|string|max:255',
            'duration_days' => 'nullable|integer|min:1|max:365',
            'starting_day'  => 'nullable|integer|min:0|max:365',
            'finish_day'    => 'nullable|integer|min:0|max:365',
            'planned_start' => 'nullable|integer|min:0|max:365',
            'start_date'    => 'nullable|date',
            'deadline'      => 'nullable|date',
            'bobot'         => 'nullable|numeric|min:0|max:100',
            'daily_weight'  => 'nullable|numeric|min:0|max:100',
            'progress'      => 'nullable|numeric|min:0|max:100',
            'status'        => 'nullable|string|max:50',
            'priority'      => 'nullable|in:Low,Medium,High',
            'engineer_id'   => 'nullable|exists:users,id',
            'description'   => 'nullable|string|max:2000',
        ]);

        $oldDesc = $task->description ?? '';
        $defaultStartDay = preg_match('/StartingDay:\s*(\d+)/i', $oldDesc, $sdm) ? (int)$sdm[1] : 0;
        $defaultPlannedStart = preg_match('/PlannedStart:\s*(\d+)/i', $oldDesc, $psm) ? (int)$psm[1] : $defaultStartDay;
        $startingDay = $request->filled('starting_day') 
            ? (int) $request->input('starting_day') 
            : ($request->filled('planned_start') ? (int) $request->input('planned_start') : $defaultStartDay);
        $plannedStart = $startingDay;
        
        $duration = (int) ($validated['duration_days'] ?? 1);
        if ($request->filled('finish_day')) {
            $finishDay = (int) $request->input('finish_day');
            if ($finishDay > $startingDay) {
                $duration = $finishDay - $startingDay;
            } else {
                $finishDay = $startingDay + $duration;
            }
        } else {
            $finishDay = $startingDay + $duration;
        }

        $calculatedWeek = max(1, (int) ceil(($finishDay > 0 ? $finishDay : ($startingDay + 1)) / 7));
        $week = $request->filled('week') 
            ? (int) $request->input('week') 
            : ($task->week ? (int) $task->week : (preg_match('/Week:\s*(\d+)/i', $oldDesc, $wm) ? (int)$wm[1] : $calculatedWeek));

        $startDate = !empty($validated['start_date']) ? Carbon::parse($validated['start_date']) : ($task->start_date ? Carbon::parse($task->start_date) : now());
        if (!empty($validated['deadline'])) {
            $deadline = Carbon::parse($validated['deadline']);
        } else {
            $deadline = $startDate->copy()->addDays(max(0, $duration - 1))->endOfDay();
        }

        $progress = isset($validated['progress']) ? (int) $validated['progress'] : (int) $task->progress;
        $status = $validated['status'] ?? ($progress >= 100 ? 'Completed' : ($progress > 0 ? 'In Progress' : 'Not Started'));

        $bobotVal = (isset($validated['bobot']) && is_numeric($validated['bobot'])) ? (float) $validated['bobot'] : (preg_match('/Bobot:\s*([\d\.]+)%/i', $oldDesc, $bm) ? (float)$bm[1] : 0.0);
        if (isset($validated['daily_weight']) && is_numeric($validated['daily_weight']) && $validated['daily_weight'] !== '') {
            $dailyWeight = round((float) $validated['daily_weight'], 2);
        } elseif (preg_match('/DailyWeight:\s*([\d\.]+)%/i', $oldDesc, $dwm)) {
            $dailyWeight = (float) $dwm[1];
        } else {
            $dailyWeight = 1.03;
        }

        $desc = $validated['description'] ?? ($task->description ?? '');
        $metaParts = [
            "Bobot: " . round($bobotVal, 2) . "%",
            "StartingDay: {$startingDay}",
            "FinishDay: {$finishDay}",
            "PlannedStart: {$plannedStart}",
            "Week: {$week}",
            "DailyWeight: {$dailyWeight}%"
        ];
        $cleanText = trim(preg_replace('/\[[^\]]+\]/i', '', $desc));
        $desc = ($cleanText ? $cleanText . ' ' : '') . '[' . implode(' | ', $metaParts) . ']';

        $updateData = [
            'title'       => $validated['title'],
            'priority'    => $validated['priority'] ?? ($task->priority ?: 'Medium'),
            'status'      => $status,
            'start_date'  => $startDate->format('Y-m-d'),
            'deadline'    => $deadline->format('Y-m-d 18:00:00'),
            'description' => $desc ?: null,
            'progress'    => $progress,
        ];

        if (!empty($validated['engineer_id'])) {
            $updateData['engineer_id'] = $validated['engineer_id'];
            if (\Illuminate\Support\Facades\Schema::hasTable('task_user')) {
                $task->engineers()->sync([$validated['engineer_id']]);
            }
        }

        $task->update($updateData);

        if ($task->project) {
            $this->syncProjectProgressFromTasks($task->project);
        }

        return back()->with('success', "Task WBS '{$task->title}' berhasil diperbarui oleh PM!");
    }

    /**
     * PM Menghapus Task Teknis WBS
     */
    public function destroyTask(Request $request, Task $task)
    {
        $project = $task->project;
        $title = $task->title;
        if (\Illuminate\Support\Facades\Schema::hasTable('task_user')) {
            $task->engineers()->detach();
        }
        $task->forceDelete();

        if ($project) {
            $this->syncProjectProgressFromTasks($project);
        }

        return back()->with('success', "Task WBS '{$title}' berhasil dihapus dari proyek.");
    }

    private function syncProjectProgressFromTasks(Project $project)
    {
        $tasks = $project->tasks()->get();
        if ($tasks->isEmpty()) {
            return;
        }

        $totalCumulative = 0;
        $totalBobotSum = 0;
        $tasksData = [];

        foreach ($tasks as $t) {
            $bobot = null;
            if (preg_match('/Bobot:\s*([\d\.]+)%/i', $t->description ?? '', $m)) {
                $bobot = (float) $m[1];
            }
            $dur = (int) ($t->duration ?? 1);
            $prog = (float) ($t->progress ?? 0);
            $tasksData[] = [
                'task' => $t,
                'bobot' => $bobot,
                'duration' => $dur,
                'progress' => $prog,
            ];
            if ($bobot !== null) {
                $totalBobotSum += $bobot;
            }
        }

        if ($totalBobotSum > 0) {
            foreach ($tasksData as $td) {
                $totalCumulative += (($td['bobot'] ?? 0) * ($td['progress'] / 100.0));
            }
        } else {
            $totalDur = array_sum(array_column($tasksData, 'duration'));
            if ($totalDur > 0) {
                foreach ($tasksData as $td) {
                    $weight = ($td['duration'] / $totalDur) * 100.0;
                    $totalCumulative += ($weight * ($td['progress'] / 100.0));
                }
            } else {
                $avgProg = array_sum(array_column($tasksData, 'progress')) / count($tasksData);
                $totalCumulative = $avgProg;
            }
        }

        $project->progress = min(100.0, max(0.0, round($totalCumulative, 2)));
        $project->saveQuietly();
    }

    public function quickStoreTask(Request $request, Project $project)
    {
        $rawTitle = trim((string) $request->input('title', ''));
        if ($rawTitle === '__custom__' || empty($rawTitle)) {
            $rawTitle = trim((string) $request->input('title_custom', ''));
        }
        if (!empty($rawTitle)) {
            $request->merge(['title' => $rawTitle]);
        }

        // Mendukung penugasan ke satu atau beberapa engineer pelaksana
        $engineerIds = $request->input('engineer_ids', []);
        if (empty($engineerIds) && $request->filled('engineer_id')) {
            $engineerIds = [$request->input('engineer_id')];
        }
        $engineerIds = array_values(array_filter(array_unique(array_map('intval', (array) $engineerIds))));

        if (empty($engineerIds)) {
            return back()->with('error', 'Silakan pilih minimal satu engineer pelaksana.')->withInput();
        }

        $validated = $request->validate([
            'title'        => 'required|string|max:255',
            'priority'     => 'required|in:Low,Medium,High',
            'start_date'   => 'nullable|date',
            'deadline'     => 'nullable|date',
            'description'  => 'nullable|string|max:2000',
        ]);

        $primaryEngineerId = $engineerIds[0];

        $startDate = $validated['start_date'] ?? now()->toDateString();
        $deadlineStr = !empty($validated['deadline']) 
            ? substr($validated['deadline'], 0, 10) . ' 18:00:00' 
            : ($project->deadline ? $project->deadline->format('Y-m-d') . ' 18:00:00' : now()->addWeeks(2)->format('Y-m-d') . ' 18:00:00');

        $task = Task::create([
            'title'       => $validated['title'],
            'project_id'  => $project->id,
            'engineer_id' => $primaryEngineerId,
            'priority'    => $validated['priority'],
            'status'      => 'Assigned',
            'start_date'  => $startDate,
            'deadline'    => $deadlineStr,
            'description' => $validated['description'] ?? null,
            'progress'    => 0,
            'attachments' => 0,
            'created_by'  => auth()->id() ?: ($defaultEngineerId ?: 1),
        ]);

        if (\Illuminate\Support\Facades\Schema::hasTable('task_user')) {
            $task->engineers()->sync($engineerIds);
        }

        // Notifikasi ke seluruh engineer penerima tugas dari PM
        foreach ($engineerIds as $engId) {
            try {
                \App\Models\Notification::create([
                    'user_id' => $engId,
                    'title'   => 'Tugas Teknis Baru (PM): ' . $task->title,
                    'message' => "Project Manager telah menugaskan tugas '{$task->title}' pada proyek '{$project->name}'.",
                    'type'    => 'task_assigned',
                    'url'     => route('tasks.index'),
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {}
        }

        $assignedCount = count($engineerIds);
        $firstEng = User::find($primaryEngineerId);
        $engText = $assignedCount > 1 
            ? ($firstEng ? $firstEng->name : 'Engineer') . " (+" . ($assignedCount - 1) . " engineer lainnya)"
            : ($firstEng ? $firstEng->name : 'engineer');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Task "' . $task->title . '" berhasil dibuat dan didelegasikan ke ' . $engText . '!',
                'task'    => $task,
            ]);
        }

        return back()->with('success', 'Task "' . $task->title . '" berhasil dibuat dan didelegasikan ke ' . $engText . '!');
    }

    /**
     * Unduh Template Excel Resmi untuk Import Task WBS Proyek
     */
    public function downloadTaskTemplateExcel(Project $project)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template WBS');

        // Headers (A-F, tanpa kolom Tgl Mulai dan Tgl Selesai)
        $headers = [
            'A1' => 'No',
            'B1' => 'Nama Tugas / Deliverable (WBS)',
            'C1' => 'Deskripsi Scope',
            'D1' => 'Durasi (Hari)',
            'E1' => 'Bobot (%)',
            'F1' => 'Progress (%)',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        // Header Styling
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
                'name' => 'Calibri',
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '8F0A0D'], // Brand Red
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC'],
                ],
            ],
        ];
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Sample Data Rows (Realistic networking project tasks)
        $sampleRows = [
            [1, 'Staging & Inventarisasi Perangkat', 'Pengecekan fisik perangkat dan staging konfigurasi dasar', 5, 15.00, 0],
            [2, 'Instalasi Rak & Penarikan Kabel (Cabling)', 'Penarikan kabel UTP Cat6 dan patching rack IDF', 7, 25.00, 0],
            [3, 'Konfigurasi VLAN & Routing Protokol', 'Setup VLAN Trunking, OSPF/BGP, dan access list keamanan', 5, 20.00, 0],
            [4, 'Pengujian Sistem & UAT Bersama Klien', 'User Acceptance Testing fungsionalitas failover & speed test', 4, 20.00, 0],
            [5, 'Dokumentasi As-Built & BAST 1', 'Penyusunan laporan akhir, topologi as-built, dan serah terima', 5, 20.00, 0],
        ];

        $r = 2;
        foreach ($sampleRows as $row) {
            $sheet->setCellValue('A' . $r, $row[0]);
            $sheet->setCellValue('B' . $r, $row[1]);
            $sheet->setCellValue('C' . $r, $row[2]);
            $sheet->setCellValue('D' . $r, $row[3]);
            $sheet->setCellValue('E' . $r, $row[4]);
            $sheet->setCellValue('F' . $r, $row[5]);

            $sheet->getStyle("A{$r}:F{$r}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$r}:F{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getRowDimension($r)->setRowHeight(22);
            $r++;
        }

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(40);
        $sheet->getColumnDimension('C')->setWidth(50);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(15);

        $safeName = Str::slug($project->name ?: 'Proyek');
        $filename = 'Template_WBS_' . $safeName . '.xlsx';

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="' . $filename . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    /**
     * Import File Excel Spreadsheet Menjadi Task WBS Proyek
     */
    public function importTasksExcel(Request $request, Project $project)
    {
        $request->validate([
            'excel_file'           => 'required|file|max:10240', // Maks 10MB
            'mode'                 => 'nullable|in:append,replace',
            'execution_start_date' => 'nullable|date',
            'execution_end_date'   => 'nullable|date',
        ]);

        $file = $request->file('excel_file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['xlsx', 'xls', 'csv'])) {
            return back()->with('error', 'Format file tidak didukung. Harap unggah file .xlsx, .xls, atau .csv');
        }

        // Validasi Periode Pelaksanaan Pekerjaan vs Kontrak
        $contractDeadline = $project->deadline ? Carbon::parse($project->deadline)->endOfDay() : null;
        $contractStart = $project->start_date ? Carbon::parse($project->start_date)->startOfDay() : null;

        $executionStartDate = $request->input('execution_start_date');
        $executionEndDate = $request->input('execution_end_date');

        $execStart = $executionStartDate ? Carbon::parse($executionStartDate)->startOfDay() : ($contractStart ?: now()->startOfDay());
        $execEnd = $executionEndDate ? Carbon::parse($executionEndDate)->endOfDay() : ($contractDeadline ?: $execStart->copy()->addMonths(1)->endOfDay());

        // Aturan: Tanggal selesai pelaksanaan TIDAK BOLEH melebihi batas akhir kontrak proyek
        if ($contractDeadline && $execEnd->gt($contractDeadline)) {
            return back()->with('error', 'Target Selesai Pelaksanaan (' . $execEnd->format('d M Y') . ') tidak boleh melebihi tanggal batas akhir kontrak proyek (' . $contractDeadline->format('d M Y') . ')!');
        }

        if ($execEnd->lt($execStart)) {
            return back()->with('error', 'Target Selesai Pelaksanaan tidak boleh lebih awal dari Tanggal Mulai Pelaksanaan.');
        }

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (empty($rows) || count($rows) < 2) {
                return back()->with('error', 'File Excel kosong atau tidak memiliki data baris.');
            }

            // Cari baris header (biasanya baris 1)
            $headerRowIdx = 1;
            foreach ($rows as $idx => $rData) {
                $joined = strtolower(implode(' ', array_filter($rData)));
                if (str_contains($joined, 'nama') || str_contains($joined, 'wbs') || str_contains($joined, 'tugas') || str_contains($joined, 'task')) {
                    $headerRowIdx = $idx;
                    break;
                }
            }

            // Mode replace: Hapus task lama jika PM memilih opsi reset / timpa
            if ($request->input('mode') === 'replace') {
                $project->tasks()->delete();
            }

            $importedCount = 0;
            $defaultEngineerId = null;
            $assignedEngs = $project->handover_data['assigned_engineers'] ?? [];
            if (!empty($assignedEngs)) {
                $defaultEngineerId = $assignedEngs[0]['id'] ?? null;
            }
            if (!$defaultEngineerId) {
                $defaultEngineerId = auth()->id();
            }

            $currentTaskStart = $execStart->copy();

            // Iterasi baris data (setelah header)
            foreach ($rows as $idx => $row) {
                if ($idx <= $headerRowIdx) {
                    continue;
                }

                // Kolom B atau Kolom A: Nama Tugas / WBS
                $title = trim((string) ($row['B'] ?? ''));
                if (empty($title) && !empty($row['A']) && !is_numeric($row['A'])) {
                    $title = trim((string) $row['A']);
                }

                if (empty($title)) {
                    continue; // Lewati baris kosong
                }

                // Deskripsi Scope
                $rawDesc = trim((string) ($row['C'] ?? ''));

                // Durasi (Hari)
                $duration = 1;
                if (!empty($row['D']) && is_numeric($row['D'])) {
                    $duration = max(1, (int) $row['D']);
                }

                // Cek format kolom: jika file lama 8 kolom (ada tanggal di E/F atau bobot di G/H)
                $isLegacyFormat = (!empty($row['G']) || !empty($row['H'])) || (
                    isset($row['E']) && (str_contains((string)$row['E'], '-') || (is_numeric($row['E']) && (float)$row['E'] > 30000))
                );

                if ($isLegacyFormat) {
                    $rawBobot = $row['G'] ?? null;
                    $rawProgress = $row['H'] ?? null;
                } else {
                    $rawBobot = $row['E'] ?? null;
                    $rawProgress = $row['F'] ?? null;
                }

                // Jadwal otomatis task dalam periode pelaksanaan
                $taskStart = $currentTaskStart->copy();
                $taskEnd = $taskStart->copy()->addDays(max(0, $duration - 1))->setTime(18, 0, 0);

                if ($taskEnd->gt($execEnd)) {
                    $taskEnd = $execEnd->copy();
                }
                if ($contractDeadline && $taskEnd->gt($contractDeadline)) {
                    $taskEnd = $contractDeadline->copy();
                }

                // Geser tanggal task berikutnya
                $currentTaskStart = $taskEnd->copy()->startOfDay()->addDay();
                if ($currentTaskStart->gt($execEnd)) {
                    $currentTaskStart = $execEnd->copy()->startOfDay();
                }

                // Bobot (%)
                $bobotVal = null;
                if (!empty($rawBobot)) {
                    $cleanBobot = str_replace(['%', ' '], '', (string) $rawBobot);
                    $cleanBobot = str_replace(',', '.', $cleanBobot);
                    if (is_numeric($cleanBobot)) {
                        $bobotVal = (float) $cleanBobot;
                    }
                }

                // Hitung offset hari dari awal pelaksanaan untuk jadwal WBS
                $startingDay = max(0, (int) round($execStart->diffInDays($taskStart)));
                $finishDay = $startingDay + $duration;

                // Sisipkan metadata tag ke deskripsi
                $tagParts = [];
                if ($bobotVal !== null) {
                    $formattedBobot = number_format($bobotVal, 2, '.', '');
                    $tagParts[] = "[Bobot: {$formattedBobot}%]";
                }
                $tagParts[] = "[Duration: {$duration}]";
                $tagParts[] = "[StartingDay: {$startingDay}]";
                $tagParts[] = "[FinishDay: {$finishDay}]";
                $descWithBobot = trim(implode(' ', $tagParts) . ' ' . $rawDesc);

                // Progress (%)
                $progress = 0;
                if (!empty($rawProgress)) {
                    $cleanProg = str_replace(['%', ' '], '', (string) $rawProgress);
                    $cleanProg = str_replace(',', '.', $cleanProg);
                    if (is_numeric($cleanProg)) {
                        $progress = max(0, min(100, (int) round((float) $cleanProg)));
                    }
                }

                // Status
                $status = 'Not Started';
                if ($progress >= 100) {
                    $status = 'Completed';
                } elseif ($progress > 0) {
                    $status = 'In Progress';
                }

                // Buat Task WBS di database
                $createdTask = Task::create([
                    'title'       => $title,
                    'project_id'  => $project->id,
                    'engineer_id' => $defaultEngineerId,
                    'priority'    => 'Medium',
                    'status'      => $status,
                    'start_date'  => $taskStart->format('Y-m-d'),
                    'deadline'    => $taskEnd->format('Y-m-d H:i:s'),
                    'description' => $descWithBobot ?: null,
                    'progress'    => $progress,
                    'attachments' => 0,
                    'created_by'  => auth()->id() ?: ($defaultEngineerId ?: 1),
                ]);

                if ($defaultEngineerId && \Illuminate\Support\Facades\Schema::hasTable('task_user')) {
                    $createdTask->engineers()->sync([$defaultEngineerId]);
                }

                $importedCount++;
            }

            if ($importedCount === 0) {
                return back()->with('error', 'Tidak ada data task yang valid berhasil diimpor. Pastikan kolom Nama Tugas terisi.');
            }

            $project->syncStatusWithTasks();

            return back()->with('success', "Berhasil mengimpor {$importedCount} task WBS dari file Excel ke proyek!");

        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }
    }

    /**
     * Buat Proyek Baru Secara Manual oleh PMO (Direct Delivery / Canvas Kosong)
     */
    public function storeManualProject(Request $request)
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:255',
            'client'            => 'required|string|max:255',
            'sales_name'        => 'nullable|string|max:255',
            'customer_pic'      => 'nullable|string|max:255',
            'location'          => 'nullable|string|max:255',
            'division_id'       => 'nullable|string',
            'custom_team_name'  => 'nullable|string|max:100',
            'teams'             => 'nullable|array',
            'pm_id'             => 'required|exists:users,id',
            'so_number'         => 'nullable|string|max:100',
            'contract_value'    => 'nullable|string',
            'po_spk_number'     => 'nullable|string|max:100',
            'project_type'      => 'nullable|string|max:100',
            'start_date'        => 'nullable|date',
            'deadline'          => 'nullable|date',
            'description'       => 'nullable|string|max:2000',
        ]);

        // 1. Tentukan Tim Teknis Pelaksana (Dapat memilih lebih dari satu atau ketik manual)
        $teams = (array) $request->input('teams', []);
        if ($request->filled('custom_team_name')) {
            $teams[] = $request->input('custom_team_name');
        } elseif (empty($teams) && $request->filled('division_id') && $request->input('division_id') !== '__custom__') {
            $divObj = Division::find($request->input('division_id'));
            if ($divObj) {
                $teams[] = preg_replace('/^Divisi\s+/i', 'Tim ', $divObj->name);
            }
        }

        $cleanTeams = [];
        foreach ($teams as $t) {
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

        $hasNetwork = false;
        $hasSecurity = false;
        $customTeams = [];

        foreach ($cleanTeams as $teamName) {
            $lower = strtolower($teamName);
            if (str_contains($lower, 'net') && !str_contains($lower, 'sec')) {
                $hasNetwork = true;
            } elseif (str_contains($lower, 'sec') && !str_contains($lower, 'net')) {
                $hasSecurity = true;
            } elseif (str_contains($lower, 'net') && str_contains($lower, 'sec')) {
                $hasNetwork = true;
                $hasSecurity = true;
            } else {
                $customTeams[] = $teamName;
            }
        }

        $divisionId = null;
        if ($hasNetwork && $hasSecurity) {
            $netSecDiv = Division::where('name', 'like', '%Network & Security%')->orWhere('code', 'NET-SEC')->first();
            $divisionId = $netSecDiv ? $netSecDiv->id : 4;
        } elseif ($hasNetwork) {
            $netDiv = Division::where('code', 'NET')->orWhere('name', 'like', '%Network%')->first();
            $divisionId = $netDiv ? $netDiv->id : 1;
        } elseif ($hasSecurity) {
            $secDiv = Division::where('code', 'SEC')->orWhere('name', 'like', '%Security%')->first();
            $divisionId = $secDiv ? $secDiv->id : 2;
        } elseif (!empty($customTeams)) {
            $cName = $customTeams[0];
            $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $cName), 0, 4)) ?: 'TIM';
            $cDiv = Division::firstOrCreate(
                ['name' => $cName],
                ['code' => $code]
            );
            $divisionId = $cDiv->id;
        } else {
            $firstDiv = Division::first();
            $divisionId = $firstDiv ? $firstDiv->id : 1;
        }

        // Catat custom teams ke tabel divisions jika belum ada
        foreach ($customTeams as $cName) {
            $code = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $cName), 0, 4)) ?: 'TIM';
            Division::firstOrCreate(
                ['name' => $cName],
                ['code' => $code]
            );
        }

        // 2. Format Nilai Kontrak (bersihkan format Rupiah)
        $contractValue = null;
        if (!empty($validated['contract_value'])) {
            $cleanVal = preg_replace('/[^\d]/', '', (string) $validated['contract_value']);
            if (is_numeric($cleanVal)) {
                $contractValue = (float) $cleanVal;
            }
        }

        // 3. Periode Proyek
        $startDate = !empty($validated['start_date']) 
            ? Carbon::parse($validated['start_date'])->toDateString() 
            : now()->toDateString();

        $deadline = !empty($validated['deadline']) 
            ? Carbon::parse($validated['deadline'])->format('Y-m-d 18:00:00') 
            : Carbon::parse($startDate)->addMonth()->format('Y-m-d 18:00:00');

        $customerPic = !empty($validated['customer_pic']) ? trim($validated['customer_pic']) : null;
        $soNumber = !empty($validated['so_number']) ? trim($validated['so_number']) : null;

        // 4. Buat Proyek (Projek Aktif Bersih / Canvas Kosong)
        $handoverData = [
            'assigned_teams'    => $cleanTeams,
            'checklist'         => [],
            'so_number'         => $soNumber,
            'is_manual_pmo'     => true,
            'customer_contacts' => [
                'name' => $customerPic,
                'note' => $customerPic,
            ],
        ];

        $project = Project::create([
            'name'                        => $validated['name'],
            'client'                      => $validated['client'],
            'location'                    => !empty($validated['location']) ? trim($validated['location']) : null,
            'customer_pic_technical'      => $customerPic,
            'customer_pic_business'       => $customerPic,
            'division_id'                 => $divisionId,
            'pm_id'                       => $validated['pm_id'],
            'contract_value'              => $contractValue,
            'so_number'                   => $soNumber,
            'po_spk_number'               => $validated['po_spk_number'] ?? null,
            'project_type'                => $validated['project_type'] ?: 'One-Time Project',
            'start_date'                  => $startDate,
            'deadline'                    => $deadline,
            'description'                 => $validated['description'] ?? null,
            'stage'                       => 'Deliver',
            'status'                      => 'In Progress',
            'progress'                    => 0,
            'sales_name'                  => !empty($validated['sales_name']) ? trim($validated['sales_name']) : 'Direct PMO',
            'sales_stage'                 => 'Closed Won',
            'handover_target'             => 'pmo',
            'handover_status'             => 'Approved',
            'commercial_handover_status'  => 'Approved',
            'handover_data'               => $handoverData,
            'created_by'                  => auth()->id() ?: $validated['pm_id'],
        ]);

        try {
            \App\Models\Client::syncSingleProject($project);
        } catch (\Throwable $e) {}

        return redirect()->route('pmo.projects.show', $project->id)
            ->with('success', "Proyek '{$project->name}' berhasil dibuat! Canvas proyek siap diisi tugas WBS & jadwal kerja.");
    }

    /**
     * Hapus Proyek PMO secara aman beserta seluruh task WBS & data turunannya
     */
    public function destroyProject(Request $request, Project $project)
    {
        $user = auth()->user();
        if (!$user) {
            abort(401, 'Unauthenticated');
        }

        $canDelete = $user->hasAnyRole([
            'Super Admin', 'Admin', 'PMO', 'Project Manager',
            'Director', 'Direktur', 'HD / Direktur',
            'Division Head', 'Group Leader', 'Group Leader Delivery & Operation'
        ])
        || $project->created_by == $user->id
        || ($project->pm_id && $project->pm_id == $user->id)
        || ($project->sales_name && str_contains(strtolower($project->sales_name), strtolower($user->name)))
        || \App\Helpers\ScopeHelper::isExecutive($user);

        if (!$canDelete) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak akses untuk menghapus proyek ini.'
                ], 403);
            }
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menghapus proyek ini.');
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $projectName = $project->name;

            // Cascade delete child relations secara permanen agar tidak menyisakan ghost data
            $project->tasks()->forceDelete();
            $project->schedules()->forceDelete();

            if (\Illuminate\Support\Facades\Schema::hasTable('project_expenses')) {
                \Illuminate\Support\Facades\DB::table('project_expenses')->where('project_id', $project->id)->delete();
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_items')) {
                \Illuminate\Support\Facades\DB::table('project_boq_items')->where('project_id', $project->id)->delete();
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('project_boq_locations')) {
                \Illuminate\Support\Facades\DB::table('project_boq_locations')->where('project_id', $project->id)->delete();
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('project_documents')) {
                \App\Models\ProjectDocument::where('project_id', $project->id)->forceDelete();
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('project_milestones')) {
                \Illuminate\Support\Facades\DB::table('project_milestones')->where('project_id', $project->id)->delete();
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('project_team_members')) {
                \Illuminate\Support\Facades\DB::table('project_team_members')->where('project_id', $project->id)->delete();
            }

            $project->forceDelete();

            \Illuminate\Support\Facades\DB::commit();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Proyek '{$projectName}' berhasil dihapus!"
                ], 200);
            }

            return redirect()->route('pmo.implementations.index')
                ->with('success', "Proyek '{$projectName}' berhasil dihapus!");

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Illuminate\Support\Facades\Log::error('PMO Destroy Project Error: ' . $e->getMessage());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus proyek: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Gagal menghapus proyek: ' . $e->getMessage());
        }
    }

    /**
     * Update Data Proyek PMO
     */
    public function updateProject(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'client'         => 'required|string|max:255',
            'sales_name'     => 'nullable|string|max:255',
            'customer_pic'   => 'nullable|string|max:255',
            'location'       => 'nullable|string|max:255',
            'pm_id'          => 'nullable|exists:users,id',
            'so_number'      => 'nullable|string|max:100',
            'po_spk_number'  => 'nullable|string|max:100',
            'contract_value' => 'nullable',
            'project_type'   => 'nullable|string|max:100',
            'start_date'     => 'nullable|date',
            'deadline'       => 'nullable|date',
            'status'         => 'nullable|string|max:50',
            'description'    => 'nullable|string',
            'assigned_teams' => 'nullable|array',
        ]);

        // Format Nilai Kontrak
        $contractValue = $project->contract_value;
        if (isset($validated['contract_value'])) {
            $cleanVal = preg_replace('/[^\d]/', '', (string) $validated['contract_value']);
            $contractValue = is_numeric($cleanVal) ? (float) $cleanVal : null;
        }

        $customerPic = !empty($validated['customer_pic']) ? trim($validated['customer_pic']) : $project->customer_pic_technical;

        $project->name = $validated['name'];
        $project->client = $validated['client'];
        if (array_key_exists('location', $validated)) {
            $project->location = !empty($validated['location']) ? trim($validated['location']) : null;
        }
        $project->customer_pic_technical = $customerPic;
        $project->customer_pic_business = $customerPic;
        if (isset($validated['sales_name'])) {
            $project->sales_name = trim((string) $validated['sales_name']) ?: 'Direct PMO';
        }
        if (!empty($validated['pm_id'])) {
            $project->pm_id = $validated['pm_id'];
        }
        if (array_key_exists('so_number', $validated)) {
            $project->so_number = !empty($validated['so_number']) ? trim($validated['so_number']) : null;
        }
        if (isset($validated['po_spk_number'])) {
            $project->po_spk_number = $validated['po_spk_number'];
        }
        $project->contract_value = $contractValue;
        if (!empty($validated['project_type'])) {
            $project->project_type = $validated['project_type'];
        }
        if (!empty($validated['start_date'])) {
            $project->start_date = Carbon::parse($validated['start_date'])->toDateString();
        }
        if (!empty($validated['deadline'])) {
            $project->deadline = Carbon::parse($validated['deadline'])->format('Y-m-d 18:00:00');
        }
        if (!empty($validated['status'])) {
            $project->status = $validated['status'];
        }
        if (isset($validated['description'])) {
            $project->description = $validated['description'];
        }

        $hd = is_array($project->handover_data) ? $project->handover_data : [];
        if (array_key_exists('so_number', $validated)) {
            $hd['so_number'] = $project->so_number;
        }
        if (!empty($validated['assigned_teams'])) {
            $cleanTeams = array_values(array_filter($validated['assigned_teams']));
            $hd['assigned_teams'] = $cleanTeams;
        }
        $project->handover_data = $hd;

        $project->save();

        try {
            \App\Models\Client::syncSingleProject($project);
        } catch (\Throwable $e) {}

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Proyek '{$project->name}' berhasil diperbarui!"
            ]);
        }

        return redirect()->route('pmo.implementations.index')
            ->with('success', "Proyek '{$project->name}' berhasil diperbarui!");
    }

    /**
     * Susun data proyek khusus Implementasi PMO (TIDAK menarik proyek murni Managed Service)
     */
    public function getReportingRows(Request $request): array
    {
        return $this->buildPmoReportingRows($request);
    }

    /**
     * Helper internal penyusun data proyek Implementasi PMO
     */
    private function buildPmoReportingRows(Request $request): array
    {
        $query = Project::with([
            'pm:id,name,email',
            'division:id,name,code',
            'tasks:id,project_id,engineer_id,title,status,progress,deadline,start_date,description',
            'tasks.engineer:id,name',
            'creator:id,name',
        ])
        ->whereNotIn('name', [
            'DAY OFF', 'Day Off', 'Day Off / Cuti', 'CUTI', 'Cuti',
            'SLA aa', 'SLA a', 'Layanan SLA & Maintenance Support', 'Cisco Training', 'Internal / Umum'
        ])
        ->where('client', '!=', 'Internal / Umum')
        ->where('name', 'not like', '%SLA a%')
        ->where('name', 'not like', '%Training%')
        ->where('name', 'not like', '%Meeting%')
        ->where('name', 'not like', '%- On Going Project%')
        ->where('name', 'not like', '%- Closed Project%')
        // Pastikan HANYA proyek implementasi PMO — TIDAK menarik proyek murni Managed Service
        ->where('name', 'not like', 'Managed Service%')
        ->where(function($q) {
            $q->whereNull('handover_target')
              ->orWhere('handover_target', '!=', 'managed_service')
              ->orWhere('handover_target', 'both')
              ->orWhere('name', 'like', '%PPAT%')
              ->orWhere('client', 'like', '%PPAT%')
              ->orWhere('name', 'like', '%Peremajaan Router%');
        })
        ->where(function($q) {
            $q->whereNull('project_type')
              ->orWhere('project_type', 'not like', '%Managed Service%')
              ->orWhere('handover_target', 'both')
              ->orWhere('name', 'like', '%PPAT%')
              ->orWhere('client', 'like', '%PPAT%')
              ->orWhere('name', 'like', '%Peremajaan Router%');
        })
        ->where(function($q) {
            $q->where('sales_name', 'like', '%Nabylla%')
              ->orWhere('sales_name', 'like', '%Raiza%')
              ->orWhereNotNull('sales_name')
              ->orWhere('sales_stage', 'Closed Won')
              ->orWhere('status', 'In Progress')
              ->orWhereNotNull('ms_handover_status');
        })
        ->where(function($q) {
            $q->whereIn('stage', ['Deliver', 'Operate', 'Completed'])
              ->orWhereIn('handover_status', ['Submitted', 'Conditional', 'Approved'])
              ->orWhereNotNull('ms_handover_status')
              ->orWhere('sales_stage', 'Closed Won')
              ->orWhereIn('status', ['In Progress', 'On Progress', 'Active']);
        });

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('client', 'like', "%{$s}%")
                  ->orWhere('so_number', 'like', "%{$s}%")
                  ->orWhere('po_spk_number', 'like', "%{$s}%")
                  ->orWhere('sales_name', 'like', "%{$s}%")
                  ->orWhere('location', 'like', "%{$s}%")
                  ->orWhereHas('pm', fn($pmq) => $pmq->where('name', 'like', "%{$s}%"));
            });
        }

        $projects = $query->orderBy('created_at', 'desc')->get();

        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
        $year2 = now()->format('y');

        $rows = [];
        foreach ($projects as $p) {
            $hd = is_array($p->handover_data) ? $p->handover_data : [];
            $totalTasks = $p->tasks->count();
            $completedTasks = $p->tasks->whereIn('status', ['Completed', 'Done'])->count();

            // Progres Aktual Kurva S / WBS
            $actualProgress = null;
            if (!empty($hd['s_curve_weekly']) && is_array($hd['s_curve_weekly'])) {
                foreach ($hd['s_curve_weekly'] as $wNum => $wRec) {
                    if ((int) $wNum > 0 && isset($wRec['actual']) && $wRec['actual'] !== null && $wRec['actual'] !== '') {
                        $actualProgress = (float) $wRec['actual'];
                    }
                }
            }
            if ($actualProgress === null) {
                if ($p->progress !== null && (float) $p->progress > 0) {
                    $actualProgress = (float) $p->progress;
                } elseif ($totalTasks > 0) {
                    $actualProgress = round(($completedTasks / $totalTasks) * 100, 1);
                } else {
                    $actualProgress = 0.0;
                }
            }
            $actualProgress = min(100.0, max(0.0, round($actualProgress, 1)));

            // Status Kesehatan Jadwal
            $daysRemaining = $p->deadline ? (int) round(Carbon::now()->diffInDays(Carbon::parse($p->deadline), false)) : null;
            $stLower = strtolower((string) ($p->status ?? ''));
            if ($stLower === 'completed' || $actualProgress >= 100) {
                $healthStatus = 'Completed';
            } elseif ($p->deadline && Carbon::parse($p->deadline)->isPast() && $actualProgress < 100) {
                $healthStatus = 'Delayed';
            } elseif ($daysRemaining !== null && $daysRemaining <= 7 && $actualProgress < 70) {
                $healthStatus = 'At-Risk';
            } else {
                $healthStatus = 'On-Track';
            }

            // Anggaran & Realisasi Expenses
            $contractValue = (float) ($p->contract_value ?: ($p->quotation_amount ?: 0));
            $totalSpend = (float) ($p->expenses_list ? $p->expenses_list->sum('amount') : 0);
            $budgetPercent = $contractValue > 0 ? round(($totalSpend / $contractValue) * 100, 1) : 0.0;

            // Dokumen Serah Terima
            $checklist = isset($hd['checklist']) && is_array($hd['checklist']) ? $hd['checklist'] : (is_array($p->documents_checklist) ? $p->documents_checklist : []);
            $docsDone = 0;
            foreach ($checklist as $val) {
                if ($val === true) $docsDone++;
            }
            $docsTotal = 14;

            // Nomor Dokumen PDF Terakhir & Berikutnya
            $lastExportNo = (int) ($hd['pmo_export_counter'] ?? 0);
            $nextExportNo = $lastExportNo + 1;
            $lastDocNo = !empty($hd['last_pmo_doc_number'])
                ? $hd['last_pmo_doc_number']
                : ($lastExportNo > 0 ? "IPNET/PMO-RPT/{$lastExportNo}/{$romanMonth}/{$year2}" : null);
            $nextDocNo = "IPNET/PMO-RPT/{$nextExportNo}/{$romanMonth}/{$year2}";

            // Tim Teknis Pelaksana & SDM Terlibat
            $divisionName = 'Belum Didelegasikan';
            if (!empty($hd['assigned_teams']) && is_array($hd['assigned_teams'])) {
                $divisionName = implode(' & ', $hd['assigned_teams']);
            } elseif ($p->division && $p->division_id) {
                $divisionName = preg_replace('/^Divisi\s+/i', 'Tim ', $p->division->name);
            }

            $assignedEngineers = is_array($hd['assigned_engineers'] ?? null) ? $hd['assigned_engineers'] : [];
            $taskEngineers = $p->tasks->map(fn($t) => $t->engineer?->name)->filter()->unique()->values()->all();
            $sdmNames = collect([$p->pm?->name])
                ->concat(collect($assignedEngineers)->pluck('name'))
                ->concat($taskEngineers)
                ->map(fn($n) => trim((string) $n))
                ->filter()
                ->unique(fn($n) => strtolower($n))
                ->values()
                ->all();

            $startDateFormatted = $p->start_date ? Carbon::parse($p->start_date)->format('d M Y') : '-';
            $deadlineFormatted  = $p->deadline ? Carbon::parse($p->deadline)->format('d M Y') : '-';
            $totalDays = ($p->start_date && $p->deadline)
                ? max(1, (int) Carbon::parse($p->start_date)->diffInDays(Carbon::parse($p->deadline)))
                : null;

            $rows[] = [
                'project'              => $p,
                'actual_progress'      => $actualProgress,
                'total_tasks'          => $totalTasks,
                'completed_tasks'      => $completedTasks,
                'health_status'        => $healthStatus,
                'days_remaining'       => $daysRemaining,
                'start_date_formatted' => $startDateFormatted,
                'deadline_formatted'   => $deadlineFormatted,
                'total_days'           => $totalDays,
                'contract_value'       => $contractValue,
                'total_spend'          => $totalSpend,
                'budget_percent'       => $budgetPercent,
                'expenses_count'       => $p->expenses_list ? $p->expenses_list->count() : 0,
                'docs_completed_count' => $docsDone,
                'docs_total_count'     => $docsTotal,
                'last_doc_number'      => $lastDocNo,
                'next_doc_number'      => $nextDocNo,
                'division_name'        => $divisionName,
                'assigned_engineers'   => $assignedEngineers,
                'sdm_names'            => $sdmNames,
                'team_delegated_by_name' => $hd['team_delegated_by_name'] ?? null,
            ];
        }

        // Filter Kesehatan Jadwal jika dipilih
        $healthFilter = $request->input('health', 'all');
        if ($healthFilter && $healthFilter !== 'all') {
            $rows = array_values(array_filter($rows, fn($r) => $r['health_status'] === $healthFilter));
        }

        return $rows;
    }

    /**
     * Halaman Menu Reporting PMO (Khusus Proyek Implementasi PMO)
     */
    public function reporting(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50])) {
            $perPage = 10;
        }

        $allRows = collect($this->buildPmoReportingRows($request));
        $page = max(1, (int) $request->input('page', 1));
        $items = $allRows->slice(($page - 1) * $perPage, $perPage)->values();

        $projects = new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $allRows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('pmo.reporting', compact('projects', 'perPage'));
    }

    /**
     * Export PDF Rekapitulasi Portofolio Proyek Implementasi PMO
     */
    public function exportPortfolioPdf(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        try {
            $fontDir = storage_path('fonts');
            if (!file_exists($fontDir)) {
                @mkdir($fontDir, 0775, true);
            }

            $rows = $this->buildPmoReportingRows($request);
            $totalProjectsCount = count($rows);

            $sumProgress = 0.0;
            $totalBudget = 0.0;
            $totalSpend = 0.0;
            $onTrackCount = 0;
            $atRiskCount = 0;
            $delayedCount = 0;
            $completedCount = 0;

            foreach ($rows as $r) {
                $sumProgress += (float) $r['actual_progress'];
                $totalBudget += (float) $r['contract_value'];
                $totalSpend  += (float) $r['total_spend'];
                match ($r['health_status']) {
                    'Completed' => $completedCount++,
                    'Delayed'   => $delayedCount++,
                    'At-Risk'   => $atRiskCount++,
                    default     => $onTrackCount++,
                };
            }

            $avgProgress = $totalProjectsCount > 0 ? round($sumProgress / $totalProjectsCount, 1) : 0.0;
            $budgetPercent = $totalBudget > 0 ? round(($totalSpend / $totalBudget) * 100, 1) : 0.0;

            $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
            $romanMonth = $romans[(int) now()->format('n')] ?? 'XI';
            $docNumber = 'IPNET/PMO-PORT/' . now()->format('Y') . '/' . $romanMonth . '/' . now()->format('dHi');

            $logoPath = public_path('images/ipnet_small.png');
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet1.png');
            }
            if (!file_exists($logoPath)) {
                $logoPath = public_path('images/ipnet.png');
            }
            $logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pmo.exports.portfolio-pdf', [
                'rows'               => $rows,
                'totalProjectsCount' => $totalProjectsCount,
                'avgProgress'        => $avgProgress,
                'totalBudget'        => $totalBudget,
                'totalSpend'         => $totalSpend,
                'budgetPercent'      => $budgetPercent,
                'onTrackCount'       => $onTrackCount,
                'atRiskCount'        => $atRiskCount,
                'delayedCount'       => $delayedCount,
                'completedCount'     => $completedCount,
                'docNumber'          => $docNumber,
                'logoBase64'         => $logoBase64,
                'printedBy'          => auth()->user()->name ?? 'Project Manager (PMO)',
                'printedAt'          => now()->translatedFormat('d F Y H:i') . ' WIB',
            ])->setPaper('a4', 'landscape');

            return $pdf->stream('Laporan_Portofolio_PMO_' . now()->format('Ymd') . '.pdf');
        } catch (\Throwable $e) {
            return redirect()->route('pmo.reporting.index')->with('error', 'Gagal menghasilkan PDF Portofolio PMO: ' . $e->getMessage());
        }
    }
}
