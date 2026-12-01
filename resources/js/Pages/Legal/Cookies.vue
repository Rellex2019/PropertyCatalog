<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import SeoHead from '@/Components/SeoHead.vue';

const page = usePage();
const legal = computed(() => page.props.legal ?? {});
const siteName = computed(() => page.props.seo?.siteName || 'Ksenia Homes');
const value = (key, fallback) => legal.value[key] || fallback;
</script>

<template>
    <GuestLayout>
        <SeoHead
            title="Политика cookie"
            description="Какие cookie и данные браузера использует Ksenia Homes и как изменить согласие."
            :noindex="true"
        />

        <article class="mx-auto max-w-3xl space-y-8 text-sm leading-7 text-brand-muted">
            <header>
                <h1 class="text-3xl font-semibold text-brand">Политика cookie</h1>
                <p class="mt-3 text-brand-soft">
                    Версия {{ value('cookies_version', '1.0') }} · действует с {{ value('effective_date', '—') }}
                </p>
            </header>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">1. Необходимые cookie</h2>
                <p>
                    Сайт использует технические cookie для работы сессии, защиты от подделки запросов и сохранения
                    выбранного решения о cookie. Эти cookie не используются для рекламы и не передаются сторонним сервисам
                    аналитики.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">2. Настройки оформления</h2>
                <p>
                    Выбранная тема оформления сохраняется в localStorage браузера как настройка интерфейса и не используется
                    для рекламы или профилирования.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">3. Как изменить решение</h2>
                <p>
                    Вы можете открыть настройки повторно через ссылку «Изменить cookie-решение» в подвале сайта и выбрать
                    другой вариант. Также настройки браузера позволяют удалить cookie и данные localStorage для сайта.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">4. Связь с оператором</h2>
                <p>
                    Вопросы по обработке данных можно направить по адресу
                    {{ value('operator_email', 'email не указан') }}. Дополнительные сведения приведены в
                    <Link :href="route('privacy')" class="text-brand underline">политике конфиденциальности</Link>.
                </p>
            </section>
        </article>
    </GuestLayout>
</template>
