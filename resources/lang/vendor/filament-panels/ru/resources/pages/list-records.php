<?php

return [
    'title' => 'Список :label',
    'breadcrumb' => 'Список',
    'table' => [
        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Удалено',
                ],
            ],
        ],
        'bulk_actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Удалено',
                ],
            ],
        ],
        'empty' => [
            'heading' => 'Нет :model',
            'description' => 'Создайте :model для начала.',
        ],
    ],
];
