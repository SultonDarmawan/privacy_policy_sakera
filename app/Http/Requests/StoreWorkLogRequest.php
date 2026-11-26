<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isQuickIncidental = $this->boolean('create_incidental_task');
        $isOnHold = $this->input('status_after_log') === TaskStatus::OnHold->value;

        return [
            'create_incidental_task' => ['nullable', 'boolean'],
            'task_id' => [$isQuickIncidental ? 'nullable' : 'required', 'exists:tasks,id'],
            'incidental_title' => [$isQuickIncidental ? 'required' : 'nullable', 'string', 'max:200'],
            'incidental_category_id' => [$isQuickIncidental ? 'required' : 'nullable', 'exists:work_categories,id'],
            'incidental_estimated_hours' => [$isQuickIncidental ? 'required' : 'nullable', 'numeric', 'min:0.25'],
            'log_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'output_achieved' => ['nullable', 'numeric', 'min:0'],
            'activity_description' => ['required', 'string', 'min:5'],
            'status_after_log' => ['required', Rule::enum(TaskStatus::class)],
            'obstacle' => [$isOnHold ? 'required' : 'nullable', 'string'],
            'solution_plan' => [$isOnHold ? 'required' : 'nullable', 'string'],
            'attachments.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:5120'],
            'external_url' => ['nullable', 'url', 'max:1000'],
            'external_url_title' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'task_id.required' => 'Silakan pilih tugas yang dikerjakan.',
            'duration_minutes.required' => 'Durasi pengerjaan wajib diisi.',
            'duration_minutes.min' => 'Durasi minimal 1 menit.',
            'activity_description.required' => 'Uraian aktivitas pekerjaan wajib diisi.',
            'obstacle.required' => 'Kendala wajib diisi jika status pekerjaan Tertunda.',
            'solution_plan.required' => 'Rencana solusi wajib diisi jika status pekerjaan Tertunda.',
            'attachments.*.mimes' => 'Format file bukti dukung harus pdf, jpg, jpeg, png, doc, docx, xls, atau xlsx.',
            'attachments.*.max' => 'Ukuran setiap file maksimal 5MB.',
        ];
    }
}
