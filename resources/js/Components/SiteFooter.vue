<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import SiteBrand from '@/Components/SiteBrand.vue';
import CookieBanner from '@/Components/CookieBanner.vue';
import { openCookieSettings } from '@/cookieConsent.js';

defineProps({
    showCookieBanner: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const currentYear = new Date().getFullYear();
const legal = computed(() => page.props.legal ?? {});
const siteName = computed(() => page.props.seo?.siteName || 'Ksenia Homes');
const isHome = computed(() => page.url.split('?')[0].split('#')[0] === '/');
const homeHref = (hash) => (isHome.value ? hash : `${route('home')}${hash}`);
</script>

<template>
    <footer class="site-footer border-t border-brand-line bg-brand-sand">
        <div class="site-container py-12">
            <div class="flex flex-col justify-between gap-10 md:flex-row">
                <div class="max-w-sm">
                    <SiteBrand variant="dark" />
                    <p class="mt-4 text-sm leading-7 text-brand-muted">
                        Помогаем найти жильё, которое подходит по цене, месту и образу жизни.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-12 sm:grid-cols-4">
                    <div>
                        <p class="text-sm font-semibold text-brand">Навигация</p>
                        <div class="mt-4 space-y-3 text-sm text-brand-muted">
                            <component :is="isHome ? 'a' : Link" :href="isHome ? '#top' : route('home')" class="block transition hover:text-brand">Главная</component>
                            <Link :href="route('catalog.index')" class="block transition hover:text-brand">Каталог</Link>
                            <component :is="isHome ? 'a' : Link" :href="homeHref('#how')" class="block transition hover:text-brand">Как это работает</component>
                            <component :is="isHome ? 'a' : Link" :href="homeHref('#cities')" class="block transition hover:text-brand">Города</component>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-brand">Объекты</p>
                        <div class="mt-4 space-y-3 text-sm text-brand-muted">
                            <Link :href="`${route('catalog.index')}?type=Квартира`" class="block transition hover:text-brand">Квартиры</Link>
                            <Link :href="`${route('catalog.index')}?type=Дом`" class="block transition hover:text-brand">Дома</Link>
                            <Link :href="`${route('catalog.index')}?type=Земельный участок`" class="block transition hover:text-brand">Земельные участки</Link>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-brand">Аккаунт</p>
                        <div class="mt-4 space-y-3 text-sm text-brand-muted">
                            <Link v-if="$page.props.auth?.user" :href="route('dashboard')" class="block transition hover:text-brand">Кабинет</Link>
                            <Link v-else :href="route('login')" class="block transition hover:text-brand">Войти</Link>
                            <Link v-if="!$page.props.auth?.user" :href="route('register')" class="block transition hover:text-brand">Регистрация</Link>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-brand">Право</p>
                        <div class="mt-4 space-y-3 text-sm text-brand-muted">
                            <Link :href="route('privacy')" class="block transition hover:text-brand">Политика конфиденциальности</Link>
                            <Link :href="route('cookies')" class="block transition hover:text-brand">Политика cookie</Link>
                            <button
                                type="button"
                                class="block text-left transition hover:text-brand"
                                @click="openCookieSettings"
                            >
                                Изменить cookie-решение
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-10 flex flex-col gap-3 border-t border-brand-line pt-6 text-sm text-brand-soft md:flex-row md:items-start md:justify-between">
                <p>© {{ currentYear }} {{ siteName }}. Все права защищены.</p>
                <address class="not-italic text-xs leading-6 text-brand-muted md:text-right">
                    <span class="block">
                        {{ legal.operator_name || siteName }}<template v-if="legal.operator_inn">, ИНН {{ legal.operator_inn }}</template><template v-if="legal.operator_ogrnip">, ОГРНИП {{ legal.operator_ogrnip }}</template>
                    </span>
                    <span v-if="legal.operator_email" class="block">
                        email: <a :href="`mailto:${legal.operator_email}`" class="transition hover:text-brand">{{ legal.operator_email }}</a>
                    </span>
                </address>
            </div>
        </div>
        <CookieBanner v-if="showCookieBanner" />
    </footer>
</template>
