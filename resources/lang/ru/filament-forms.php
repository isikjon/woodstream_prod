<?php

return [
    'components' => [
        'actions' => [
            'star_rating' => [
                'label' => 'Рейтинг',
            ],
        ],
        'builder' => [
            'actions' => [
                'clone' => [
                    'label' => 'Копировать',
                ],
                'add' => [
                    'label' => 'Добавить в :label',
                    'modal' => [
                        'heading' => 'Добавить в :label',
                        'actions' => [
                            'add' => [
                                'label' => 'Добавить',
                            ],
                        ],
                    ],
                ],
                'add_between' => [
                    'label' => 'Вставить между блоками',
                    'modal' => [
                        'heading' => 'Добавить в :label',
                        'actions' => [
                            'add' => [
                                'label' => 'Добавить',
                            ],
                        ],
                    ],
                ],
                'delete' => [
                    'label' => 'Удалить',
                ],
                'reorder' => [
                    'label' => 'Переместить',
                ],
                'move_down' => [
                    'label' => 'Переместить вниз',
                ],
                'move_up' => [
                    'label' => 'Переместить вверх',
                ],
                'collapse' => [
                    'label' => 'Свернуть',
                ],
                'expand' => [
                    'label' => 'Развернуть',
                ],
                'collapse_all' => [
                    'label' => 'Свернуть все',
                ],
                'expand_all' => [
                    'label' => 'Развернуть все',
                ],
            ],
        ],
        'checkbox_list' => [
            'actions' => [
                'deselect_all' => [
                    'label' => 'Снять все',
                ],
                'select_all' => [
                    'label' => 'Выбрать все',
                ],
            ],
        ],
        'file_upload' => [
            'editor' => [
                'actions' => [
                    'cancel' => [
                        'label' => 'Отмена',
                    ],
                    'drag_crop' => [
                        'label' => 'Режим обрезки',
                    ],
                    'drag_move' => [
                        'label' => 'Режим перемещения',
                    ],
                    'flip_horizontal' => [
                        'label' => 'Отразить по горизонтали',
                    ],
                    'flip_vertical' => [
                        'label' => 'Отразить по вертикали',
                    ],
                    'move_down' => [
                        'label' => 'Переместить вниз',
                    ],
                    'move_left' => [
                        'label' => 'Переместить влево',
                    ],
                    'move_right' => [
                        'label' => 'Переместить вправо',
                    ],
                    'move_up' => [
                        'label' => 'Переместить вверх',
                    ],
                    'rotate_left' => [
                        'label' => 'Повернуть влево',
                    ],
                    'rotate_right' => [
                        'label' => 'Повернуть вправо',
                    ],
                    'save' => [
                        'label' => 'Сохранить',
                    ],
                    'zoom_100' => [
                        'label' => 'Масштаб 100%',
                    ],
                    'zoom_in' => [
                        'label' => 'Увеличить',
                    ],
                    'zoom_out' => [
                        'label' => 'Уменьшить',
                    ],
                ],
                'fields' => [
                    'height' => [
                        'label' => 'Высота',
                        'unit' => 'пикс',
                    ],
                    'rotation' => [
                        'label' => 'Поворот',
                        'unit' => 'град',
                    ],
                    'width' => [
                        'label' => 'Ширина',
                        'unit' => 'пикс',
                    ],
                    'x_position' => [
                        'label' => 'X',
                        'unit' => 'пикс',
                    ],
                    'y_position' => [
                        'label' => 'Y',
                        'unit' => 'пикс',
                    ],
                ],
                'aspect_ratios' => [
                    'label' => 'Пропорции',
                    'no_fixed' => [
                        'label' => 'Свободно',
                    ],
                ],
            ],
        ],
        'key_value' => [
            'actions' => [
                'add' => [
                    'label' => 'Добавить строку',
                ],
                'delete' => [
                    'label' => 'Удалить строку',
                ],
                'reorder' => [
                    'label' => 'Изменить порядок строки',
                ],
            ],
            'fields' => [
                'key' => [
                    'label' => 'Ключ',
                ],
                'value' => [
                    'label' => 'Значение',
                ],
            ],
        ],
        'markdown_editor' => [
            'toolbar_buttons' => [
                'attach_files' => 'Прикрепить файлы',
                'blockquote' => 'Цитата',
                'bold' => 'Жирный',
                'bullet_list' => 'Маркированный список',
                'code_block' => 'Блок кода',
                'heading' => 'Заголовок',
                'italic' => 'Курсив',
                'link' => 'Ссылка',
                'ordered_list' => 'Нумерованный список',
                'redo' => 'Повторить',
                'strike' => 'Зачёркнутый',
                'table' => 'Таблица',
                'undo' => 'Отменить',
            ],
        ],
        'repeater' => [
            'actions' => [
                'add' => [
                    'label' => 'Добавить в :label',
                ],
                'add_between' => [
                    'label' => 'Вставить между',
                ],
                'delete' => [
                    'label' => 'Удалить',
                ],
                'clone' => [
                    'label' => 'Копировать',
                ],
                'reorder' => [
                    'label' => 'Переместить',
                ],
                'move_down' => [
                    'label' => 'Переместить вниз',
                ],
                'move_up' => [
                    'label' => 'Переместить вверх',
                ],
                'collapse' => [
                    'label' => 'Свернуть',
                ],
                'expand' => [
                    'label' => 'Развернуть',
                ],
                'collapse_all' => [
                    'label' => 'Свернуть все',
                ],
                'expand_all' => [
                    'label' => 'Развернуть все',
                ],
            ],
        ],
        'rich_editor' => [
            'toolbar_buttons' => [
                'attach_files' => 'Прикрепить файлы',
                'blockquote' => 'Цитата',
                'bold' => 'Жирный',
                'bullet_list' => 'Маркированный список',
                'code_block' => 'Блок кода',
                'h1' => 'Заголовок',
                'h2' => 'Заголовок 2',
                'h3' => 'Заголовок 3',
                'italic' => 'Курсив',
                'link' => 'Ссылка',
                'ordered_list' => 'Нумерованный список',
                'redo' => 'Повторить',
                'strike' => 'Зачёркнутый',
                'underline' => 'Подчёркнутый',
                'undo' => 'Отменить',
            ],
        ],
        'select' => [
            'actions' => [
                'create_option' => [
                    'label' => 'Создать',
                    'modal' => [
                        'heading' => 'Создать',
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
                'edit_option' => [
                    'label' => 'Редактировать',
                    'modal' => [
                        'heading' => 'Редактировать',
                        'actions' => [
                            'save' => [
                                'label' => 'Сохранить',
                            ],
                        ],
                    ],
                ],
            ],
            'boolean' => [
                'true' => 'Да',
                'false' => 'Нет',
            ],
            'loading_message' => 'Загрузка...',
            'max_items_message' => 'Можно выбрать только :count.',
            'no_search_results_message' => 'Ничего не найдено.',
            'placeholder' => 'Выберите значение',
            'searching_message' => 'Поиск...',
            'search_prompt' => 'Начните вводить для поиска...',
        ],
        'tags_input' => [
            'placeholder' => 'Новый тег',
        ],
        'text_input' => [
            'actions' => [
                'set_color' => [
                    'label' => 'Выбрать цвет',
                ],
            ],
        ],
        'toggle_buttons' => [
            'boolean' => [
                'true' => 'Да',
                'false' => 'Нет',
            ],
        ],
        'wizard' => [
            'actions' => [
                'previous_step' => [
                    'label' => 'Назад',
                ],
                'next_step' => [
                    'label' => 'Далее',
                ],
            ],
        ],
    ],
];
