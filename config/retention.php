<?php

return [
    // Jumlah hari data monitoring mentah yang disimpan, termasuk hari ini. Dengan nilai 150,
    // data pada hari ke-150 sebelumnya dan yang lebih lama dihapus setiap hari.
    'monitoring_days' => (int) env('MONITORING_RETENTION_DAYS', 150),

    // Batas bawah agar salah konfigurasi tidak menghapus data yang masih dipakai
    // halaman AI prediction (rentang 62 hari) dan ETA alarm (30 hari)
    'min_days' => 62,

    // Jam jalan harian data:purge, setelah report:rollup 00:15 dan ai:forecast 00:30
    'schedule_at' => env('MONITORING_PURGE_AT', '01:30'),
];
