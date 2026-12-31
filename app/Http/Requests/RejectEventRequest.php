<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('review', $this->route('event'));
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['rejection_reason' => 'reason'];
    }
}
