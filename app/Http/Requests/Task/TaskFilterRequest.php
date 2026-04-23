<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class TaskFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'     => ['nullable', 'string', 'in:' . implode(',', Task::STATUSES)],
            'priority'   => ['nullable', 'string', 'in:' . implode(',', Task::PRIORITIES)],
            'category'   => ['nullable', 'string', 'max:100'],
            'search'     => ['nullable', 'string', 'max:200'],
            'due_before' => ['nullable', 'date'],
            'due_after'  => ['nullable', 'date'],
            'sort_by'    => ['nullable', 'string', 'in:created_at,due_date,priority,title,updated_at'],
            'sort_dir'   => ['nullable', 'string', 'in:asc,desc'],
            'per_page'   => ['nullable', 'integer', 'min:5', 'max:100'],
        ];
    }
}
