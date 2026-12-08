<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    property: {
        type: Object,
        required: true,
    },
    wide: {
        type: Boolean,
        default: false,
    },
});

const formatPrice = (price) => new Intl.NumberFormat('ru-RU').format(price);
</script>

<template>
    <div :class="wide ? 'site-card glass-card site-card-hover overflow-hidden md:flex' : 'site-card glass-card site-card-hover overflow-hidden'">
        <Link
            :href="route('catalog.show', property.slug)"
            :class="wide ? 'flex w-full flex-col md:flex-row' : 'block'"
        >
            <div :class="wide ? 'relative h-56 w-full shrink-0 overflow-hidden bg-brand-sand/50 md:h-auto md:min-h-[15rem] md:w-2/5 lg:w-[38%]' : 'relative h-60 overflow-hidden bg-brand-sand/50'">
                <img :src="property.image || property.preview || property.thumbnail" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 h-full w-full scale-125 object-cover blur-2xl brightness-[0.92] saturate-150" loading="lazy" decoding="async" />
                <div class="absolute inset-0 z-[1] flex items-center justify-center">
                    <img
                        :src="property.image || property.preview || property.thumbnail"
                        :alt="`${property.title} - ${property.type}`"
                        class="block h-auto w-auto max-h-full max-w-full object-cover"
                        :style="{ objectPosition: property.image_settings?.object_position || '50% 50%', aspectRatio: (property.image_settings?.width || 4) + ' / ' + (property.image_settings?.height || 3) }"
                        loading="lazy"
                        decoding="async"
                    />
                </div>
                <span class="site-badge absolute left-4 top-4 z-20 bg-brand text-white">
                    {{ property.type }}
                </span>
                <span class="site-badge site-badge--neutral absolute right-4 top-4 z-20">
                    {{ property.status }}
                </span>
                <span
                    v-if="property.is_featured && !wide"
                    class="site-badge absolute bottom-4 left-4 z-20 bg-brand-gold text-brand"
                >
                    ★ Избранное
                </span>
            </div>

            <div :class="wide ? 'flex flex-1 flex-col p-5 sm:p-6' : 'p-6'">
                <h3 :class="wide ? 'text-xl font-semibold leading-snug text-brand transition hover:text-brand-gold-dark sm:text-2xl' : 'text-lg font-semibold leading-snug text-brand transition hover:text-brand-gold-dark'">
                    {{ property.title }}
                </h3>
                <p class="mt-2 flex items-start gap-1 text-sm text-brand-soft">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    {{ property.city }}<template v-if="property.region && property.region !== property.city">, {{ property.region }}</template>, {{ property.address }}
                </p>

                <div :class="wide ? 'mt-5 grid grid-cols-2 gap-3 border-y border-brand-line py-4 sm:grid-cols-4' : 'mt-5 grid grid-cols-3 gap-2 border-y border-brand-line py-4 text-center'">
                    <div :class="wide ? 'sm:text-left' : ''">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.area }}</span>
                        <span class="text-xs text-brand-soft">м²</span>
                    </div>
                    <div :class="wide ? 'sm:text-left' : ''">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.rooms }}</span>
                        <span class="text-xs text-brand-soft">комнат</span>
                    </div>
                    <div :class="wide ? 'sm:text-left' : ''">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.floor }}</span>
                        <span class="text-xs text-brand-soft">этаж</span>
                    </div>
                    <div v-if="wide" class="sm:text-left">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.total_floors }}</span>
                        <span class="text-xs text-brand-soft">этажей в доме</span>
                    </div>
                </div>

                <div :class="wide ? 'mt-auto flex flex-wrap items-end justify-between gap-4 pt-5' : ''">
                    <p :class="wide ? 'text-2xl font-semibold text-brand' : 'mt-4 text-xl font-semibold text-brand'">
                        {{ formatPrice(property.price) }} {{ property.currency || '₽' }}
                    </p>
                    <span
                        v-if="wide"
                        class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-brand-line bg-white px-4 py-2.5 text-sm font-semibold text-brand transition hover:border-brand-gold hover:bg-brand-cream"
                    >
                        Подробнее
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </span>
                </div>
            </div>
        </Link>
    </div>
</template>
