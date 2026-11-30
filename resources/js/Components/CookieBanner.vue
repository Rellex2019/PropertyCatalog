<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { onOpenCookieSettings, readCookieConsent, setCookieConsent } from '@/cookieConsent.js';

const visible = ref(false);
let stopListening = () => {};

onMounted(() => {
    visible.value = readCookieConsent() === 'unknown';
    stopListening = onOpenCookieSettings(() => {
        visible.value = true;
    });
});

onBeforeUnmount(() => {
    stopListening();
});

const choose = (value) => {
    setCookieConsent(value);
    visible.value = false;
};
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-4 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-4 opacity-0"
    >
        <div
            v-if="visible"
            class="fixed inset-x-0 bottom-0 z-50 border-t border-line bg-surface-card/95 shadow-2xl backdrop-blur"
            role="dialog"
            aria-modal="false"
            aria-labelledby="cookie-banner-title"
        >
            <div class="site-container flex flex-col gap-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="max-w-3xl">
                    <h2 id="cookie-banner-title" class="text-base font-semibold text-content">
                        Использование cookie
                    </h2>
                    <p class="mt-1 text-sm leading-6 text-content-muted">
                        Необходимые cookie нужны для работы сайта и сохраняют ваше решение по cookie. Подробности — в
                        <Link :href="route('cookies')" class="underline hover:text-content">политике cookie</Link>
                        и
                        <Link :href="route('privacy')" class="underline hover:text-content">политике конфиденциальности</Link>.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 sm:shrink-0">
                    <button
                        type="button"
                        class="rounded-xl border border-line bg-surface-card px-5 py-2.5 text-sm font-semibold text-content transition hover:bg-surface-subtle"
                        @click="choose('essential')"
                    >
                        Только необходимые
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-brand-gold px-5 py-2.5 text-sm font-semibold text-brand transition hover:bg-brand-gold-light"
                        @click="choose('all')"
                    >
                        Принять все
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>
