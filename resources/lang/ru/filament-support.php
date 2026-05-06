<?php

return [
    'actions' => [
        'confirm' => [
            'label' => 'Подтвердить',
        ],
        'cancel' => [
            'label' => 'Отмена',
        ],
        'delete' => [
            'label' => 'Удалить',
            'modal' => [
                'heading' => 'Удалить :label',
                'description' => 'Вы уверены что хотите удалить? Это действие нельзя отменить.',
                'actions' => [
                    'delete' => [
                        'label' => 'Удалить',
                    ],
                    'cancel' => [
                        'label' => 'Отмена',
                    ],
                ],
            ],
        ],
        'force_delete' => [
            'label' => 'Удалить навсегда',
            'modal' => [
                'heading' => 'Удалить навсегда :label',
                'description' => 'Вы уверены что хотите удалить навсегда?',
                'actions' => [
                    'delete' => [
                        'label' => 'Удалить',
                    ],
                    'cancel' => [
                        'label' => 'Отмена',
                    ],
                ],
            ],
        ],
        'restore' => [
            'label' => 'Восстановить',
            'modal' => [
                'heading' => 'Восстановить :label',
                'description' => 'Вы уверены что хотите восстановить?',
                'actions' => [
                    'restore' => [
                        'label' => 'Восстановить',
                    ],
                    'cancel' => [
                        'label' => 'Отмена',
                    ],
                ],
            ],
        ],
        'replicate' => [
            'label' => 'Дублировать',
        ],
        'bulk_delete' => [
            'label' => 'Удалить выбранные',
            'modal' => [
                'heading' => 'Удалить выбранные :label',
                'description' => 'Вы уверены что хотите удалить выбранные записи?',
                'actions' => [
                    'delete' => [
                        'label' => 'Удалить',
                    ],
                    'cancel' => [
                        'label' => 'Отмена',
                    ],
                ],
            ],
        ],
    ],
    'components' => [
        'empty_state' => [
            'heading' => 'Нет записей',
        ],
    ],
    'modal' => [
        'confirmation' => 'Вы уверены?',
        'heading' => 'Внимание',
        'actions' => [
            'confirm' => [
                'label' => 'Подтвердить',
            ],
            'cancel' => [
                'label' => 'Отмена',
            ],
        ],
    ],
];
