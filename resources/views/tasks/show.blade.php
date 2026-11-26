<x-app-layout>
    <x-slot name="title">Detail Tugas {{ $task->code }}</x-slot>
    <x-slot name="header">
        <div class="flex items-center gap-2">
            <a href="{{ route('tasks.index') }}" class="text-slate-400 hover:text-slate-600">&larr;</a>
            <h1 class="text-lg font-bold text-slate-900">{{ $task->code }} — {{ $task->title }}</h1>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Details, Logs, Reviews --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl border border-slate-200/80 p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 text-xs font-medium rounded-full border {{ $task->status->color() }}">{{ $task->status->label() }}</span>
                            <span class="px-2.5 py-0.5 text-xs font-medium rounded-full border {{ $task->schedule_health['color'] }}">{{ $task->schedule_health['label'] }}</span>
                            <span class="px-2.5 py-0.5 text-xs font-medium rounded-full border {{ $task->priority->color() }}">{{ $task->priority->label() }}</span>
                            @if($task->is_incidental)
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">Tugas Insidental</span>
                            @endif
                        </div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $task->title }}</h2>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if(!in_array($task->status->value, ['completed', 'pending_review']))
                            <a href="{{ route('work-logs.create', ['task_id' => $task->id]) }}" class="px-3 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-semibold">+ Catat Log Kerja</a>
                        @endif
                        @can('submitReview', $task)
                            @if(!in_array($task->status->value, ['completed', 'pending_review']))
                                <form method="POST" action="{{ route('tasks.submit-review', $task) }}" onsubmit="return confirm('Ajukan tugas ini untuk verifikasi atasan?')">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">Ajukan Verifikasi</button>
                                </form>
                            @endif
                        @endcan
                        @can('review', $task)
                            @if($task->status->value === 'pending_review')
                                <a href="{{ route('reviews.show', $task) }}" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Verifikasi Sekarang</a>
                            @endif
                        @endcan
                        @can('update', $task)
                            <a href="{{ route('tasks.edit', $task) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-50">Ubah</a>
                        @endcan
                    </div>
                </div>

                <p class="text-sm text-slate-600 mb-5">{{ $task->description ?: 'Tidak ada deskripsi tambahan.' }}</p>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-4 border-t border-slate-100 text-xs">
                    <div>
                        <span class="text-slate-400 block">Pelaksana</span>
                        <span class="font-semibold text-slate-800">{{ $task->assignee?->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Kategori</span>
                        <span class="font-semibold text-slate-800">{{ $task->category?->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Target Terkait</span>
                        @if($task->target)
                            <a href="{{ route('targets.show', $task->target) }}" class="font-semibold text-teal-700 hover:underline">{{ $task->target->code }}</a>
                        @else
                            <span class="text-slate-500">Insidental</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-slate-400 block">Kompleksitas</span>
                        <span class="font-semibold text-slate-800">{{ $task->complexity->label() }}</span>
                    </div>
                </div>
            </div>

            {{-- Work Logs --}}
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Log Kerja Harian ({{ $task->workLogs->count() }})</h3>
                    <a href="{{ route('work-logs.create', ['task_id' => $task->id]) }}" class="text-xs font-semibold text-teal-700 hover:underline">+ Tambah Log</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($task->workLogs as $log)
                        <div class="p-5">
                            <div class="flex items-center justify-between text-xs text-slate-500 mb-1.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-800">{{ $log->log_date?->format('d M Y') }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $log->user?->name }}</span>
                                    <span>&bull;</span>
                                    <span class="font-semibold text-teal-700">{{ $log->duration_hours }} jam ({{ $log->duration_minutes }} mnt)</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full border text-[11px] {{ $log->status_after_log->color() }}">{{ $log->status_after_log->label() }}</span>
                            </div>
                            <p class="text-sm text-slate-700">{{ $log->activity_description }}</p>
                            @if((float) $log->output_achieved > 0)
                                <p class="text-xs text-teal-700 mt-1">Output dicapai: <strong>+{{ (float) $log->output_achieved }} {{ $task->output_unit }}</strong></p>
                            @endif
                            @if($log->obstacle)
                                <div class="mt-2 p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800">
                                    <p><strong>Kendala:</strong> {{ $log->obstacle }}</p>
                                    <p class="mt-1"><strong>Rencana Solusi:</strong> {{ $log->solution_plan }}</p>
                                </div>
                            @endif
                            @if($log->attachments->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach($log->attachments as $att)
                                        <a href="{{ $att->url }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs text-slate-700">
                                            &#128206; {{ $att->title }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-400">Belum ada catatan log pekerjaan harian.</div>
                    @endforelse
                </div>
            </div>

            {{-- Review History --}}
            <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Riwayat Verifikasi & Umpan Balik ({{ $task->reviews->count() }})</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($task->reviews as $rev)
                        <div class="p-5">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-semibold text-slate-800">{{ $rev->reviewer?->name }}</span>
                                <span class="px-2.5 py-0.5 text-xs font-medium rounded-full border {{ $rev->decision->color() }}">{{ $rev->decision->label() }}</span>
                            </div>
                            <p class="text-sm text-slate-700">{{ $rev->comments ?: 'Tanpa catatan.' }}</p>
                            <p class="text-[11px] text-slate-400 mt-1">{{ $rev->reviewed_at?->format('d M Y H:i') }} WIB</p>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">Belum ada riwayat verifikasi untuk tugas ini.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Metrics & Attachments --}}
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900">Ringkasan Estimasi vs Realisasi</h3>
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-500">Progres Penyelesaian</span>
                        <span class="font-bold text-teal-700">{{ $task->progress_percent }}%</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-teal-600 rounded-full" style="width: {{ $task->progress_percent }}%"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-lg bg-slate-50">
                        <span class="text-slate-400 block">Estimasi Jam</span>
                        <span class="text-base font-bold text-slate-800">{{ (float) $task->estimated_hours }} jam</span>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50">
                        <span class="text-slate-400 block">Aktual Jam</span>
                        <span class="text-base font-bold {{ (float) $task->actual_hours > (float) $task->estimated_hours ? 'text-rose-600' : 'text-teal-700' }}">{{ (float) $task->actual_hours }} jam</span>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50">
                        <span class="text-slate-400 block">Target Output</span>
                        <span class="font-bold text-slate-800">{{ (float) $task->estimated_output }} {{ $task->output_unit }}</span>
                    </div>
                    <div class="p-3 rounded-lg bg-slate-50">
                        <span class="text-slate-400 block">Realisasi Output</span>
                        <span class="font-bold text-teal-700">{{ (float) $task->actual_output }} {{ $task->output_unit }}</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 text-xs space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Mulai Rencana</span>
                        <span class="font-medium">{{ $task->estimated_start_date?->format('d M Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Tenggat (Deadline)</span>
                        <span class="font-semibold text-slate-800">{{ $task->due_date?->format('d M Y') }}</span>
                    </div>
                    @if($task->actual_completed_at)
                        <div class="flex justify-between">
                            <span class="text-slate-500">Selesai Aktual</span>
                            <span class="font-semibold text-emerald-700">{{ $task->actual_completed_at->format('d M Y') }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Attachments --}}
            <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Bukti Dukung Tugas ({{ $task->attachments->count() }})</h3>
                <div class="space-y-2.5">
                    @forelse($task->attachments as $att)
                        <div class="flex items-center justify-between p-2.5 rounded-lg bg-slate-50 border border-slate-200/70 text-xs">
                            <a href="{{ $att->url }}" target="_blank" class="font-medium text-teal-700 hover:underline truncate pr-2">
                                {{ $att->isFile() ? '&#128196;' : '&#128279;' }} {{ $att->title }}
                            </a>
                            @if(auth()->user()->isAdmin() || $att->uploaded_by === auth()->id())
                                <form method="POST" action="{{ route('attachments.destroy', $att) }}" onsubmit="return confirm('Hapus lampiran ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada bukti dukung terlampir.</p>
                    @endforelse
                </div>
            </div>

            @if($task->subtasks->isNotEmpty())
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 mb-3">Sub-Tugas ({{ $task->subtasks->count() }})</h3>
                    <div class="space-y-2">
                        @foreach($task->subtasks as $sub)
                            <a href="{{ route('tasks.show', $sub) }}" class="block p-2.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-xs">
                                <p class="font-semibold text-slate-800">{{ $sub->title }}</p>
                                <p class="text-slate-500 mt-0.5">{{ $sub->progress_percent }}% &bull; {{ $sub->status->label() }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
