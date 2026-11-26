<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ComplexityLevel;
use App\Enums\PriorityLevel;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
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
        $isIncidental = $this->boolean('is_incidental');

        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'is_incidental' => ['nullable', 'boolean'],
            'target_id' => [$isIncidental ? 'nullable' : 'nullable', 'exists:targets,id'],
            'parent_task_id' => ['nullable', 'exists:tasks,id'],
            'work_category_id' => ['required', 'exists:work_categories,id'],
            'assigned_to' => ['required', 'exists:users,id'],
            'estimated_hours' => ['required', 'numeric', 'min:0.25', 'max:2000'],
            'estimated_start_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:estimated_start_date'],
            'complexity' => ['required', Rule::enum(ComplexityLevel::class)],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'estimated_output' => ['required', 'numeric', 'min:0.01'],
            'output_unit' => ['nullable', 'string', 'max:60'],
            'priority' => ['required', Rule::enum(PriorityLevel::class)],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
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
            'title.required' => 'Judul tugas wajib diisi.',
            'due_date.after_or_equal' => 'Tenggat waktu harus sama atau setelah tanggal mulai.',
            'attachments.*.mimes' => 'Format file bukti dukung harus pdf, jpg, jpeg, png, doc, docx, xls, atau xlsx.',
            'attachments.*.max' => 'Ukuran setiap file maksimal 5MB.',
        ];
    }
}
