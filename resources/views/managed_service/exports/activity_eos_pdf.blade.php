@php
    $identitas = $record['identitas'] ?? [];
    $rincian   = $record['rincian'] ?? [];
    $evidence  = $record['evidence_resolved'] ?? ($record['evidence'] ?? []);
    $ja        = $identitas['jenis_aktivitas'] ?? [];

    $jenisLabels = [];
    if (!empty($ja['monitoring'])) $jenisLabels[] = 'Monitoring';
    if (!empty($ja['pm']))         $jenisLabels[] = 'PM';
    if (!empty($ja['cm']))         $jenisLabels[] = 'CM';
    if (!empty($ja['incident']))   $jenisLabels[] = 'Incident';
    if (!empty($ja['request']))    $jenisLabels[] = 'Request';
    if (!empty($ja['visit']))      $jenisLabels[] = 'Visit';
    $jenisText = count($jenisLabels) > 0 ? implode(', ', $jenisLabels) : '-';

    $tanggalFormatted = '-';
    if (!empty($record['tanggal'])) {
        try {
            $tanggalFormatted = \Carbon\Carbon::parse($record['tanggal'])->format('d/m/Y');
        } catch (\Throwable $e) {
            $tanggalFormatted = $record['tanggal'];
        }
    }

    // Hitung lembur otomatis jika selesai > 17:30 WIB
    $overtimeInfo = ['has' => false, 'range' => '', 'duration' => ''];
    $parseMinutes = function ($t) {
        if (empty($t) || !str_contains((string) $t, ':')) return null;
        $p = explode(':', trim((string) $t));
        if (count($p) < 2) return null;
        return ((int) $p[0]) * 60 + ((int) $p[1]);
    };
    $sMin = $parseMinutes($record['start'] ?? null);
    $fMin = $parseMinutes($record['finish'] ?? null);
    if ($fMin !== null) {
        if ($sMin !== null && $fMin < $sMin) {
            $fMin += 1440;
        }
        $cutoff = 17 * 60 + 30;
        if ($fMin > $cutoff) {
            $otStart = ($sMin !== null && $sMin > $cutoff) ? $sMin : $cutoff;
            $otDiff = $fMin - $otStart;
            if ($otDiff > 0) {
                $fmtM = function ($tot) {
                    $n = (($tot % 1440) + 1440) % 1440;
                    return str_pad((string) floor($n / 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) ($n % 60), 2, '0', STR_PAD_LEFT);
                };
                $h = (int) floor($otDiff / 60);
                $m = $otDiff % 60;
                $parts = [];
                if ($h > 0) $parts[] = $h . ' Jam';
                if ($m > 0) $parts[] = $m . ' Menit';
                $overtimeInfo = [
                    'has'      => true,
                    'range'    => $fmtM($otStart) . ' - ' . $fmtM($fMin) . ' WIB',
                    'duration' => implode(' ', $parts),
                ];
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Activity EOS - {{ $record['activity'] ?? 'EOS' }} - PT IP Network Solusindo</title>
    <style>
        @page {
            margin-top: 25mm;
            margin-bottom: 16mm;
            margin-left: 12mm;
            margin-right: 12mm;
            size: a4 portrait;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 8.5pt;
            color: #0F172A;
            line-height: 1.38;
            margin: 0;
            padding: 0;
        }
        header.page-header {
            position: fixed;
            top: -20mm;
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
            border-top: 1px solid #CBD5E1;
            padding-top: 3px;
            font-size: 7pt;
            color: #64748B;
        }
        .doc-header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .doc-header-table td {
            padding: 0;
            vertical-align: middle;
        }
        .doc-logo {
            max-width: 90px;
            max-height: 36px;
        }
        .doc-title {
            font-size: 11pt;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
            text-align: center;
            letter-spacing: 0.3px;
        }
        .doc-sub-corp {
            font-size: 7pt;
            font-weight: bold;
            color: #8F0A0D;
            text-transform: uppercase;
            text-align: center;
            margin-top: 2px;
        }
        .section-title {
            font-size: 8pt;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            background-color: #F1F5F9;
            padding: 4px 8px;
            border-left: 3px solid #8F0A0D;
            margin: 18px 0 7px 0;
        }
        .section-title.first-section {
            margin-top: 4px;
        }
        table.info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.info-table td {
            border: 1px solid #CBD5E1;
            padding: 5px 8px;
            vertical-align: top;
            font-size: 8pt;
        }
        td.lbl {
            background-color: #F8FAFC;
            font-weight: bold;
            color: #334155;
            width: 18%;
        }
        td.val {
            color: #0F172A;
            width: 32%;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.data-table th {
            background-color: #1E293B;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 7.8pt;
            text-transform: uppercase;
            padding: 6px 8px;
            border: 1px solid #1E293B;
            text-align: left;
        }
        table.data-table td {
            border: 1px solid #CBD5E1;
            padding: 6px 8px;
            font-size: 8pt;
            vertical-align: top;
        }
        .notes-box {
            border: 1px solid #CBD5E1;
            border-left: 3px solid #8F0A0D;
            background: #F8FAFC;
            padding: 7px 10px;
            font-size: 8pt;
            margin-bottom: 10px;
        }
        .evidence-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .evidence-grid td {
            border: 1px solid #E2E8F0;
            padding: 6px;
            vertical-align: top;
            width: 50%;
            text-align: center;
            background: #FFFFFF;
        }
        .evidence-img {
            max-width: 100%;
            max-height: 170px;
            border: 1px solid #E2E8F0;
            margin-bottom: 4px;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            page-break-inside: avoid;
        }
        .sig-table td {
            border: 1px solid #CBD5E1;
            padding: 8px 12px;
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .sig-box {
            height: 68px;
            margin: 6px 0;
        }
        .sig-img {
            max-height: 64px;
            max-width: 180px;
        }
    </style>
</head>
<body>
    <header class="page-header">
        <table class="doc-header-table">
            <tr>
                <td style="width: 18%; text-align: left; vertical-align: middle;">
                    @if(!empty($logoBase64))
                        <img src="{{ $logoBase64 }}" alt="IPNET Logo" class="doc-logo">
                    @else
                        <strong style="font-size:12pt; color:#8F0A0D;">IPNET</strong>
                    @endif
                </td>
                <td style="width: 52%; text-align: center; vertical-align: middle;">
                    <div class="doc-title">Laporan Aktivitas Engineer On-Site (EOS)</div>
                    <div class="doc-sub-corp">PT IP Network Solusindo &bull; Managed Service Operations</div>
                </td>
                <td style="width: 30%; text-align: right; vertical-align: middle; font-size: 6.5pt; color: #334155; line-height: 1.3; word-wrap: break-word;">
                    <div><strong>Tanggal:</strong> {{ $tanggalFormatted }}</div>
                    <div><strong>Customer:</strong> {{ $identitas['customer'] ?? '-' }}</div>
                </td>
            </tr>
        </table>
    </header>

    <footer class="page-footer">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="text-align:left;">PT IP Network Solusindo &bull; Dokumen Resmi Activity EOS</td>
                <td style="text-align:right;">Dicetak pada {{ $printedAt }} oleh {{ $printedBy }}</td>
            </tr>
        </table>
    </footer>

    <div class="section-title first-section">01. Identitas Kegiatan</div>
    <table class="info-table">
        <tr>
            <td class="lbl">Tanggal</td>
            <td class="val">{{ $tanggalFormatted }}</td>
            <td class="lbl">Waktu</td>
            <td class="val">
                {{ ($record['start'] ?: '-') . ' - ' . ($record['finish'] ?: '-') }} WIB
                @if($overtimeInfo['has'])
                    <div style="margin-top:3px; color:#92400E; font-weight:bold; font-size:7.5pt;">
                        Lembur: {{ $overtimeInfo['range'] }} ({{ $overtimeInfo['duration'] }})
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td class="lbl">Engineer EOS</td>
            <td class="val"><strong>{{ $identitas['engineer_pic'] ?? '-' }}</strong></td>
            <td class="lbl">Customer / Klien</td>
            <td class="val">{{ $identitas['customer'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Nama Project</td>
            <td class="val">{{ $identitas['nama_project'] ?? '-' }}</td>
            <td class="lbl">PIC Customer</td>
            <td class="val">{{ $identitas['pic_customer'] ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Site / Lokasi</td>
            <td class="val">{{ $identitas['site_lokasi'] ?? '-' }}</td>
            <td class="lbl">Jenis Aktivitas</td>
            <td class="val"><strong>{{ $jenisText }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">Aktivitas Utama</td>
            <td class="val" colspan="3"><strong>{{ $record['activity'] ?? '-' }}</strong></td>
        </tr>
    </table>

    <div class="section-title">02. Rincian Aktivitas</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 7%; text-align:center;">No</th>
                <th style="width: 53%;">Uraian Aktivitas</th>
                <th style="width: 24%;">Perangkat / Area</th>
                <th style="width: 16%; text-align:center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rincian as $idx => $it)
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td>{!! nl2br(e(!empty($it['aktivitas']) ? $it['aktivitas'] : ($record['activity'] ?? '-'))) !!}</td>
                    <td>{{ !empty($it['perangkat']) ? $it['perangkat'] : '-' }}</td>
                    <td style="text-align:center;"><strong>{{ $it['status'] ?? 'Selesai' }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td style="text-align:center;">1</td>
                    <td>{{ $record['activity'] ?? '-' }}</td>
                    <td>-</td>
                    <td style="text-align:center;"><strong>Selesai</strong></td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($record['notes']))
        <div class="section-title">03. Catatan Tambahan / Hasil Akhir</div>
        <div class="notes-box">{!! nl2br(e($record['notes'])) !!}</div>
    @endif

    <div class="section-title">{{ !empty($record['notes']) ? '04' : '03' }}. Dokumentasi &amp; Evidence</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 6%; text-align:center; background-color:#EBF3FB; color:#0F172A; border-color:#CBD5E1;">No.</th>
                <th style="width: 28%; background-color:#EBF3FB; color:#0F172A; border-color:#CBD5E1;">Evidence</th>
                <th style="width: 38%; text-align:center; background-color:#EBF3FB; color:#0F172A; border-color:#CBD5E1;">Foto / Screenshot / Log</th>
                <th style="width: 28%; background-color:#EBF3FB; color:#0F172A; border-color:#CBD5E1;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($evidence as $eIdx => $ev)
                <tr>
                    <td style="text-align:center; font-weight:bold;">{{ $eIdx + 1 }}</td>
                    <td style="font-weight:bold; word-break:break-word;">{{ $ev['name'] ?? 'Lampiran ' . ($eIdx + 1) }}</td>
                    <td style="text-align:center; padding:8px;">
                        @if(!empty($ev['isImage']) && (!empty($ev['data_uri']) || !empty($ev['local_path'])))
                            <img src="{{ $ev['data_uri'] ?? $ev['local_path'] }}" alt="{{ $ev['name'] ?? 'Evidence' }}" class="evidence-img" style="max-height:140px; margin-bottom:0;">
                        @else
                            <span style="color:#64748B; font-style:italic;">Dokumen Terlampir</span>
                        @endif
                    </td>
                    <td style="word-break:break-word;">{{ !empty($ev['keterangan']) ? $ev['keterangan'] : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align:center; color:#64748B; padding:12px;">Tidak ada file evidence terlampir.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sig-table">
        <tr>
            <td>
                <div style="font-size:7.5pt; font-weight:bold; color:#334155; text-transform:uppercase;">Dibuat Oleh (Engineer On-Site)</div>
                <div class="sig-box">
                    @if(!empty($record['signature']))
                        <img src="{{ $record['signature'] }}" alt="Tanda Tangan EOS" class="sig-img">
                    @endif
                </div>
                <div style="font-weight:bold; font-size:8pt; border-top:1px solid #CBD5E1; padding-top:4px;">
                    {{ $identitas['engineer_pic'] ?? 'Engineer On-Site' }}
                </div>
            </td>
            <td>
                <div style="font-size:7.5pt; font-weight:bold; color:#334155; text-transform:uppercase;">Mengetahui (PIC Customer)</div>
                <div class="sig-box"></div>
                <div style="font-weight:bold; font-size:8pt; border-top:1px solid #CBD5E1; padding-top:4px;">
                    {{ !empty($identitas['pic_customer']) ? $identitas['pic_customer'] : 'Customer Representative' }}
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
