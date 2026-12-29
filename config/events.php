<?php

return [
    // Seats given to an event when the organizer leaves capacity at its default.
    'default_capacity' => (int) env('EVENT_DEFAULT_CAPACITY', 100),

    // QR check-in is only accepted from N hours before the start until N hours after the end.
    'checkin_opens_hours_before' => (int) env('CHECKIN_OPENS_HOURS_BEFORE', 3),
    'checkin_closes_hours_after' => (int) env('CHECKIN_CLOSES_HOURS_AFTER', 3),
];
