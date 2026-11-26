<x-app-layout>
    <x-slot name="title">Laporan & Ekspor</x-slot>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Pelaporan Kinerja & Ekspor Dokumen</h1>
            <p class="text-xs text-slate-500">Saring data kinerja lalu ekspor ke format PDF formal siap cetak atau Excel (.xlsx)</p>
        </div>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200/80 p-5 mb-5 shadow-sm">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tenggat</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tenggat</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Periode</label>
                <select name="work_period_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Periode</option>
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" @selected(request('work_period_id') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Unit</label>
                <select name="unit_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Unit</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Pelaksana</label>
                <select name="user_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Pelaksana</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
                <select name="work_category_id" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('work_category_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $val => $label)
                        <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">Terapkan</button>
                <a href="{{ route('reports.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 text-sm">Reset</a>
            </div>
        </form>
    </div>

    {{-- Summary + Export Buttons --}}
    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
        <div class="flex flex-wrap gap-4 text-xs">
            <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200">Total Tugas: <strong>{{ $summary['total_tasks'] }}</strong></span>
            <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200">Selesai: <strong class="text-emerald-700">{{ $summary['completed_tasks'] }}</strong></span>
            <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200">Total Jam Aktual: <strong class="text-teal-700">{{ $summary['total_actual_hours'] }} jam</strong></span>
            <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200">Rata-rata Progres: <strong>{{ $summary['avg_progress'] }}%</strong></span>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('reports.export-pdf', request()->query()) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm">
                Ekspor PDF (A4 Landscape)
            </a>
            <a href="{{ route('reports.export-excel', request()->query()) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm">
                Ekspor Excel (.xlsx)
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode & Judul</th>
                        <th class="px-3 py-3 text-left">Unit / Pelaksana</th>
                        <th class="px-3 py-3 text-left">Kategori</th>
                        <th class="px-3 py-3 text-left">Tenggat</th>
                        <th class="px-3 py-3 text-right">Est (Jam)</th>
                        <th class="px-3 py-3 text-right">Akt (Jam)</th>
                        <th class="px-3 py-3 text-right">Progres</th>
                        <th class="px-4 py-3 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $task)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <span class="font-mono text-slate-400">{{ $task->code }}</span>
                                <p class="font-semibold text-slate-900">{{ $task->title }}</p>
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-medium text-slate-800">{{ $task->assignee?->name }}</p>
                                <p class="text-slate-400">{{ $task->assignee?->unit?->name }}</p>
                            </td>
                            <td class="px-3 py-3">{{ $task->category?->name }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">{{ $task->due_date?->format('d M Y') }}</td>
                            <td class="px-3 py-3 text-right">{{ (float) $task->estimated_hours }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ (float) $task->actual_hours }}</td>
                            <td class="px-3 py-3 text-right font-semibold">{{ $task->progress_percent }}%</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full border {{ $task->status->color() }}">{{ $task->status->label() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-slate-400">Tidak ada data laporan sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
