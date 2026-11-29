<?php

return [
    // Check-in dibuka sekian menit sebelum jam mulai booking.
    'check_in_lead_minutes' => (int) env('BOOKING_CHECK_IN_LEAD_MINUTES', 30),
];
