<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStaff();
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:200'],
            'event_id' => ['nullable', 'integer', 'exists:cultural_events,id'],
        ];
    }
}
