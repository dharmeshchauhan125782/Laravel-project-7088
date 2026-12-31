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

        $posterMaxKb = (int) config('events.poster_max_kb', 51200);
        $posterRules = [
            'nullable',
            'file',
            'mimetypes:image/jpeg,image/pjpeg,image/png,image/webp,image/gif,image/bmp,image/x-ms-bmp,image/tiff,image/avif,image/heic,image/heif,image/x-icon,image/vnd.microsoft.icon,image/jfif',
            function (string $attribute, mixed $value, \Closure $fail) {
                if (! $value instanceof \Illuminate\Http\UploadedFile) {
                    return;
                }
                $mime = strtolower((string) $value->getMimeType());
                $ext = strtolower((string) $value->getClientOriginalExtension());
                if (! str_starts_with($mime, 'image/') || $mime === 'image/svg+xml' || in_array($ext, ['svg', 'svgz', 'php', 'phtml', 'phar', 'html', 'htm', 'js', 'exe', 'sh', 'bat'], true)) {
                    $fail('Please upload a valid raster image file (JPG, JPEG, PNG, WEBP, GIF, BMP, TIFF, AVIF, HEIC, ICO). SVG and executable files are not allowed.');
                }
            },
        ];
        if ($posterMaxKb > 0) {
            $posterRules[] = 'max:' . $posterMaxKb;
        }

        return [
            'event_name'     => ['required', 'string', 'max:150'],
            'category'       => ['required', Rule::in(CulturalEvent::CATEGORIES)],
            'description'    => ['nullable', 'string', 'max:5000'],
            'poster'         => $posterRules,
            'remove_poster'  => ['nullable', 'boolean'],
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
            'poster.file'              => 'The poster must be a valid uploaded image file.',
            'poster.mimetypes'         => 'Please upload a valid image file (JPG, JPEG, PNG, WEBP, GIF, BMP, TIFF, AVIF, HEIC, ICO, etc.).',
            'poster.max'               => 'The poster image exceeds the configured maximum upload size.',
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
