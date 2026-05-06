<?php

return [
    'components' => [
        'pagination' => [
            'label' => 'Навигация по страницам',
        ],
    ],
    'layout' => [
        'actions' => [
            'sidebar' => [
                'collapse' => 'Свернуть боковую панель',
                'expand' => 'Развернуть боковую панель',
            ],
            'theme_switcher' => [
                'dark' => 'Тёмная тема',
                'light' => 'Светлая тема',
                'system' => 'Системная',
            ],
        ],
        'label' => 'Навигация',
    ],
    'pages' => [
        'dashboard' => [
            'title' => 'Панель управления',
            'navigation_label' => 'Панель управления',
        ],
    ],
    'resources' => [
        'label' => ':label',
        'plural_label' => ':label',
        'navigation_label' => ':label',
        'breadcrumb' => ':label',
        'pages' => [
            'list' => [
                'label' => 'Список',
                'breadcrumb' => 'Список',
            ],
            'create' => [
                'label' => 'Создать',
                'breadcrumb' => 'Создать',
                'title' => 'Создать :label',
                'modal' => [
                    'heading' => 'Создать :label',
                    'actions' => [
                        'create' => [
                            'label' => 'Создать',
                        ],
                        'create_another' => [
                            'label' => 'Создать и создать ещё',
                        ],
                    ],
                ],
            ],
            'edit' => [
                'label' => 'Редактировать',
                'breadcrumb' => 'Редактировать',
                'title' => 'Редактировать :label',
                'modal' => [
                    'heading' => 'Редактировать :label',
                    'actions' => [
                        'save' => [
                            'label' => 'Сохранить',
                        ],
                    ],
                ],
            ],
            'view' => [
                'label' => 'Просмотр',
                'breadcrumb' => 'Просмотр',
                'title' => 'Просмотр :label',
            ],
        ],
    ],
    'actions' => [
        'create' => [
            'label' => 'Создать :label',
        ],
        'edit' => [
            'label' => 'Редактировать',
        ],
        'view' => [
            'label' => 'Просмотр',
        ],
        'delete' => [
            'label' => 'Удалить',
        ],
        'save' => [
            'label' => 'Сохранить',
        ],
        'cancel' => [
            'label' => 'Отмена',
        ],
        'open_url' => [
            'label' => 'Открыть ссылку',
        ],
        'logout' => [
            'label' => 'Выход',
        ],
    ],
    'widgets' => [
        'account' => [
            'label' => 'Учётная запись',
        ],
    ],
];
