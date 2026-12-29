<?php

namespace App\Http\Requests;

use App\Models\CulturalEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CulturalEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Was `return true` (anyone could create/edit). Now delegated to CulturalEventPolicy.
        $event = $this->route('event');

        return $event instanceof CulturalEvent
            ? (bool) $this->user()?->can('update', $event)
            : (bool) $this->user()?->can('create', CulturalEvent::class);
    }

    public function rules(): array
    {
        // New events may not be dated in the past; existing ones stay editable.
        $dateRules = ['required', 'date_format:Y-m-d'];
        if ($this->isMethod('POST')) {
            $dateRules[] = 'after_or_equal:today';
        }

        // Capacity can never be reduced below the seats already confirmed.
        $event = $this->route('event');
        $minCapacity = $event instanceof CulturalEvent ? max(1, $event->confirmedRegistrations()->count()) : 1;

        return [
            'event_name'     => ['required', 'string', 'max:150'],
            'category'       => ['required', Rule::in(CulturalEvent::CATEGORIES)],
            'description'    => ['nullable', 'string', 'max:5000'],
            'event_date'     => $dateRules,
            'start_time'     => ['required', 'date_format:H:i'],
            'end_time'       => ['required', 'date_format:H:i', 'after:start_time'],
            'venue'          => ['required', 'string', 'max:200'],
            'capacity'       => ['required', 'integer', "min:{$minCapacity}", 'max:100000'],
            'organizer_name' => ['required', 'string', 'max:150'],
            'contact_email'  => ['required', 'email', 'max:150'],
            'contact_number' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'status'         => ['required', Rule::in(CulturalEvent::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'event_date.after_or_equal' => 'A new event cannot be scheduled in the past. Choose today or a later date.',
            'end_time.after'            => 'The end time must be later than the start time.',
            'capacity.min'              => 'Capacity must be at least :min' . ($this->route('event') instanceof CulturalEvent ? ' (seats already confirmed).' : '.'),
            'contact_number.regex'      => 'Enter a valid phone number (digits, spaces, +, -, brackets; 7–20 characters).',
            'category.in'               => 'Please choose one of the listed categories.',
            'status.in'                 => 'Please choose one of the listed statuses.',
        ];
    }

    public function attributes(): array
    {
        return [
            'event_name'     => 'event name',
            'event_date'     => 'event date',
            'start_time'     => 'start time',
            'end_time'       => 'end time',
            'organizer_name' => 'organizer name',
            'contact_email'  => 'contact email',
            'contact_number' => 'contact number',
        ];
    }
}
