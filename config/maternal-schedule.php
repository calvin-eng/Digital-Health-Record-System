<?php

return [
    // Recommended contact counts per maternal care category (WHO) and the
    // fixed visit checkpoints used to suggest a patient's next visit.
    // Antenatal: WHO 2016 ANC guideline - at least 8 antenatal care contacts,
    // spread across the standard gestation-week checkpoints.
    // Postnatal: WHO 2022 postnatal experience guideline - 4 postnatal
    // contacts (within 24h, 48-72h, days 5-7, and week 6), anchored to the
    // delivery date (child.dob).
    'antenatal' => [
        'recommended_visits' => 8,
        'checkpoint_weeks' => [12, 20, 26, 30, 34, 36, 38, 40],
    ],
    'postnatal' => [
        'recommended_visits' => 4,
        'postnatal_offsets_days' => [1, 3, 7, 42],
    ],
];
