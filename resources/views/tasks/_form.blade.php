<div x-data="{ isIncidental: {{ old('is_incidental', isset($task) ? ($task->is_incidental ? 'true' : 'false') : 'false') }} }" class="space-y-5">
    <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 flex items-center justify-between">
        <div>
            <p class="text-sm font-semibold text-amber-900">Tugas Insidental (Di luar target)</p>
            <p class="text-xs text-amber-700">Aktifkan jika pekerjaan ini merupakan tugas tambahan/mendadak tanpa keterkaitan target.</p>
        </div>
        <label class="inline-flex items-center cursor-pointer">
            <input type="checkbox" name="is_incidental" value="1" x-model="isIncidental" class="rounded border-amber-400 text-amber-600 focus:ring-amber-500 w-5 h-5">
        </label>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1">Judul Tugas <span class="text-rose-500">*</span></label>
            <input type="text" name="title" value="{{ old('title', $task->title ?? '') }}" required
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>

        <div x-show="!isIncidental">
            <label class="block text-sm font-medium text-slate-700 mb-1">Target Terkait</label>
            <select name="target_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                <option value="">-- Pilih Target --</option>
                @foreach($targets as $t)
                    <option value="{{ $t->id }}" @selected(old('target_id', $task->target_id ?? $defaultTargetId ?? '') == $t->id)>{{ $t->code }} — {{ $t->title }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Induk Tugas (Opsional untuk Sub-tugas)</label>
            <select name="parent_task_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                <option value="">-- Bukan Sub-tugas --</option>
                @foreach($parentTasks as $pt)
                    <option value="{{ $pt->id }}" @selected(old('parent_task_id', $task->parent_task_id ?? '') == $pt->id)>{{ $pt->code }} — {{ $pt->title }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kategori Pekerjaan <span class="text-rose-500">*</span></label>
            <select name="work_category_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected(old('work_category_id', $task->work_category_id ?? '') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Pelaksana <span class="text-rose-500">*</span></label>
            <select name="assigned_to" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                @foreach($assignees as $u)
                    <option value="{{ $u->id }}" @selected(old('assigned_to', $task->assigned_to ?? auth()->id()) == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Pekerjaan</label>
            <textarea name="description" rows="3" class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">{{ old('description', $task->description ?? '') }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Estimasi Durasi (Jam) <span class="text-rose-500">*</span></label>
            <input type="number" step="0.25" min="0.25" name="estimated_hours" value="{{ old('estimated_hours', $task->estimated_hours ?? 4) }}" required
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Tingkat Kompleksitas</label>
            <select name="complexity" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                @foreach($complexities as $val => $label)
                    <option value="{{ $val }}" @selected(old('complexity', isset($task) ? $task->complexity->value : 'medium') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Mulai Rencana <span class="text-rose-500">*</span></label>
            <input type="date" name="estimated_start_date" value="{{ old('estimated_start_date', isset($task) ? $task->estimated_start_date?->format('Y-m-d') : now()->format('Y-m-d')) }}" required
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Tenggat Waktu (Deadline) <span class="text-rose-500">*</span></label>
            <input type="date" name="due_date" value="{{ old('due_date', isset($task) ? $task->due_date?->format('Y-m-d') : now()->addDays(5)->format('Y-m-d')) }}" required
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Target Output <span class="text-rose-500">*</span></label>
            <input type="number" step="0.01" min="0.01" name="estimated_output" value="{{ old('estimated_output', $task->estimated_output ?? 1) }}" required
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Satuan Output</label>
            <input type="text" name="output_unit" value="{{ old('output_unit', $task->output_unit ?? 'dokumen') }}" placeholder="dokumen, tiket, modul..."
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Estimasi Biaya (Rp, Opsional)</label>
            <input type="number" step="1000" min="0" name="estimated_cost" value="{{ old('estimated_cost', $task->estimated_cost ?? '') }}"
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Prioritas</label>
            <select name="priority" required class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
                @foreach($priorities as $val => $label)
                    <option value="{{ $val }}" @selected(old('priority', isset($task) ? $task->priority->value : 'medium') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="md:col-span-2 pt-3 border-t border-slate-100">
            <label class="block text-sm font-medium text-slate-700 mb-1">Lampiran Bukti Dukung (PDF/Gambar/Office, maks 5MB per file)</label>
            <input type="file" name="attachments[]" multiple class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Tautan URL Eksternal (Opsional)</label>
            <input type="url" name="external_url" value="{{ old('external_url') }}" placeholder="https://..."
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Judul Tautan (Opsional)</label>
            <input type="text" name="external_url_title" value="{{ old('external_url_title') }}" placeholder="Dokumentasi / Repo / Google Drive"
                   class="w-full rounded-lg border-slate-300 text-sm focus:border-teal-600 focus:ring-teal-600">
        </div>
    </div>
</div>
