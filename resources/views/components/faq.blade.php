@php
$faqItems = [
    [
        'question' => setting('faq_question_1', 'Можно ли посмотреть предмет вживую?'),
        'answer' => setting('faq_answer_1', 'Да, склад в Москве. Согласуем показ и подготовим предмет к осмотру.')
    ],
    [
        'question' => setting('faq_question_2', 'Делаете реставрацию?'),
        'answer' => setting('faq_answer_2', 'Нужен уход за предметом? Передадим его доверенным реставраторам: укрепят конструкцию, освежат покрытие, сохранят характер вещи.')
    ],
    [
        'question' => setting('faq_question_3', 'Как часто появляются новинки?'),
        'answer' => setting('faq_answer_3', 'Привозим каждую неделю 100+ позиций и публикуем их в каталоге и соцсетях.')
    ]
];
@endphp

<style>
.faq {
    padding: 80px 0;
    background-color: var(--color-white);
}
@media (max-width: 1190px) {
    .faq {
        padding: 50px 0;
    }
}
.faq__heading {
    font-size: 32px;
    font-weight: 400;
    line-height: 120%;
    margin-bottom: 40px;
    color: var(--color-text);
    text-align: center;
}
@media (max-width: 1190px) {
    .faq__heading {
        font-size: 20px;
        margin-bottom: 30px;
    }
}
.accordion {
    max-width: 800px;
    margin: 0 auto;
}
.accordion__item {
    border-bottom: 1px solid #E8E8E8;
    transition: all 0.3s ease;
}
body.dark .accordion__item {
    border-bottom-color: #4D5965;
}
.accordion__item:last-child {
    border-bottom: none;
}
.accordion__header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px 0;
    cursor: pointer;
    gap: 20px;
    transition: all 0.2s ease;
}
@media (max-width: 1190px) {
    .accordion__header {
        padding: 20px 0;
    }
}
.accordion__header:hover {
    opacity: 0.8;
}
.accordion__title {
    font-size: 22px;
    font-weight: 500;
    line-height: 120%;
    color: var(--color-text);
    margin: 0;
    flex: 1;
}
@media (max-width: 1190px) {
    .accordion__title {
        font-size: 18px;
    }
}
.accordion__arrow {
    flex-shrink: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.3s ease;
}
.accordion__arrow img {
    width: 100%;
    height: 100%;
}
body.dark .accordion__arrow img {
    content: url(../images/icons/bg-dark-arrow-down.svg);
}
.accordion__item--active .accordion__arrow {
    transform: rotate(180deg);
}
.accordion__body {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease;
}
.accordion__item--active .accordion__body {
    max-height: 500px;
}
.accordion__content {
    padding: 0 0 24px 0;
    font-size: 17px;
    font-weight: 400;
    line-height: 150%;
    color: var(--color-muted);
}
@media (max-width: 1190px) {
    .accordion__content {
        font-size: 14px;
        padding-bottom: 20px;
    }
}
body.dark .accordion__content {
    color: #CDD1D7;
}
</style>

<section class="faq">
    <div class="container">
        <h2 class="faq__heading">{{ setting('faq_title', 'Часто задаваемые вопросы') }}</h2>
        <x-accordion :items="$faqItems" />
    </div>
</section>
