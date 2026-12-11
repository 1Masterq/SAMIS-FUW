<?php

namespace App\Http\Requests;

use App\Models\DisciplinaryCase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisciplinaryCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('report', DisciplinaryCase::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('disciplinary_categories', 'id')->where('is_active', true)],
            'incident_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'is_anonymous_report' => ['sometimes', 'boolean'],
        ];
    }
}
