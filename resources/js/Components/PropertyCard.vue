<script setup>
import { Link } from '@inertiajs/vue3';

const props = defineProps({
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
const hasValue = (v) => v !== null && v !== undefined && v !== '' && Number(v) > 0;
const roomsLabel = (p) => {
    if (!hasValue(p?.rooms) && Number(p?.rooms) !== 0) return null;
    return Number(p.rooms) === 0 ? 'Студия' : p.rooms;
};
const hasDiscount = (p) => {
    const oldP = Number(p?.price || 0);
    const newP = Number(p?.discount_price || 0);
    return newP > 0 && oldP > 0 && newP < oldP;
};
const discountPercent = (p) => {
    if (!hasDiscount(p)) return 0;
    return Math.round((1 - Number(p.discount_price) / Number(p.price)) * 100);
};
const displayPrice = (p) => hasDiscount(p) ? Number(p.discount_price || 0) : Number(p?.price || 0);

const imgSrc = (p) => p?.preview || p?.thumbnail || p?.image || '';
const hasFrame = (p) => [p?.image_settings?.frame_x, p?.image_settings?.frame_y, p?.image_settings?.frame_w, p?.image_settings?.frame_h].every(v => typeof v === 'number' && !Number.isNaN(v) && v > 0);
const frameAspect = (p) => {
    if (hasFrame(p)) return `${p.image_settings.frame_w} / ${p.image_settings.frame_h}`;
    const w = Number(p?.image_settings?.width || 4);
    const h = Number(p?.image_settings?.height || 3);
    return `${w} / ${h}`;
};
const frameImgStyle = (p) => {
    const s = p?.image_settings || {};
    if (hasFrame(p)) {
        return {
            position: 'absolute',
            left: (-s.frame_x / s.frame_w * 100) + '%',
            top: (-s.frame_y / s.frame_h * 100) + '%',
            width: (10000 / s.frame_w) + '%',
            height: (10000 / s.frame_h) + '%',
            maxWidth: 'none',
            maxHeight: 'none',
            display: 'block',
        };
    }
    return {
        display: 'block',
        width: '100%',
        height: '100%',
        objectFit: 'contain',
        objectPosition: s.object_position || '50% 50%',
    };
};
const frameDims = (p) => {
    const s = p?.image_settings || {};
    if (hasFrame(p)) return { w: Number(s.frame_w), h: Number(s.frame_h) };
    return { w: Number(s.width || 4), h: Number(s.height || 3) };
};
const frameWrapStyle = (p) => {
    const { w, h } = frameDims(p);
    const ar = (Number(w) > 0 && Number(h) > 0) ? (Number(w) / Number(h)) : (4 / 3);
    return {
        width: 'min(100cqw, calc(100cqh * ' + ar + '))',
        height: 'min(100cqh, calc(100cqw / ' + ar + '))',
        display: 'block',
        flex: '0 0 auto',
        position: 'relative',
        overflow: 'hidden',
    };
};
</script>

<template>
    <div :class="wide ? 'site-card glass-card site-card-hover overflow-hidden md:flex' : 'site-card glass-card site-card-hover overflow-hidden'">
        <Link
            :href="route('catalog.show', property.slug)"
            :class="wide ? 'flex w-full flex-col md:flex-row' : 'block'"
        >
            <div :class="wide ? 'relative h-56 w-full shrink-0 overflow-hidden bg-brand-sand/50 md:h-auto md:min-h-[15rem] md:w-2/5 lg:w-[38%]' : 'relative h-60 overflow-hidden bg-brand-sand/50'">
                <img :src="imgSrc(property)" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 h-full w-full scale-125 object-cover blur-2xl brightness-[0.92] saturate-150" loading="lazy" decoding="async" />
                <div class="absolute inset-0 z-[1] flex items-center justify-center p-0" style="container-type:size">
                    <div class="relative overflow-hidden" :style="frameWrapStyle(property)">
                        <img
                            :src="imgSrc(property)"
                            :alt="`${property.title} - ${property.type}`"
                            :style="frameImgStyle(property)"
                            loading="lazy"
                            decoding="async"
                        />
                    </div>
                </div>
                <span class="site-badge absolute left-4 top-4 z-20 bg-brand text-white">
                    {{ property.type }}
                </span>
                <span :class="['site-badge absolute right-4 top-4 z-20', property.status === 'Продан' ? 'bg-red-100 text-red-700' : property.status === 'Скрыт' ? 'bg-brand-sand text-brand-muted' : 'site-badge--neutral']">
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
                <div class="mb-2 flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-brand-muted">№ {{ property.listing_number || (property.id * 11) }}</span>
                </div>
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
                    <div v-if="hasValue(property.area)" :class="wide ? 'sm:text-left' : ''">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.area }}</span>
                        <span class="text-xs text-brand-soft">м² объект</span>
                    </div>
                    <div v-if="hasValue(property.land_area)" :class="wide ? 'sm:text-left' : ''">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.land_area }}</span>
                        <span class="text-xs text-brand-soft">участок, м²</span>
                    </div>
                    <div v-if="roomsLabel(property) !== null" :class="wide ? 'sm:text-left' : ''">
                        <span class="block text-sm font-semibold text-brand-ink">{{ roomsLabel(property) }}</span>
                        <span class="text-xs text-brand-soft">{{ Number(property.rooms) === 0 ? 'планировка' : 'комнат' }}</span>
                    </div>
                    <div v-if="hasValue(property.floor) || Number(property.floor) === 0" :class="wide ? 'sm:text-left' : ''">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.floor }}</span>
                        <span class="text-xs text-brand-soft">этаж</span>
                    </div>
                    <div v-if="wide && hasValue(property.total_floors)" class="sm:text-left">
                        <span class="block text-sm font-semibold text-brand-ink">{{ property.total_floors }}</span>
                        <span class="text-xs text-brand-soft">этажей в доме</span>
                    </div>
                </div>

                <div :class="wide ? 'mt-auto flex flex-wrap items-end justify-between gap-4 pt-5' : ''">
                    <div :class="wide ? '' : 'mt-4'">
                        <div v-if="hasDiscount(property)" class="mb-1 flex items-center gap-2">
                            <span class="text-sm text-brand-muted line-through">{{ formatPrice(property.price) }} {{ property.currency || '₽' }}</span>
                            <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-600">-{{ discountPercent(property) }}%</span>
                        </div>
                        <p :class="wide ? 'text-2xl font-semibold text-brand' : 'text-xl font-semibold text-brand'">
                            {{ formatPrice(displayPrice(property)) }} {{ property.currency || '₽' }}
                        </p>
                    </div>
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
