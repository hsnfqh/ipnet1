@php
    $totalProjectsCount = (int) ($totalProjectsCount ?? 0);
    $avgProgress = (float) ($avgProgress ?? 0);
    $totalBudget = (float) ($totalBudget ?? 0);
    $totalSpend = (float) ($totalSpend ?? 0);
    $budgetPercent = (float) ($budgetPercent ?? 0);
    $onTrackCount = (int) ($onTrackCount ?? 0);
    $atRiskCount = (int) ($atRiskCount ?? 0);
    $delayedCount = (int) ($delayedCount ?? 0);
    $completedCount = (int) ($completedCount ?? 0);
    $docNumber = $docNumber ?? ('IPNET/PMO-PORT/' . date('Y/m/dHi'));
    $printedAt = $printedAt ?? (date('d F Y H:i') . ' WIB');
    $printedBy = $printedBy ?? (auth()->user()->name ?? 'Project Manager (PMO)');
    $portfolioItems = $rows ?? [];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Portofolio Proyek Implementasi PMO - PT IP Network Solusindo</title>
    <style>
        @page {
            margin-top: 24mm;
            margin-bottom: 16mm;
            margin-left: 10mm;
            margin-right: 10mm;
            size: a4 landscape;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 7.2pt;
            color: #000000;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }
        header.page-header {
            position: fixed;
            top: -19mm;
            left: 0;
            right: 0;
            height: 15mm;
            border-bottom: 1.5px solid #000000;
            padding-bottom: 3px;
        }
        footer.page-footer {
            position: fixed;
            bottom: -11mm;
            left: 0;
            right: 0;
            height: 8mm;
            border-top: 1px solid #000000;
            padding-top: 2px;
        }
        .doc-header-table { width: 100%; border-collapse: collapse; border: none; margin: 0; }
        .doc-header-table td { border: none; padding: 0; vertical-align: middle; }
        .doc-logo { max-width: 100px; max-height: 38px; display: block; }
        .doc-title { font-size: 12pt; font-weight: bold; color: #000000; text-transform: uppercase; letter-spacing: 0.3px; text-align: center; line-height: 1.2; }
        .doc-sub-corp { font-size: 7pt; font-weight: bold; color: #8F0A0D; text-transform: uppercase; letter-spacing: 0.3px; text-align: center; margin-top: 1px; }
        .doc-intro { font-size: 6.7pt; color: #1E293B; margin-top: 2px; margin-bottom: 5px; line-height: 1.25; }
        .section-title { font-size: 7.6pt; font-weight: bold; color: #000000; text-transform: uppercase; margin-top: 5px; margin-bottom: 2px; letter-spacing: 0.2px; }
        .report-table { width: 100%; border-collapse: collapse; margin-bottom: 4px; table-layout: fixed; page-break-inside: auto; }
        .report-table th { background-color: #EBF3FB; color: #000000; font-weight: bold; font-size: 6.7pt; padding: 2.5px 3px; border: 1px solid #000000; text-align: center; vertical-align: middle; }
        .report-table td { font-size: 6.7pt; padding: 2.2px 3.5px; border: 1px solid #000000; vertical-align: middle; color: #000000; word-wrap: break-word; overflow-wrap: break-word; line-height: 1.2; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .badge-box { display: inline-block; font-size: 6pt; font-weight: bold; padding: 1px 4px; border: 1px solid #000000; background-color: #FFFFFF; color: #000000; text-align: center; }
        .badge-box-success { background-color: #E6F4EA; border: 1px solid #137333; color: #137333; }
        .badge-box-warning { background-color: #FEF7E0; border: 1px solid #B06000; color: #B06000; }
        .badge-box-danger  { background-color: #FCE8E6; border: 1px solid #C5221F; color: #C5221F; }
        .badge-box-info    { background-color: #E8F0FE; border: 1px solid #1967D2; color: #1967D2; }
        .sig-table { width: 100%; border-collapse: collapse; border: 1px solid #000000; margin-top: 6px; page-break-inside: avoid; }
        .sig-table th { background-color: #EBF3FB; font-size: 6.7pt; font-weight: bold; color: #000000; text-transform: uppercase; padding: 2.5px 3px; border: 1px solid #000000; text-align: center; width: 33.33%; }
        .sig-table td { border: 1px solid #000000; padding: 3px; text-align: center; vertical-align: top; width: 33.33%; }
        .sig-space { height: 42px; }
        .sig-name { font-weight: bold; text-decoration: underline; font-size: 7.2pt; color: #000000; }
        .sig-role { font-size: 6.1pt; color: #334155; margin-top: 1px; line-height: 1.2; }
        .doc-footer-table { width: 100%; border-collapse: collapse; border: none; }
        .doc-footer-table td { border: none; padding: 0; vertical-align: middle; font-size: 5.8pt; color: #000000; line-height: 1.2; }
        .page-number:before { content: counter(page); }
    </style>
</head>
<body>

    <header class="page-header">
        <table class="doc-header-table">
            <tr>
                <td style="width: 16%; text-align: left; vertical-align: middle;">
                    @if(!empty($logoBase64))
                        <img src="{{ $logoBase64 }}" class="doc-logo" alt="IPNET Logo">
                    @else
                        <div style="font-size: 13pt; font-weight: bold; color: #8F0A0D;">IPNET</div>
                    @endif
                </td>
                <td style="width: 58%; text-align: center; vertical-align: middle;">
                    <div class="doc-title">REKAPITULASI PORTOFOLIO PROYEK IMPLEMENTASI PMO</div>
                    <div class="doc-sub-corp">PT IP NETWORK SOLUSINDO &bull; PROJECT MANAGEMENT OFFICE (PMO) DIVISION</div>
                </td>
                <td style="width: 26%; text-align: right; vertical-align: middle; font-size: 6.1pt; line-height: 1.25;">
                    <div><strong>No. Laporan:</strong> {{ $docNumber }}</div>
                    <div><strong>Tanggal:</strong> {{ $printedAt }}</div>
                    <div><strong>Penyusun:</strong> {{ $printedBy }}</div>
                </td>
            </tr>
        </table>
    </header>

    <footer class="page-footer">
        <table class="doc-footer-table">
            <tr>
                <td style="width: 70%;">
                    PT IP Network Solusindo &bull; Dokumen Resmi Hasil Cetak Sistem FSM IPNET &bull; Rahasia &amp; Terbatas (Confidential)
                </td>
                <td style="width: 30%; text-align: right;">
                    Hal. <span class="page-number"></span> &bull; Dicetak: {{ $printedAt }}
                </td>
            </tr>
        </table>
    </footer>

    <div class="doc-intro">
        Dokumen resmi rekapitulasi portofolio proyek implementasi di bawah pengendalian Project Management Office (PMO) PT IP Network Solusindo. Mencakup progres fisik WBS &amp; Kurva S, status kesehatan jadwal, realisasi biaya pengeluaran (expenses), serta kelengkapan dokumen serah terima.
    </div>

    {{-- A. RINGKASAN EKSEKUTIF PORTOFOLIO PMO --}}
    <div class="section-title">A. RINGKASAN EKSEKUTIF PORTOFOLIO IMPLEMENTASI PMO</div>
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 25%;">Total Proyek Implementasi</th>
                <th style="width: 25%;">Rata-rata Progres Portofolio</th>
                <th style="width: 25%;">Realisasi Biaya / Anggaran</th>
                <th style="width: 25%;">Kesehatan Jadwal Proyek</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center" style="padding: 4px;">
                    <div style="font-size: 13pt; font-weight: bold; color: #000000;">{{ $totalProjectsCount }}</div>
                    <div style="font-size: 6.2pt; color: #334155; margin-top: 1px;">Proyek Implementasi PMO</div>
                </td>
                <td class="text-center" style="padding: 4px;">
                    <div style="font-size: 13pt; font-weight: bold; color: #137333;">{{ number_format($avgProgress, 1) }}%</div>
                    <div style="font-size: 6.2pt; color: #334155; margin-top: 1px;">Rata-rata Capaian Aktual Kurva S</div>
                </td>
                <td class="text-center" style="padding: 4px;">
                    <div style="font-size: 10pt; font-weight: bold; color: #000000;">Rp {{ number_format($totalSpend, 0, ',', '.') }}</div>
                    <div style="font-size: 6.2pt; color: #334155; margin-top: 1px;">
                        dari Rp {{ number_format($totalBudget, 0, ',', '.') }} (<strong>{{ number_format($budgetPercent, 1) }}%</strong>)
                    </div>
                </td>
                <td class="text-center" style="padding: 4px;">
                    <div style="font-size: 7.2pt; font-weight: bold;">
                        <span style="color: #137333;">{{ $onTrackCount }} On-Track</span> &bull;
                        <span style="color: #B06000;">{{ $atRiskCount }} At-Risk</span> &bull;
                        <span style="color: #C5221F;">{{ $delayedCount }} Delayed</span>
                    </div>
                    <div style="font-size: 6.2pt; color: #1967D2; margin-top: 1px; font-weight: bold;">{{ $completedCount }} Completed</div>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- B. DAFTAR RINCIAN KINERJA TIAP PROYEK IMPLEMENTASI --}}
    <div class="section-title">B. RINCIAN KINERJA &amp; ANGGARAN TIAP PROYEK IMPLEMENTASI</div>
    <table class="report-table">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 130px;">Customer / Klien</th>
                <th>Nama Proyek Implementasi &amp; Lokasi</th>
                <th style="width: 85px;">PM &amp; Tim Teknis</th>
                <th style="width: 65px;">Deadline</th>
                <th style="width: 62px;">Progres WBS</th>
                <th style="width: 85px;">Realisasi Biaya</th>
                <th style="width: 58px;">Dokumen</th>
                <th style="width: 66px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($portfolioItems as $idx => $item)
                @php
                    $p = $item['project'];
                    $health = $item['health_status'];
                    $badgeCls = match($health) {
                        'Completed' => 'badge-box-info',
                        'Delayed'   => 'badge-box-danger',
                        'At-Risk'   => 'badge-box-warning',
                        default     => 'badge-box-success',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $p->client ?: '-' }}</strong></td>
                    <td>
                        <strong>{{ $p->name }}</strong>
                        <div style="font-size: 5.9pt; color: #475569;">
                            @if($p->so_number || $p->po_spk_number)
                                {{ $p->so_number ?: $p->po_spk_number }} &bull;
                            @endif
                            {{ $p->location ?: 'Lokasi Site Klien' }}
                        </div>
                    </td>
                    <td>
                        <strong>{{ $p->pm ? $p->pm->name : '-' }}</strong>
                        <div style="font-size: 5.9pt; color: #475569;">{{ $item['division_name'] }}</div>
                        @if(!empty($item['assigned_engineers']) && count($item['assigned_engineers']) > 0)
                            <div style="font-size: 5.7pt; color: #137333; margin-top: 1px;">
                                Eng: {{ collect($item['assigned_engineers'])->pluck('name')->implode(', ') }}
                            </div>
                        @endif
                    </td>
                    <td class="text-center">
                        {{ $p->deadline ? \Carbon\Carbon::parse($p->deadline)->format('d M Y') : '-' }}
                    </td>
                    <td class="text-center">
                        <strong>{{ number_format($item['actual_progress'], 1) }}%</strong>
                        <div style="font-size: 5.8pt; color: #475569;">{{ $item['completed_tasks'] }}/{{ $item['total_tasks'] }} Tasks</div>
                    </td>
                    <td class="text-right">
                        <strong>Rp {{ number_format($item['total_spend'], 0, ',', '.') }}</strong>
                        <div style="font-size: 5.8pt; color: #475569;">{{ $item['budget_percent'] }}% serapan</div>
                    </td>
                    <td class="text-center">
                        <strong>{{ $item['docs_completed_count'] }}/{{ $item['docs_total_count'] }}</strong>
                    </td>
                    <td class="text-center">
                        <span class="badge-box {{ $badgeCls }}">{{ strtoupper($health) }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 10px; color: #64748B;">
                        Tidak ada data proyek implementasi PMO yang ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- C. LEMBAR PENGESAHAN DOKUMEN --}}
    <div class="section-title">C. LEMBAR PENGESAHAN PORTOFOLIO PMO</div>
    <table class="sig-table">
        <thead>
            <tr>
                <th>Disiapkan &amp; Dilaporkan Oleh:</th>
                <th>Diperiksa &amp; Diverifikasi:</th>
                <th>Disetujui &amp; Disahkan:</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="sig-space"></div>
                    <div class="sig-name">{{ $printedBy }}</div>
                    <div class="sig-role">Project Manager (PMO)<br>PT IP Network Solusindo</div>
                </td>
                <td>
                    <div class="sig-space"></div>
                    <div class="sig-name">Susanto Djaya</div>
                    <div class="sig-role">Group Leader Delivery &amp; Operation<br>PT IP Network Solusindo</div>
                </td>
                <td>
                    <div class="sig-space"></div>
                    <div class="sig-name">Direktur Operasional / Manajemen</div>
                    <div class="sig-role">PT IP Network Solusindo</div>
                </td>
            </tr>
        </tbody>
    </table>

</body>
</html>
