<?php

return [
    'columns' => [
        'text' => [
            'actions' => [
                'collapse_list' => 'Скрыть :count',
                'expand_list' => 'Показать ещё :count',
            ],
            'more_list_items' => 'и ещё :count',
        ],
        'toggle' => [
            'off' => 'Выкл',
            'on' => 'Вкл',
        ],
    ],
    'actions' => [
        'filter' => [
            'label' => 'Фильтр',
            'indicators' => [
                'where' => 'Фильтр',
            ],
        ],
        'toggle_columns' => [
            'label' => 'Колонки',
        ],
    ],
    'empty' => [
        'heading' => 'Нет записей',
        'description' => 'Создайте :model чтобы начать.',
    ],
    'filters' => [
        'actions' => [
            'apply' => [
                'label' => 'Применить',
            ],
            'remove' => [
                'label' => 'Удалить фильтр',
            ],
            'remove_all' => [
                'label' => 'Очистить фильтры',
                'tooltip' => 'Очистить все фильтры',
            ],
            'reset' => [
                'label' => 'Сбросить',
            ],
        ],
        'heading' => 'Фильтры',
        'indicator' => 'Активные фильтры',
        'multi_select' => [
            'placeholder' => 'Все',
        ],
        'select' => [
            'placeholder' => 'Все',
        ],
        'trashed' => [
            'label' => 'Удалённые записи',
            'only_trashed' => 'Только удалённые',
            'with_trashed' => 'С удалёнными',
            'without_trashed' => 'Без удалённых',
        ],
    ],
    'grouping' => [
        'fields' => [
            'group' => [
                'label' => 'Группировать по',
                'placeholder' => 'Группировать по',
            ],
            'direction' => [
                'label' => 'Направление',
                'options' => [
                    'asc' => 'По возрастанию',
                    'desc' => 'По убыванию',
                ],
            ],
        ],
    ],
    'pagination' => [
        'label' => 'Навигация по страницам',
        'overview' => 'Показано с :first по :last из :total',
        'fields' => [
            'records_per_page' => [
                'label' => 'на странице',
                'options' => [
                    'all' => 'Все',
                ],
            ],
        ],
        'actions' => [
            'first' => [
                'label' => 'Первая',
            ],
            'go_to_page' => [
                'label' => 'Перейти на страницу :page',
            ],
            'last' => [
                'label' => 'Последняя',
            ],
            'next' => [
                'label' => 'Следующая',
            ],
            'previous' => [
                'label' => 'Предыдущая',
            ],
        ],
    ],
    'reorder_indicator' => 'Перетащите записи для изменения порядка.',
    'search' => [
        'label' => 'Поиск',
        'placeholder' => 'Поиск',
        'indicator' => 'Поиск',
    ],
    'selection_indicator' => [
        'selected_count' => 'Выбрано: :count',
        'actions' => [
            'select_all' => [
                'label' => 'Выбрать все :count',
            ],
            'deselect_all' => [
                'label' => 'Снять выделение',
            ],
        ],
    ],
    'sorting' => [
        'fields' => [
            'column' => [
                'label' => 'Сортировать по',
            ],
            'direction' => [
                'label' => 'Направление сортировки',
                'options' => [
                    'asc' => 'По возрастанию',
                    'desc' => 'По убыванию',
                ],
            ],
        ],
    ],
    'summary' => [
        'heading' => 'Итого',
        'subheadings' => [
            'all' => 'Все :label',
            'group' => ':group: :label',
            'page' => 'Эта страница',
        ],
        'summarizers' => [
            'average' => 'Среднее',
            'count' => 'Количество',
            'sum' => 'Сумма',
        ],
    ],
];
