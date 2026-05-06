<?php

namespace App\Filament\Pages;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Filament\Forms\Get;

class EditHomeTexts extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    
    protected static string $view = 'filament.pages.edit-home-texts';
    
    protected static ?string $navigationLabel = 'Тексты';
    
    protected static ?string $title = 'Редактирование текстов страниц';
    
    protected static ?string $navigationGroup = 'Контент';
    
    public ?array $data = [];
    
    public function mount(): void
    {
        $this->form->fill([
            'page' => 'home',
            ...$this->getSettings('home')
        ]);
    }
    
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Страница')
                    ->schema([
                        Forms\Components\Select::make('page')
                            ->label('Выберите страницу')
                            ->options([
                                'home' => 'Главная',
                                'about' => 'О нас',
                                'contacts' => 'Контакты',
                                'faq' => 'FAQ',
                                'seo' => 'SEO-текст',
                                'order' => 'Оформление заказа',
                                'delivery' => 'Доставка',
                                'designers' => 'Дизайнерам',
                                'repair' => 'Реставрация',
                                'oferta_prodazha' => 'Оферта продажа',
                                'oferta_remont' => 'Оферта ремонт',
                            ])
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                $settings = $this->getSettings($state);
                                foreach ($settings as $key => $value) {
                                    $set($key, $value);
                                }
                            })
                            ->required(),
                    ]),
                
                Forms\Components\Section::make('Тексты')
                    ->schema(fn (Get $get): array => match ($get('page')) {
                        'home' => $this->getHomeFields(),
                        'about' => $this->getAboutFields(),
                        'contacts' => $this->getContactsFields(),
                        'faq' => $this->getFaqFields(),
                        'seo' => $this->getSeoFields(),
                        'order' => $this->getOrderFields(),
                        'delivery' => $this->getDeliveryFields(),
                        'designers' => $this->getDesignersFields(),
                        'repair' => $this->getRepairFields(),
                        'oferta_prodazha' => $this->getOfertaProdazhaFields(),
                        'oferta_remont' => $this->getOfertaRemontFields(),
                        default => [],
                    }),
            ])
            ->statePath('data');
    }
    
    protected function getHomeFields(): array
    {
        return [
            Forms\Components\TextInput::make('hero_title')
                ->label('Заголовок Hero')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('hero_text_left')
                ->label('Текст Hero (слева)')
                ->rows(4),
            
            Forms\Components\Textarea::make('hero_text_right')
                ->label('Текст Hero (справа)')
                ->rows(4),
            
            Forms\Components\TextInput::make('antique_title')
                ->label('Заголовок секции "Магазин"')
                ->maxLength(255),
            
            Forms\Components\RichEditor::make('antique_text')
                ->label('Текст секции "Магазин"')
                ->toolbarButtons(['bold', 'italic', 'link']),
        ];
    }
    
    protected function getAboutFields(): array
    {
        return [
            Forms\Components\TextInput::make('about_title')
                ->label('Заголовок страницы')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('about_text_1')
                ->label('Текст 1')
                ->rows(4),
            
            Forms\Components\Textarea::make('about_text_2')
                ->label('Текст 2')
                ->rows(4),
            
            Forms\Components\Textarea::make('about_text_3')
                ->label('Текст 3')
                ->rows(4),
            
            Forms\Components\TextInput::make('about_requisites_title')
                ->label('Заголовок реквизитов')
                ->maxLength(255),
            
            Forms\Components\RichEditor::make('about_requisites_text')
                ->label('Текст реквизитов')
                ->toolbarButtons(['bold', 'italic', 'link']),
            
            Forms\Components\TextInput::make('about_payment_title')
                ->label('Заголовок способов оплаты')
                ->maxLength(255),
            
            Forms\Components\TextInput::make('about_payment_1')
                ->label('Способ оплаты 1')
                ->maxLength(255),
            
            Forms\Components\TextInput::make('about_payment_2')
                ->label('Способ оплаты 2')
                ->maxLength(255),
            
            Forms\Components\TextInput::make('about_payment_3')
                ->label('Способ оплаты 3')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('about_payment_note')
                ->label('Примечание к оплате')
                ->rows(2),
        ];
    }
    
    protected function getContactsFields(): array
    {
        return [
            Forms\Components\TextInput::make('contacts_title')
                ->label('Заголовок страницы')
                ->maxLength(255),
            
            Forms\Components\TextInput::make('contacts_address_title')
                ->label('Заголовок адреса')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('contacts_address_text')
                ->label('Юридический адрес')
                ->rows(3),
            
            Forms\Components\Textarea::make('contacts_managers_text')
                ->label('Текст о менеджерах')
                ->rows(2),
            
            Forms\Components\TextInput::make('contacts_social_title')
                ->label('Заголовок соцсетей')
                ->maxLength(255),
        ];
    }
    
    protected function getFaqFields(): array
    {
        return [
            Forms\Components\TextInput::make('faq_title')
                ->label('Заголовок FAQ')
                ->maxLength(255),
            
            Forms\Components\TextInput::make('faq_question_1')
                ->label('Вопрос 1')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('faq_answer_1')
                ->label('Ответ 1')
                ->rows(3),
            
            Forms\Components\TextInput::make('faq_question_2')
                ->label('Вопрос 2')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('faq_answer_2')
                ->label('Ответ 2')
                ->rows(3),
            
            Forms\Components\TextInput::make('faq_question_3')
                ->label('Вопрос 3')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('faq_answer_3')
                ->label('Ответ 3')
                ->rows(3),
        ];
    }
    
    protected function getSeoFields(): array
    {
        return [
            Forms\Components\TextInput::make('seo_title')
                ->label('Заголовок')
                ->maxLength(255),
            
            Forms\Components\RichEditor::make('seo_text')
                ->label('Текст')
                ->toolbarButtons(['bold', 'italic', 'link']),
        ];
    }
    
    protected function getOrderFields(): array
    {
        return [
            Forms\Components\TextInput::make('order_title')
                ->label('Заголовок страницы')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('order_description')
                ->label('Описание')
                ->rows(3),
            
            Forms\Components\Textarea::make('order_method_1')
                ->label('Способ 1 (через форму)')
                ->rows(4),
            
            Forms\Components\Textarea::make('order_method_2')
                ->label('Способ 2 (по телефону)')
                ->rows(3),
            
            Forms\Components\Textarea::make('order_method_3')
                ->label('Способ 3 (Telegram/WhatsApp)')
                ->rows(3),
            
            Forms\Components\Textarea::make('order_method_4')
                ->label('Способ 4 (по email)')
                ->rows(3),
            
            Forms\Components\Textarea::make('order_managers_text')
                ->label('Текст о менеджерах')
                ->rows(2),
            
            Forms\Components\TextInput::make('order_payment_title')
                ->label('Заголовок способов оплаты')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('order_payment_1')
                ->label('Способ оплаты 1 (безналичный)')
                ->rows(3),
            
            Forms\Components\Textarea::make('order_payment_2')
                ->label('Способ оплаты 2 (на карту)')
                ->rows(3),
            
            Forms\Components\Textarea::make('order_payment_note')
                ->label('Примечание о предоплате')
                ->rows(2),
        ];
    }
    
    protected function getDeliveryFields(): array
    {
        return [
            Forms\Components\TextInput::make('delivery_title')
                ->label('Заголовок страницы')
                ->maxLength(255),
            
            Forms\Components\TextInput::make('delivery_subtitle')
                ->label('Подзаголовок')
                ->maxLength(255),
            
            Forms\Components\TextInput::make('delivery_order_title')
                ->label('Заголовок порядка доставки')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('delivery_order_1')
                ->label('Пункт 1 (доставка из Европы)')
                ->rows(4),
            
            Forms\Components\Textarea::make('delivery_order_2')
                ->label('Пункт 2 (доставка в регионы)')
                ->rows(4),
            
            Forms\Components\Textarea::make('delivery_order_3')
                ->label('Пункт 3 (доставка по Москве)')
                ->rows(4),
            
            Forms\Components\TextInput::make('delivery_note_title')
                ->label('Заголовок примечания')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('delivery_note_1')
                ->label('Примечание 1')
                ->rows(2),
            
            Forms\Components\Textarea::make('delivery_note_2')
                ->label('Примечание 2')
                ->rows(2),
            
            Forms\Components\Textarea::make('delivery_note_3')
                ->label('Примечание 3')
                ->rows(2),
            
            Forms\Components\Textarea::make('delivery_note_4')
                ->label('Примечание 4')
                ->rows(2),
            
            Forms\Components\Textarea::make('delivery_note_5')
                ->label('Примечание 5')
                ->rows(2),
        ];
    }
    
    protected function getDesignersFields(): array
    {
        return [
            Forms\Components\TextInput::make('designers_title')
                ->label('Заголовок страницы')
                ->maxLength(255),
            
            Forms\Components\Textarea::make('designers_text_1')
                ->label('Текст 1 (приглашение к сотрудничеству)')
                ->rows(4),
            
            Forms\Components\Textarea::make('designers_text_2')
                ->label('Текст 2 (работа с дизайнерами)')
                ->rows(4),
            
            Forms\Components\Textarea::make('designers_text_3')
                ->label('Текст 3 (контакты)')
                ->rows(3),
        ];
    }
    
    protected function getRepairFields(): array
    {
        return [
            Forms\Components\TextInput::make('repair_title')
                ->label('Заголовок страницы')
                ->maxLength(255),
            
            Forms\Components\RichEditor::make('repair_text')
                ->label('Основной текст')
                ->toolbarButtons(['bold', 'italic', 'link']),
            
            Forms\Components\TextInput::make('repair_examples_title')
                ->label('Заголовок примеров работ')
                ->maxLength(255),
        ];
    }
    
    protected function getOfertaProdazhaFields(): array
    {
        return [
            Forms\Components\RichEditor::make('oferta_prodazha_content')
                ->label('Текст оферты продажи')
                ->toolbarButtons([
                    'bold', 'italic', 'underline',
                    'link', 'bulletList', 'orderedList',
                    'h2', 'h3', 'undo', 'redo',
                ])
                ->hint('Отображается на странице /ofertaprodazha'),
        ];
    }

    protected function getOfertaRemontFields(): array
    {
        return [
            Forms\Components\RichEditor::make('oferta_remont_content')
                ->label('Текст оферты ремонта')
                ->toolbarButtons([
                    'bold', 'italic', 'underline',
                    'link', 'bulletList', 'orderedList',
                    'h2', 'h3', 'undo', 'redo',
                ])
                ->hint('Отображается на странице /ofertaremont'),
        ];
    }

    protected function getSettings(string $page): array
    {
        $keys = match ($page) {
            'home' => ['hero_title', 'hero_text_left', 'hero_text_right', 'antique_title', 'antique_text'],
            'about' => ['about_title', 'about_text_1', 'about_text_2', 'about_text_3', 'about_requisites_title', 'about_requisites_text', 'about_payment_title', 'about_payment_1', 'about_payment_2', 'about_payment_3', 'about_payment_note'],
            'contacts' => ['contacts_title', 'contacts_address_title', 'contacts_address_text', 'contacts_managers_text', 'contacts_social_title'],
            'faq' => ['faq_title', 'faq_question_1', 'faq_answer_1', 'faq_question_2', 'faq_answer_2', 'faq_question_3', 'faq_answer_3'],
            'seo' => ['seo_title', 'seo_text'],
            'order' => ['order_title', 'order_description', 'order_method_1', 'order_method_2', 'order_method_3', 'order_method_4', 'order_managers_text', 'order_payment_title', 'order_payment_1', 'order_payment_2', 'order_payment_note'],
            'delivery' => ['delivery_title', 'delivery_subtitle', 'delivery_order_title', 'delivery_order_1', 'delivery_order_2', 'delivery_order_3', 'delivery_note_title', 'delivery_note_1', 'delivery_note_2', 'delivery_note_3', 'delivery_note_4', 'delivery_note_5'],
            'designers' => ['designers_title', 'designers_text_1', 'designers_text_2', 'designers_text_3'],
            'repair' => ['repair_title', 'repair_text', 'repair_examples_title'],
            'oferta_prodazha' => ['oferta_prodazha_content'],
            'oferta_remont' => ['oferta_remont_content'],
            default => [],
        };
        
        $settings = DB::connection('production')
            ->table('settings')
            ->whereIn('slug', $keys)
            ->pluck('value', 'slug')
            ->toArray();
        
        return match ($page) {
            'home' => [
                'hero_title' => $settings['hero_title'] ?? 'Антикварная мебель в Москве',
                'hero_text_left' => $settings['hero_text_left'] ?? 'Ателье мебели "Woodstream" начало свою деятельность в 2004 году с производства эксклюзивной, качественной мебели ручной работы из натуральной древесины для частных клиентов.',
                'hero_text_right' => $settings['hero_text_right'] ?? 'Наша студия мебели - это продажа винтажной и антикварной мебели и предметов интерьера (часов, картин, изделий из бронзы и фарфора, люстр) из Европы (Бельгия, Голландия, Франция, Англия, Португалия, Италия).',
                'antique_title' => $settings['antique_title'] ?? 'Магазин антикварной старинной мебели - Вудстрим',
                'antique_text' => $settings['antique_text'] ?? 'ВУДСТРИМ — это большой склад старинной мебели в Москве. <br> <br> Каждую неделю мы привозим из Европы 100+ единиц мебели. Публикуем на нашем сайте, в телеграм канале и инстаграм. <br> <br> Регистрируйтесь на нашем сайте. <br> <br> Пишите нашим менеджерам в Whatsapp и Директ, и узнавайте о новинках первыми.',
            ],
            'about' => [
                'about_title' => $settings['about_title'] ?? 'Добро пожаловать в мир старины с ВУДСТРИМ!',
                'about_text_1' => $settings['about_text_1'] ?? 'Мы специализируемся на винтажной мебели из Европы 19-20 века и предметов интерьера. На нашем огромном складе в Москве представлено более 10 000 единиц различной старинной мебели, среди которых вы обязательно найдете то, что подходит именно для вашего интерьера.',
                'about_text_2' => $settings['about_text_2'] ?? 'Наши опытные менеджеры всегда готовы помочь с подбором эксклюзивных и редких предметов интерьера, отправить фото и видео по вашему запросу. А на нашем сайте вы найдете огромный каталог, который постоянно обновляется новыми поступлениями старинной мебели в наличии в Москве.',
                'about_text_3' => $settings['about_text_3'] ?? 'Погрузитесь в атмосферу прошлого и добавьте неповторимый шарм вашему интерьеру с помощью ВУДСТРИМ!',
                'about_requisites_title' => $settings['about_requisites_title'] ?? 'Наши реквизиты:',
                'about_requisites_text' => $settings['about_requisites_text'] ?? 'Название: ОБЩЕСТВО С ОГРАНИЧЕННОЙ ОТВЕТСТВЕННОСТЬЮ "ВУДСТРИМ" <br> ИНН: 6382067679',
                'about_payment_title' => $settings['about_payment_title'] ?? 'Способы оплаты:',
                'about_payment_1' => $settings['about_payment_1'] ?? 'Безналичный рассчет',
                'about_payment_2' => $settings['about_payment_2'] ?? 'Карта',
                'about_payment_3' => $settings['about_payment_3'] ?? 'Наличные',
                'about_payment_note' => $settings['about_payment_note'] ?? 'Свяжитесь с менеджерами для уточнения деталей платежа',
            ],
            'contacts' => [
                'contacts_title' => $settings['contacts_title'] ?? 'Контакты',
                'contacts_address_title' => $settings['contacts_address_title'] ?? 'Адрес',
                'contacts_address_text' => $settings['contacts_address_text'] ?? '445143, Россия, Самарская обл., Ставропольский м.р-н, Подстепки с.п., Подстепки с., Лазурный пер., д. 5, кв. 15',
                'contacts_managers_text' => $settings['contacts_managers_text'] ?? 'Наши менеджеры всегда на связи и ответят на все вопросы',
                'contacts_social_title' => $settings['contacts_social_title'] ?? 'Соцсети:',
            ],
            'faq' => [
                'faq_title' => $settings['faq_title'] ?? 'Часто задаваемые вопросы',
                'faq_question_1' => $settings['faq_question_1'] ?? 'Можно ли посмотреть предмет вживую?',
                'faq_answer_1' => $settings['faq_answer_1'] ?? 'Да, склад в Москве. Согласуем показ и подготовим предмет к осмотру.',
                'faq_question_2' => $settings['faq_question_2'] ?? 'Делаете реставрацию?',
                'faq_answer_2' => $settings['faq_answer_2'] ?? 'Нужен уход за предметом? Передадим его доверенным реставраторам: укрепят конструкцию, освежат покрытие, сохранят характер вещи.',
                'faq_question_3' => $settings['faq_question_3'] ?? 'Как часто появляются новинки?',
                'faq_answer_3' => $settings['faq_answer_3'] ?? 'Привозим каждую неделю 100+ позиций и публикуем их в каталоге и соцсетях.',
            ],
            'seo' => [
                'seo_title' => $settings['seo_title'] ?? 'Антикварная мебель: гостиные, столовые, кабинеты, спальни — в Москве',
                'seo_text' => $settings['seo_text'] ?? 'Антикварные гостиные, столовые, кабинеты, спальни. <br> <br> Если вы поклонник винтажного стиля в интерьере, то создать такую изысканную обстановку у себя дома или в заведении не составит труда. Ведь в нашем магазине есть комплекты и предметы мебели, чтобы оборудовать настоящие комнаты и любые пространства. Винтажная мебель придаст эксклюзивности обстановке, подчеркнет вкус владельца и станет его поводом для гордости.',
            ],
            'order' => [
                'order_title' => $settings['order_title'] ?? 'Как сделать заказ?',
                'order_description' => $settings['order_description'] ?? 'Сделать заказ или получить информацию можно следующими способами:',
                'order_method_1' => $settings['order_method_1'] ?? '1. Выбираете товар, который Вас заинтересовал. Заполняете небольшую форму для обратной связи: имя и email обязательно. Нажимаете кнопку заказать - и ждете ответа от нашешего менеджера на почтовый ящик. Если при заполнении формы был указан телефон, то менеджер перезвонит.',
                'order_method_2' => $settings['order_method_2'] ?? '2. Позвоните на наш бесплатный номер и задайте интересующие вопросы нашему менеджеру.',
                'order_method_3' => $settings['order_method_3'] ?? '3. Напишите нашему менеджеру в Telegram или WhatsApp.',
                'order_method_4' => $settings['order_method_4'] ?? '4. Напишите нам на почтовый ящик: info@woodstream.online',
                'order_managers_text' => $settings['order_managers_text'] ?? 'Наши менеджеры всегда на связи и ответят на все вопросы',
                'order_payment_title' => $settings['order_payment_title'] ?? 'Как оплатить заказ:',
                'order_payment_1' => $settings['order_payment_1'] ?? '1. Безналичный платеж. Оплата может быть произведена безналичным переводом на расчетный счет компании.',
                'order_payment_2' => $settings['order_payment_2'] ?? '2. На карту банка. Средства можно перевести на карту любого банка для оплаты заказа.',
                'order_payment_note' => $settings['order_payment_note'] ?? 'Предоплата заказа антикварной и винтажной мебели 100%',
            ],
            'delivery' => [
                'delivery_title' => $settings['delivery_title'] ?? 'Доставка',
                'delivery_subtitle' => $settings['delivery_subtitle'] ?? 'Доставка винтажной б/у мебели из Европы',
                'delivery_order_title' => $settings['delivery_order_title'] ?? 'Порядок доставки старинной мебели из Европы следующий:',
                'delivery_order_1' => $settings['delivery_order_1'] ?? '1. Из Европы мебель доставляется в Москву нашим транспортом в течение 20-60 рабочих дней с момента оплаты, доставка входит в стоимость товара. Вы можете забрать товар с нашего склада в Москве.',
                'delivery_order_2' => $settings['delivery_order_2'] ?? '2. Доставка из Москвы в регионы и города РФ и ближнего зарубежья осуществляется надежными транспортными компаниями. Оплачивается доставка покупателем по тарифам транспортной компании и в стоимость товара не входит.',
                'delivery_order_3' => $settings['delivery_order_3'] ?? '3. Доставка по Москве в стоимость товара не входит. Так же вы можете сами забрать мебель с нашего склада в Москве.',
                'delivery_note_title' => $settings['delivery_note_title'] ?? 'Примечание: доставка по России',
                'delivery_note_1' => $settings['delivery_note_1'] ?? 'Доставка мебели в регионы осуществляется транспортными компаниями.',
                'delivery_note_2' => $settings['delivery_note_2'] ?? 'Стоимость и сроки доставки зависят от веса, объема груза и удаленности населенного пункта.',
                'delivery_note_3' => $settings['delivery_note_3'] ?? 'По Вашему желанию менеджер произведет расчет стоимости доставки.',
                'delivery_note_4' => $settings['delivery_note_4'] ?? 'Отгрузка товаров производится только после полной оплаты.',
                'delivery_note_5' => $settings['delivery_note_5'] ?? 'В целях обеспечения сохранности при перевозке мебель подлежит обязательной жесткой упаковке (обрешетке).',
            ],
            'designers' => [
                'designers_title' => $settings['designers_title'] ?? 'Дизайнерам',
                'designers_text_1' => $settings['designers_text_1'] ?? 'Ателье мебели "Woodstream" приглашает к взаимовыгодному сотрудничеству дизайнеров и архитекторов на индивидуальных условиях.',
                'designers_text_2' => $settings['designers_text_2'] ?? 'Работаем с дизайнерами по всем городам России: доставляем, монтируем, оказываем гарантийное и пост-гарантийное обслуживание.',
                'designers_text_3' => $settings['designers_text_3'] ?? 'Напишите нам info@woodstream.online указав, что вы Дизайнер и мы с Вами свяжемся, или позвоните по телефонам:',
            ],
            'repair' => [
                'repair_title' => $settings['repair_title'] ?? 'Реставрация и ремонт мебели',
                'repair_text' => $settings['repair_text'] ?? 'С течением времени любая, даже самая прочная и надежная мебель ветшает. С первоначальными изменениями можно бороться и самостоятельно, но когда древесина начинает рассыпаться в труху, ткань обивки безнадежно истирается, а проржавевшие пружины делают сидение не самым комфортным, приходит время обратиться к профессионалам. На сегодняшний день выполнение ремонта и реставрации мебели является не просто отдельной профессией, но и настоящим искусством, которое требует серьезного подхода, знаний во многих областях и опыта. Только настоящий профессионал сможет подарить мебели новую жизнь.',
                'repair_examples_title' => $settings['repair_examples_title'] ?? 'Примеры работ',
            ],
            'oferta_prodazha' => [
                'oferta_prodazha_content' => $settings['oferta_prodazha_content'] ?? '',
            ],
            'oferta_remont' => [
                'oferta_remont_content' => $settings['oferta_remont_content'] ?? '',
            ],
            default => [],
        };
    }
    
    protected function getFormActions(): array
    {
        return [
            Forms\Components\Actions\Action::make('save')
                ->label('Сохранить')
                ->submit('save'),
        ];
    }
    
    public function save(): void
    {
        $data = $this->form->getState();
        $page = $data['page'];
        unset($data['page']);
        
        foreach ($data as $key => $value) {
            if ($value !== null) {
                DB::connection('production')
                    ->table('settings')
                    ->updateOrInsert(
                        ['slug' => $key],
                        [
                            'name' => ucfirst(str_replace('_', ' ', $key)),
                            'value' => $value,
                            'updated_at' => now(),
                        ]
                    );
            }
        }
        
        Notification::make()
            ->success()
            ->title('Сохранено')
            ->body('Тексты успешно обновлены')
            ->send();
    }
}
