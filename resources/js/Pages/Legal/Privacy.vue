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
            title="Политика конфиденциальности"
            description="Как Ksenia Homes обрабатывает персональные данные пользователей и заявок."
            :noindex="true"
        />

        <article class="mx-auto max-w-3xl space-y-8 text-sm leading-7 text-brand-muted">
            <header>
                <h1 class="text-3xl font-semibold text-brand">Политика конфиденциальности</h1>
                <p class="mt-3 text-brand-soft">
                    Версия {{ value('privacy_version', '1.0') }} · действует с {{ value('effective_date', '—') }}
                </p>
            </header>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">1. Кто обрабатывает данные</h2>
                <p>
                    Оператором персональных данных является {{ value('operator_name', siteName) }}.
                    Реквизиты оператора:
                    <template v-if="value('operator_inn', '')">ИНН {{ value('operator_inn') }}</template>
                    <template v-else>ИНН не указан</template>,
                    <template v-if="value('operator_ogrnip', '')">ОГРНИП {{ value('operator_ogrnip') }}, </template>
                    {{ value('operator_address', 'адрес не указан') }}.
                    Связаться можно по адресу {{ value('operator_email', 'email не указан') }}
                    <template v-if="value('operator_phone', '')">или по телефону {{ value('operator_phone') }}</template>.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">2. Какие данные мы обрабатываем</h2>
                <p>
                    При регистрации и отправке заявки риелтору мы обрабатываем имя, email, телефон, текст сообщения,
                    факт согласия с политикой и технические данные запроса. Пароль хранится только в хэшированном виде.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">3. Зачем мы используем данные</h2>
                <ul class="list-disc space-y-2 pl-6">
                    <li>создание и обслуживание аккаунта;</li>
                    <li>обработка заявки и связь с вами по поводу подбора недвижимости;</li>
                    <li>исполнение требований законодательства и защита сайта.</li>
                </ul>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">4. Передача данных</h2>
                <p>
                    Данные доступны только уполномоченным сотрудникам оператора. Передача третьим лицам возможна только
                    в случаях, прямо предусмотренных законодательством, либо по вашему согласию.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">5. Ваши права</h2>
                <p>
                    Вы можете запросить информацию об обрабатываемых данных, уточнить или удалить их, отозвать согласие,
                    а также обратиться к оператору по адресу {{ value('operator_email', 'email не указан') }}.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-brand">6. Cookie</h2>
                <p>
                    Необходимые cookie обеспечивают работу сайта и сохраняют ваше решение по cookie. Подробнее — в
                    <Link :href="route('cookies')" class="text-brand underline">политике cookie</Link>.
                </p>
            </section>
        </article>
    </GuestLayout>
</template>
