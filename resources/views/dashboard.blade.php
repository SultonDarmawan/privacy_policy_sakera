<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Dashboard Kinerja & Operasional</h1>
            <p class="text-xs text-slate-500">Ringkasan target, progres pekerjaan, dan akurasi estimasi waktu</p>
        </div>
    </x-slot>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Target Aktif</p>
                <span class="p-2 rounded-lg bg-teal-50 text-teal-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $kpi['active_targets'] }}</p>
            <div class="mt-2 flex items-center gap-2">
                <div class="flex-1 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-teal-600 rounded-full" style="width: {{ min(100, $kpi['avg_target_achievement']) }}%"></div>
                </div>
                <span class="text-xs font-semibold text-teal-700">{{ $kpi['avg_target_achievement'] }}%</span>
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Rata-rata ketercapaian target</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Tugas Berjalan</p>
                <span class="p-2 rounded-lg bg-sky-50 text-sky-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                </span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $kpi['in_progress'] }}</p>
            <p class="text-xs text-sky-700 font-medium mt-2">
                {{ $kpi['pending_review'] }} tugas menunggu verifikasi
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Total realisasi: {{ number_format($kpi['total_actual_hours'], 1) }} jam</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Perhatian Tenggat</p>
                <span class="p-2 rounded-lg bg-rose-50 text-rose-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="flex items-baseline gap-3 mt-2">
                <p class="text-2xl font-bold text-rose-600">{{ $kpi['overdue'] }}</p>
                <span class="text-xs font-medium text-rose-600">Overdue</span>
            </div>
            <p class="text-xs text-amber-700 font-medium mt-2">
                {{ $kpi['due_soon'] }} tugas mendekati tenggat (H-2)
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Segera tindak lanjuti jadwal berisiko</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Akurasi Estimasi</p>
                <span class="p-2 rounded-lg bg-emerald-50 text-emerald-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $kpi['accuracy_index'] }}%</p>
            <p class="text-xs font-medium mt-2 {{ $kpi['accuracy_index'] >= 80 ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $kpi['accuracy_index'] >= 85 ? 'Sangat Akurat' : ($kpi['accuracy_index'] >= 70 ? 'Cukup Baik' : 'Perlu Kalibrasi') }}
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Indeks kesesuaian estimasi vs aktual</p>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Estimasi vs Realisasi Waktu per Kategori</h2>
                    <p class="text-xs text-slate-500">Perbandingan total jam estimasi dan jam aktual</p>
                </div>
                <a href="{{ route('variance.index') }}" class="text-xs font-medium text-teal-700 hover:underline">Detail Varians &rarr;</a>
            </div>
            <div class="h-64">
                <canvas id="categoryVarianceChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Tren Jam Kerja & Penyelesaian (30 Hari)</h2>
                    <p class="text-xs text-slate-500">Total jam tercatat per hari dan tugas selesai</p>
                </div>
                <a href="{{ route('work-logs.index') }}" class="text-xs font-medium text-teal-700 hover:underline">Lihat Log &rarr;</a>
            </div>
            <div class="h-64">
                <canvas id="trendWorkChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Priority Tasks & Recent Logs --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Tugas Prioritas & Tenggat Terdekat</h2>
                    <p class="text-xs text-slate-500">Daftar pekerjaan aktif yang perlu dipantau</p>
                </div>
                <a href="{{ route('tasks.index') }}" class="text-xs font-medium text-teal-700 hover:underline">Semua Tugas</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Tugas</th>
                            <th class="px-4 py-3 text-left font-semibold">Tenggat</th>
                            <th class="px-4 py-3 text-left font-semibold">Progres</th>
                            <th class="px-4 py-3 text-left font-semibold">Kesehatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($priorityTasks as $task)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3">
                                    <a href="{{ route('tasks.show', $task) }}" class="font-medium text-slate-900 hover:text-teal-700 block">{{ $task->title }}</a>
                                    <span class="text-xs text-slate-500">{{ $task->code }} &bull; {{ $task->assignee?->name }}</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ $task->due_date?->format('d M Y') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-16 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-teal-600 rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                                        </div>
                                        <span class="text-xs font-medium text-slate-700">{{ $task->progress_percent }}%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 text-xs font-medium rounded-full border {{ $task->schedule_health['color'] }}">
                                        {{ $task->schedule_health['label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-400">Tidak ada tugas aktif saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Aktivitas Log Terbaru</h2>
                <a href="{{ route('work-logs.create') }}" class="text-xs font-semibold text-teal-700 hover:underline">+ Catat</a>
            </div>
            <div class="divide-y divide-slate-100 flex-1">
                @forelse($recentLogs as $log)
                    <div class="px-5 py-3.5">
                        <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                            <span class="font-medium text-slate-700">{{ $log->user?->name }}</span>
                            <span>{{ $log->log_date?->format('d M') }} &bull; {{ $log->duration_hours }} jam</span>
                        </div>
                        <p class="text-xs font-semibold text-teal-700 truncate">{{ $log->task?->title }}</p>
                        <p class="text-xs text-slate-600 line-clamp-2 mt-0.5">{{ $log->activity_description }}</p>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-400">Belum ada catatan log kerja.</div>
                @endforelse
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const catData = @json($categoryChart);
            const trendData = @json($trendChart);

            const catCtx = document.getElementById('categoryVarianceChart');
            if (catCtx && window.Chart) {
                new window.Chart(catCtx, {
                    type: 'bar',
                    data: {
                        labels: catData.labels,
                        datasets: [
                            {
                                label: 'Estimasi (Jam)',
                                data: catData.estimated,
                                backgroundColor: 'rgba(2, 132, 199, 0.75)',
                                borderRadius: 6,
                            },
                            {
                                label: 'Realisasi (Jam)',
                                data: catData.actual,
                                backgroundColor: 'rgba(15, 118, 110, 0.85)',
                                borderRadius: 6,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } },
                        scales: { y: { beginAtZero: true } },
                    },
                });
            }

            const trendCtx = document.getElementById('trendWorkChart');
            if (trendCtx && window.Chart) {
                new window.Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: trendData.labels,
                        datasets: [
                            {
                                label: 'Jam Kerja Tercatat',
                                data: trendData.hours,
                                borderColor: '#0F766E',
                                backgroundColor: 'rgba(15, 118, 110, 0.12)',
                                fill: true,
                                tension: 0.35,
                            },
                            {
                                label: 'Tugas Selesai',
                                data: trendData.completed,
                                borderColor: '#0284C7',
                                backgroundColor: 'transparent',
                                borderDash: [4, 4],
                                tension: 0.35,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } },
                        scales: { y: { beginAtZero: true } },
                    },
                });
            }
        });
    </script>
    @endpush
</x-app-layout>
