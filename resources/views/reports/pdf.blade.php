<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kinerja MedTechLog</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 14px; }
        .header { border-bottom: 2px solid #0F766E; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 18px; font-weight: bold; color: #0F766E; margin: 0; }
        .subtitle { font-size: 11px; color: #475569; margin: 2px 0 0 0; }
        .meta { margin-bottom: 12px; font-size: 9.5px; color: #334155; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary-table td { border: 1px solid #cbd5e1; padding: 6px 10px; background: #f8fafc; }
        .summary-label { font-size: 8.5px; color: #64748b; text-transform: uppercase; display: block; }
        .summary-val { font-size: 13px; font-weight: bold; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; font-size: 9px; }
        table.data th { background: #0F766E; color: #ffffff; padding: 6px; text-align: left; border: 1px solid #0F766E; }
        table.data td { padding: 5px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
        table.data tr:nth-child(even) { background: #f8fafc; }
        .right { text-align: right; }
        .center { text-align: center; }
        .signatures { width: 100%; margin-top: 28px; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; vertical-align: top; padding: 8px 24px; }
        .sig-space { height: 55px; }
        .sig-line { border-top: 1px solid #334155; width: 200px; margin: 0 auto 4px auto; }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">MedTechLog — Laporan Kinerja & Realisasi Pekerjaan</p>
        <p class="subtitle">Sistem Pencatatan Pekerjaan, Manajemen Target, dan Analisis Varians Tim Internal</p>
    </div>

    <div class="meta">
        <strong>Filter Laporan:</strong> {{ $meta['filter_summary'] ?? 'Semua Data' }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Tanggal Cetak:</strong> {{ $meta['printed_at'] ?? now()->format('d/m/Y H:i') }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Dicetak Oleh:</strong> {{ $printedBy->name }} ({{ $printedBy->role->label() }})
    </div>

    <table class="summary-table">
        <tr>
            <td><span class="summary-label">Total Tugas</span><span class="summary-val">{{ $summary['total_tasks'] }}</span></td>
            <td><span class="summary-label">Tugas Selesai</span><span class="summary-val">{{ $summary['completed_tasks'] }}</span></td>
            <td><span class="summary-label">Total Estimasi</span><span class="summary-val">{{ number_format($summary['total_estimated_hours'], 2) }} Jam</span></td>
            <td><span class="summary-label">Total Realisasi</span><span class="summary-val">{{ number_format($summary['total_actual_hours'], 2) }} Jam</span></td>
            <td><span class="summary-label">Varians Waktu</span><span class="summary-val">{{ $summary['variance_hours'] > 0 ? '+' : '' }}{{ number_format($summary['variance_hours'], 2) }} Jam</span></td>
            <td><span class="summary-label">Rata-rata Progres</span><span class="summary-val">{{ $summary['avg_progress'] }}%</span></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 8%;">Kode</th>
                <th style="width: 24%;">Judul Pekerjaan</th>
                <th style="width: 14%;">Pelaksana / Unit</th>
                <th style="width: 12%;">Kategori</th>
                <th style="width: 9%;">Tenggat</th>
                <th class="right" style="width: 7%;">Est (j)</th>
                <th class="right" style="width: 7%;">Akt (j)</th>
                <th class="right" style="width: 7%;">Progres</th>
                <th style="width: 12%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tasks as $task)
                <tr>
                    <td>{{ $task->code }}</td>
                    <td>
                        <strong>{{ $task->title }}</strong>
                        @if($task->is_incidental) <em>(Insidental)</em> @endif
                    </td>
                    <td>{{ $task->assignee?->name }}<br><span style="color:#64748b;">{{ $task->assignee?->unit?->name }}</span></td>
                    <td>{{ $task->category?->name }}</td>
                    <td>{{ $task->due_date?->format('d/m/Y') }}</td>
                    <td class="right">{{ number_format((float) $task->estimated_hours, 2) }}</td>
                    <td class="right">{{ number_format((float) $task->actual_hours, 2) }}</td>
                    <td class="right">{{ $task->progress_percent }}%</td>
                    <td>{{ $task->status->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center">Tidak ada data pekerjaan pada periode/filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <p>Dibuat Oleh,</p>
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <strong>{{ $printedBy->name }}</strong><br>
                <span>{{ $printedBy->position ?? $printedBy->role->label() }}</span>
            </td>
            <td>
                <p>Diketahui / Disetujui Oleh,</p>
                <div class="sig-space"></div>
                <div class="sig-line"></div>
                <strong>{{ $printedBy->supervisor?->name ?? 'Pimpinan Unit / Manajemen' }}</strong><br>
                <span>{{ $printedBy->supervisor?->position ?? 'Atasan Langsung' }}</span>
            </td>
        </tr>
    </table>
</body>
</html>
