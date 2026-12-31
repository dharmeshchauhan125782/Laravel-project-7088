<?php

return [
    // Seats given to an event when the organizer leaves capacity at its default.
    'default_capacity' => (int) env('EVENT_DEFAULT_CAPACITY', 100),

    // QR check-in is only accepted from N hours before the start until N hours after the end.
    'checkin_opens_hours_before' => (int) env('CHECKIN_OPENS_HOURS_BEFORE', 3),
    'checkin_closes_hours_after' => (int) env('CHECKIN_CLOSES_HOURS_AFTER', 3),

    // Institution branding printed on generated digital certificates.
    'institution_name' => env('INSTITUTION_NAME', 'Cultural Event Management System'),
    'institution_subtitle' => env('INSTITUTION_SUBTITLE', 'Office of Student & Cultural Affairs'),

    // Maximum upload size for event posters (in kilobytes). 51200 KB = 50 MB practical limit for high-res posters.
    'poster_max_kb' => (int) env('POSTER_MAX_KB', 51200),

    // Number of days after submitting feedback during which a student may edit their review.
    'feedback_edit_days' => (int) env('FEEDBACK_EDIT_DAYS', 7),
];
