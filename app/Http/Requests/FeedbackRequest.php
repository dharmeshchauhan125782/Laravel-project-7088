<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStudent();
    }

    public function rules(): array
    {
        return [
            'overall_rating' => ['required', 'integer', 'between:1,5'],
            'organization_rating' => ['required', 'integer', 'between:1,5'],
            'management_rating' => ['required', 'integer', 'between:1,5'],
            'experience_rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['required', 'string', 'min:10', 'max:2000'],
            'suggestions' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'overall_rating.between' => 'Please select an overall rating between 1 and 5 stars.',
            'organization_rating.between' => 'Please rate event organization between 1 and 5 stars.',
            'management_rating.between' => 'Please rate event management between 1 and 5 stars.',
            'experience_rating.between' => 'Please rate your experience between 1 and 5 stars.',
            'review.min' => 'Please write at least 10 characters about your experience.',
        ];
    }
}
