<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportService
{
    /**
     * @param  Collection<int, Task>  $tasks
     * @param  array<string, mixed>  $meta
     */
    public function exportPdf(Collection $tasks, array $meta, User $printedBy): Response
    {
        $totalEstHours = round((float) $tasks->sum('estimated_hours'), 2);
        $totalActHours = round((float) $tasks->sum('actual_hours'), 2);
        $avgProgress = $tasks->isNotEmpty() ? round((float) $tasks->avg('progress_percent'), 1) : 0.0;
        $completedCount = $tasks->filter(fn (Task $t) => $t->status->value === 'completed')->count();

        $pdf = Pdf::loadView('reports.pdf', [
            'tasks' => $tasks,
            'meta' => $meta,
            'printedBy' => $printedBy,
            'summary' => [
                'total_tasks' => $tasks->count(),
                'completed_tasks' => $completedCount,
                'total_estimated_hours' => $totalEstHours,
                'total_actual_hours' => $totalActHours,
                'variance_hours' => round($totalActHours - $totalEstHours, 2),
                'avg_progress' => $avgProgress,
            ],
        ])->setPaper('a4', 'landscape');

        $filename = 'Laporan-Kinerja-MedTechLog-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @param  array<string, mixed>  $meta
     */
    public function exportExcel(Collection $tasks, array $meta): BinaryFileResponse
    {
        $tempPath = storage_path('app/temp_report_' . uniqid() . '.xlsx');
        $writer = new Writer();
        $writer->openToFile($tempPath);

        $titleStyle = new Style(fontBold: true, fontSize: 13, fontColor: '0F766E');
        $headerStyle = new Style(fontBold: true, fontSize: 10, fontColor: 'FFFFFF', backgroundColor: '0F766E');
        $totalStyle = new Style(fontBold: true, fontSize: 10, backgroundColor: 'E2E8F0');
        $bodyStyle = new Style(fontSize: 10);

        $writer->addRow(Row::fromValuesWithStyle(['LAPORAN KINERJA & LOG PEKERJAAN — MEDTECHLOG'], $titleStyle));
        $writer->addRow(Row::fromValuesWithStyle([
            'Dicetak pada: ' . now()->format('d/m/Y H:i') . ' WIB',
            'Filter: ' . ($meta['filter_summary'] ?? 'Semua Data'),
        ], $bodyStyle));
        $writer->addRow(Row::fromValues([]));

        $headers = [
            'Kode Tugas',
            'Judul Pekerjaan',
            'Target Terkait',
            'Unit / Divisi',
            'Kategori',
            'Pelaksana',
            'Jenis',
            'Prioritas',
            'Status',
            'Kesehatan Jadwal',
            'Tgl Mulai',
            'Tenggat',
            'Estimasi (Jam)',
            'Aktual (Jam)',
            'Varians (Jam)',
            'Target Output',
            'Aktual Output',
            'Satuan',
            'Progres (%)',
        ];

        $writer->addRow(Row::fromValuesWithStyle($headers, $headerStyle));

        foreach ($tasks as $task) {
            $estHours = (float) $task->estimated_hours;
            $actHours = (float) $task->actual_hours;

            $writer->addRow(Row::fromValuesWithStyle([
                $task->code,
                $task->title,
                $task->target?->title ?? 'Tugas Insidental',
                $task->assignee?->unit?->name ?? '-',
                $task->category?->name ?? '-',
                $task->assignee?->name ?? '-',
                $task->is_incidental ? 'Insidental' : 'Terencana',
                $task->priority->label(),
                $task->status->label(),
                $task->schedule_health['label'],
                $task->estimated_start_date?->format('Y-m-d') ?? '-',
                $task->due_date?->format('Y-m-d') ?? '-',
                $estHours,
                $actHours,
                round($actHours - $estHours, 2),
                (float) $task->estimated_output,
                (float) $task->actual_output,
                $task->output_unit ?? '-',
                $task->progress_percent,
            ], $bodyStyle));
        }

        $totalEst = round((float) $tasks->sum('estimated_hours'), 2);
        $totalAct = round((float) $tasks->sum('actual_hours'), 2);
        $avgProg = $tasks->isNotEmpty() ? round((float) $tasks->avg('progress_percent'), 1) : 0.0;

        $writer->addRow(Row::fromValuesWithStyle([
            'TOTAL',
            $tasks->count() . ' Tugas',
            '', '', '', '', '', '', '', '', '', '',
            $totalEst,
            $totalAct,
            round($totalAct - $totalEst, 2),
            '', '', '',
            $avgProg,
        ], $totalStyle));

        $writer->close();

        $filename = 'Laporan-Kinerja-MedTechLog-' . now()->format('Ymd-His') . '.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
