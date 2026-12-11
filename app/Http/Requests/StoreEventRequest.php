<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Event::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'organisation_id' => ['nullable', 'integer', 'exists:organisations,id'],
            'category_id' => ['required', 'integer', Rule::exists('event_categories', 'id')->where('is_active', true)],
            'venue_id' => ['nullable', 'integer', Rule::exists('venues', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'expected_attendance' => ['nullable', 'integer', 'min:1'],
            'budget' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'funding_source' => ['nullable', 'string', 'max:255'],
            'risk_level' => ['required', 'string', 'max:32'],
        ];
    }
}
