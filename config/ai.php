<?php

return [
    // Interpreter Python yang sudah terpasang dependensi ml/requirements.txt
    'python' => env('AI_PYTHON_BIN', 'python'),

    'script' => base_path('ml/forecast.py'),

    // Hasil ml/backtest.py per gardu, ditampilkan sebagai keandalan di halaman
    'backtest' => base_path('ml/backtest_results.csv'),

    'timeout' => (int) env('AI_FORECAST_TIMEOUT', 300),

    // Kode gardu tempat model dilatih dan divalidasi. Gardu lain tetap diprediksi
    // dengan model berfitur R saja, tetapi ditandai belum divalidasi.
    'validated_gardu' => ['CJT'],

    'horizons' => [1, 7, 30],

    // Batas |z| input sebelum prediksi dianggap di luar data latih, sama dengan OOD_Z di ml/forecast.py
    'ood_z' => 12,

    // Acuan SOH berbasis IR (mOhm) dari eksperimen discharge Desember 2026, rata-rata tiga
    // percobaan yang mencapai 10,5 V (19, 23, 26 Des): R_eol = IR saat tegangan pertama kali
    // mencapai 10,5 V (15,962; 11,423; 15,962), R_bol = IR awal (3,313; 3,313; 3,263).
    // R_bol masih sementara dan berlaku untuk semua gardu.
    'soh' => [
        'r_eol' => (float) env('AI_SOH_R_EOL', 14.45),
        'r_bol' => (float) env('AI_SOH_R_BOL', 3.30),
    ],

    // Jam jalan harian ai:forecast (zona waktu aplikasi), setelah report:rollup 00:15
    'schedule_at' => env('AI_FORECAST_AT', '00:30'),

    // Jumlah hari ke belakang yang dilengkapi tiap jalan jika ada tanggal yang belum diprediksi
    'catchup_days' => (int) env('AI_FORECAST_CATCHUP_DAYS', 30),

    // Riwayat harian yang dikirim ke model (lookback terbesar + 1 hari + toleransi gap)
    'history_days' => 130,
];
