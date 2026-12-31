<?php

return [
    // Booking dates are Lagos dates, whatever the server clock uses.
    'timezone' => 'Africa/Lagos',

    'phone' => '+2347082820267',
    'whatsapp' => 'https://wa.me/2347082820267',
    'email' => 'enquiries@oceanova.ng',
    'address' => 'Plot 7, 8 Okun-Ajah Community Rd, Eti-Osa, Lekki 105102, Lagos',
    'instagram' => 'https://www.instagram.com/oceanovalagos',

    // Who hears about new bookings, enquiries and payments that need checking.
    'staff_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'OCEANOVA_STAFF_EMAILS',
        'enquiries@oceanova.ng,booking@oceanova.ng'
    ))))),

    // How long one restaurant table is kept for a party.
    'table_slot_minutes' => 120,

    'tables' => [
        'Table 01 - 4 Guests', 'Table 02 - 4 Guests',
        'Table 03 - 2 Guests', 'Table 04 - 2 Guests', 'Table 05 - 2 Guests',
        'Table 06 - 3 Guests (inside)', 'Table 07 - 3 Guests (inside)',
        'Table 08 - 3 Guests (inside)', 'Table 09 - 3 Guests (inside)',
        'Table 10 - 3 Guests (outside)', 'Table 11 - 3 Guests (outside)',
        'Table 12 - 3 Guests (outside)', 'Table 13 - 3 Guests (outside)',
        'Table 14 - 3 Guests (outside)', 'Table 15 - 3 Guests (outside)',
        'Table 16 - 6 Guests', 'Table 17 - 6 Guests',
        'Table 18 - 6 Guests', 'Table 19 - 6 Guests',
    ],
];
