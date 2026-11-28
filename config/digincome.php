<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Mode Demo
    |--------------------------------------------------------------------------
    |
    | Saat aktif, landing page menampilkan tombol "Coba Demo" dan pengunjung
    | bisa masuk ke workspace demo tanpa mendaftar. Matikan di production.
    |
    */
    'demo' => (bool) env('DIGINCOME_DEMO', false),

    'demo_email' => env('DIGINCOME_DEMO_EMAIL', 'demo@digincome.digipro-solution.com'),

    /*
    |--------------------------------------------------------------------------
    | Harga Lisensi
    |--------------------------------------------------------------------------
    */
    'price' => (int) env('DIGINCOME_PRICE', 149000),

    'support_email' => env('DIGINCOME_SUPPORT_EMAIL', 'halo@digincome.digipro-solution.com'),
];
