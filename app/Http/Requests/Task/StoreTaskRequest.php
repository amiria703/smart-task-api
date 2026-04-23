<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status'      => ['nullable', 'string', 'in:' . implode(',', Task::STATUSES)],
            'priority'    => ['nullable', 'string', 'in:' . implode(',', Task::PRIORITIES)],
            'category'    => ['nullable', 'string', 'max:100'],
            'tags'        => ['nullable', 'array'],
            'tags.*'      => ['string', 'max:50'],
            'due_date'    => ['nullable', 'date', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'due_date.after' => 'The due date must be a future date.',
            'tags.*.max'     => 'Each tag may not exceed 50 characters.',
        ];
    }
}
