<?php

return [
    'path' => env('WATERMARK_PATH', null),
    'enabled' => env('WATERMARK_ENABLED', true),
    'scale' => (float) env('WATERMARK_SCALE', 1.0),       // 0.1 - 1.0 (размер относительно изображения)
    'opacity' => (int) env('WATERMARK_OPACITY', 100),      // 0 - 100 (прозрачность)
];
