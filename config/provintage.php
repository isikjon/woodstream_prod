<?php

return [
    // API ключ для авторизации запросов от Провинтажа
    'api_key' => env('PROVINTAGE_API_KEY', 'prov_RPDexxxkT2Vndu8IEwBXenBHcUfXJ3VR'),

    // Путь к PNG ватермарке Провинтажа (синий с люстрой и узорами).
    // Оригинал не в репозитории — положить файл: public/images/watermark_provintage.png
    // или указать полный путь в .env: PROVINTAGE_WATERMARK_PATH=/full/path/to/watermark_provintage.png
    'watermark_path' => env('PROVINTAGE_WATERMARK_PATH', public_path('images/watermark_provintage.png')),

    // Настройки ватермарки Провинтажа
    'watermark_scale' => (float) env('PROVINTAGE_WATERMARK_SCALE', 0.55),
    'watermark_opacity' => (int) env('PROVINTAGE_WATERMARK_OPACITY', 75),

    // Режим отдачи изображений:
    // 'original'    — без ватермарки (Провинтаж сам наложит свою)
    // 'watermarked' — с ватермаркой Провинтажа (наложение на стороне Вудстрим)
    'image_mode' => env('PROVINTAGE_IMAGE_MODE', 'original'),
];
