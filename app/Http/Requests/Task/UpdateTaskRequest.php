<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title'       => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status'      => ['sometimes', 'string', 'in:' . implode(',', Task::STATUSES)],
            'priority'    => ['sometimes', 'string', 'in:' . implode(',', Task::PRIORITIES)],
            'category'    => ['sometimes', 'nullable', 'string', 'max:100'],
            'tags'        => ['sometimes', 'nullable', 'array'],
            'tags.*'      => ['string', 'max:50'],
            'due_date'    => ['sometimes', 'nullable', 'date'],
        ];
    }
}
