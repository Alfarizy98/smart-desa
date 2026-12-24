<?php

// Hanya yang berbeda dari bawaan maatwebsite/excel (sisanya digabung otomatis oleh paketnya).
return [
    'value_binder' => [
        'default' => App\Support\NilaiExcelAman::class,
    ],
];
