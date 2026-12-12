<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import SeoHead from '@/Components/SeoHead.vue';
import DynamicAuthLayout from '@/Layouts/DynamicAuthLayout.vue';

defineOptions({
    layout: DynamicAuthLayout
});

const props = defineProps({
    property: Object,
    similarProperties: Array,
    propertyGroups: Array,
    propertyUrl: String,
    seoTitle: String,
});

// Состояние для QR-кода
const isQrLoading = ref(false);
const qrCode = ref(null);
const isQrUnlocked = ref(false);
const isDownloading = ref(false);

// Состояние для карусели
const currentSlideIndex = ref(0);
const isTransitioning = ref(false);

const lightboxOpen = ref(false);
const lightboxImageRef = ref(null);
const lightboxLens = ref({ visible: false, left: 0, top: 0, bgX: 0, bgY: 0, bgW: 0, bgH: 0 });
const lensSize = 260;
const zoomFactor = 1.6;
const lensOffset = 8;
const lbScale = ref(1);
const lbPan = ref({ x: 0, y: 0 });
const lbGesturing = ref(false);
let lbPinchStartDist = 0;
let lbPinchStartScale = 1;
let lbSwipeStart = null;
let lbLastTap = 0;
const clampScale = (v) => Math.min(4, Math.max(1, v));
const resetLightboxZoom = () => { lbScale.value = 1; lbPan.value = { x: 0, y: 0 }; lbSwipeStart = null; lbPinchStartDist = 0; lbGesturing.value = false; };
const updateLightboxLens = (e) => {
    if (e.pointerType === 'touch' || String(e.type || '').startsWith('touch')) return;
    const img = lightboxImageRef.value;
    if (!img) return;
    const rect = img.getBoundingClientRect();
    const clientX = e.clientX;
    const clientY = e.clientY;
    if (clientX == null || clientY == null) return;
    const x = Math.min(rect.width, Math.max(0, clientX - rect.left));
    const y = Math.min(rect.height, Math.max(0, clientY - rect.top));
    const bgW = rect.width * zoomFactor;
    const bgH = rect.height * zoomFactor;
    const bgX = (x * zoomFactor) - (lensSize / 2);
    const bgY = (y * zoomFactor) - (lensSize / 2);
    const left = x - lensSize - lensOffset;
    const top = y + lensOffset;
    lightboxLens.value = { visible: true, left, top, bgX, bgY, bgW, bgH };
};
const hideLightboxLens = () => { lightboxLens.value.visible = false; };
const openLightbox = () => {
    lightboxOpen.value = true;
    hideLightboxLens();
    resetLightboxZoom();
    stopAutoplay();
};
const closeLightbox = () => {
    lightboxOpen.value = false;
    hideLightboxLens();
    resetLightboxZoom();
    startAutoplay();
};
const onLightboxKey = (e) => {
    if (!lightboxOpen.value) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowRight') { nextSlide(); hideLightboxLens(); resetLightboxZoom(); }
    if (e.key === 'ArrowLeft') { prevSlide(); hideLightboxLens(); resetLightboxZoom(); }
};
const lbTouchStart = (e) => {
    lbGesturing.value = true;
    if (e.touches.length === 2) {
        const [a, b] = e.touches;
        lbPinchStartDist = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
        lbPinchStartScale = lbScale.value;
        lbSwipeStart = null;
        return;
    }
    const t = e.touches[0];
    lbSwipeStart = { x: t.clientX, y: t.clientY, panX: lbPan.value.x, panY: lbPan.value.y, moved: false };
};
const lbTouchMove = (e) => {
    if (!lightboxOpen.value) return;
    if (e.touches.length === 2) {
        e.preventDefault();
        const [a, b] = e.touches;
        const dist = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
        if (lbPinchStartDist) lbScale.value = clampScale(lbPinchStartScale * (dist / lbPinchStartDist));
        if (lbScale.value === 1) lbPan.value = { x: 0, y: 0 };
        return;
    }
    if (!lbSwipeStart || !e.touches[0]) return;
    const t = e.touches[0];
    const dx = t.clientX - lbSwipeStart.x;
    const dy = t.clientY - lbSwipeStart.y;
    if (Math.abs(dx) > 6 || Math.abs(dy) > 6) lbSwipeStart.moved = true;
    if (lbScale.value > 1) {
        e.preventDefault();
        lbPan.value = { x: lbSwipeStart.panX + dx, y: lbSwipeStart.panY + dy };
    } else if (Math.abs(dx) > Math.abs(dy)) {
        e.preventDefault();
    }
};
const lbTouchEnd = (e) => {
    if (e.touches.length > 0) return;
    lbGesturing.value = false;
    const now = Date.now();
    if (!lbSwipeStart) { lbPinchStartDist = 0; return; }
    const dx = (e.changedTouches[0]?.clientX ?? lbSwipeStart.x) - lbSwipeStart.x;
    const dy = (e.changedTouches[0]?.clientY ?? lbSwipeStart.y) - lbSwipeStart.y;
    const tap = !lbSwipeStart.moved && Math.abs(dx) < 8 && Math.abs(dy) < 8;
    if (tap) {
        if (now - lbLastTap < 300) {
            lbScale.value = lbScale.value > 1 ? 1 : 2;
            if (lbScale.value === 1) lbPan.value = { x: 0, y: 0 };
            lbLastTap = 0;
        } else {
            lbLastTap = now;
        }
    } else if (lbScale.value === 1 && Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) {
        if (dx < 0) nextSlide(); else prevSlide();
        resetLightboxZoom();
    }
    if (lbScale.value === 1) lbPan.value = { x: 0, y: 0 };
    lbSwipeStart = null;
    lbPinchStartDist = 0;
};

const page = usePage();
const contactPhone = computed(() => page.props.legal?.contact_phone || page.props.legal?.operator_phone || '');
const contactEmail = computed(() => page.props.legal?.contact_email || page.props.legal?.operator_email || '');
const contactWhatsapp = computed(() => page.props.legal?.contact_whatsapp || '');
const contactTelegram = computed(() => page.props.legal?.contact_telegram || '');
const contactMax = computed(() => page.props.legal?.contact_max || '');
const contactPhoneHref = computed(() => contactPhone.value ? `tel:${contactPhone.value.replace(/[^\d+]/g, '')}` : '');
const hasContacts = computed(() => !!(contactPhone.value || contactEmail.value));

const expandedGroups = ref({});
const toggleGroup = (id) => { expandedGroups.value = { ...expandedGroups.value, [id]: !expandedGroups.value[id] }; };
const groupVisible = (group) => {
    const items = Array.isArray(group?.properties) ? group.properties : [];
    return expandedGroups.value[group?.id] ? items : items.slice(0, 3);
};

// Все изображения
const asUrl = (v) => {
    if (typeof v === 'string') return v;
    if (v && typeof v === 'object') return asUrl(v.url || v.src || v.image || v.thumbnail || v.preview || '');
    return '';
};

const allImages = computed(() => {
    const items = Array.isArray(props.property.images) ? [...props.property.images] : [];
    items.sort((a, b) => {
        const am = a?.is_main ? 1 : 0;
        const bm = b?.is_main ? 1 : 0;
        if (am !== bm) return bm - am;
        return (a?.sort_order ?? 0) - (b?.sort_order ?? 0);
    });

    const seen = new Set();
    const normalized = items
        .map((img) => {
            if (typeof img === 'string') {
                const url = asUrl(img);
                return url ? { image: url, thumbnail: url, preview: url, width: 1200, height: 800, object_position: '50% 50%', frame_x: null, frame_y: null, frame_w: null, frame_h: null } : null;
            }
            const full = asUrl(img?.image) || asUrl(img?.preview) || asUrl(img?.thumbnail);
            if (!full) return null;
            const thumb = asUrl(img?.thumbnail) || asUrl(img?.preview) || full;
            const toNum = (v) => (v === null || v === undefined || v === '') ? null : (Number.isFinite(Number(v)) ? Number(v) : null);
            return {
                image: full,
                thumbnail: thumb,
                preview: asUrl(img?.preview) || full,
                width: Number(img?.width || 1200),
                height: Number(img?.height || 800),
                object_position: typeof img?.object_position === 'string' && img.object_position ? img.object_position : '50% 50%',
                frame_x: toNum(img?.frame_x),
                frame_y: toNum(img?.frame_y),
                frame_w: toNum(img?.frame_w),
                frame_h: toNum(img?.frame_h),
            };
        })
        .filter((img) => {
            if (!img?.image) return false;
            if (seen.has(img.image)) return false;
            seen.add(img.image);
            return true;
        });

    if (normalized.length === 0) {
        const fallback = asUrl(props.property.image) || asUrl(props.property.preview) || asUrl(props.property.thumbnail) || 'https://via.placeholder.com/800x600/15594F/F7F4EF?text=No+Image';
        const s = props.property.image_settings || {};
        const toNum = (v) => (v === null || v === undefined || v === '') ? null : (Number.isFinite(Number(v)) ? Number(v) : null);
        return [{ image: fallback, thumbnail: fallback, preview: fallback, width: Number(s.width || 1200), height: Number(s.height || 800), object_position: s.object_position || '50% 50%', frame_x: toNum(s.frame_x), frame_y: toNum(s.frame_y), frame_w: toNum(s.frame_w), frame_h: toNum(s.frame_h) }];
    }

    return normalized;
});

const currentImage = computed(() => {
    return allImages.value[currentSlideIndex.value] || allImages.value[0];
});

const mainImage = computed(() => allImages.value[0]?.image || props.property.image);

const seoDescription = computed(() => {
    const text = props.property.description || '';
    const normalized = text.replace(/\s+/g, ' ').trim();

    if (normalized.length <= 160) {
        return normalized;
    }

    return `${normalized.slice(0, 157).trim()}...`;
});

const propertySchema = computed(() => ({
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: props.seoTitle || props.property.seo_title || props.property.title,
    description: seoDescription.value,
    image: [mainImage.value],
    sku: `property-${props.property.id}`,
    address: {
        '@type': 'PostalAddress',
        addressLocality: props.property.city,
        streetAddress: props.property.address,
    },
    offers: {
        '@type': 'Offer',
        price: props.property.price,
        priceCurrency: 'RUB',
        availability:
            props.property.status === 'Опубликован'
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
        url: props.propertyUrl,
    },
    additionalProperty: [
        { '@type': 'PropertyValue', name: 'Площадь', value: `${props.property.area} м²` },
        { '@type': 'PropertyValue', name: 'Комнаты', value: String(props.property.rooms) },
        { '@type': 'PropertyValue', name: 'Тип', value: props.property.type },
    ],
}));

const totalImages = computed(() => allImages.value.length);
const showNavigation = computed(() => totalImages.value > 1);
const showIndicators = computed(() => totalImages.value > 1);

// Навигация по слайдам
const nextSlide = () => {
    if (isTransitioning.value || totalImages.value <= 1) return;
    
    isTransitioning.value = true;
    currentSlideIndex.value = (currentSlideIndex.value + 1) % totalImages.value;
    
    setTimeout(() => {
        isTransitioning.value = false;
    }, 300);
};

const prevSlide = () => {
    if (isTransitioning.value || totalImages.value <= 1) return;
    
    isTransitioning.value = true;
    currentSlideIndex.value = (currentSlideIndex.value - 1 + totalImages.value) % totalImages.value;
    
    setTimeout(() => {
        isTransitioning.value = false;
    }, 300);
};

const hasFrame = (img) => [img?.frame_x, img?.frame_y, img?.frame_w, img?.frame_h].every(v => typeof v === 'number' && !Number.isNaN(v) && v > 0);
const showFrameStyle = (img) => {
    const frame = hasFrame(img)
        ? { w: Number(img.frame_w), h: Number(img.frame_h) }
        : { w: Number(img?.width || 1200), h: Number(img?.height || 800) };
    const ar = (Number(frame.w) > 0 && Number(frame.h) > 0) ? (Number(frame.w) / Number(frame.h)) : (3 / 2);
    return {
        width: 'min(100cqw, calc(100cqh * ' + ar + '))',
        height: 'min(100cqh, calc(100cqw / ' + ar + '))',
        display: 'block',
        flex: '0 0 auto',
        position: 'relative',
        overflow: 'hidden',
    };
};
const showImageStyle = (img) => {
    if (hasFrame(img)) {
        return {
            position: 'absolute',
            left: (-img.frame_x / img.frame_w * 100) + '%',
            top: (-img.frame_y / img.frame_h * 100) + '%',
            width: (10000 / img.frame_w) + '%',
            height: (10000 / img.frame_h) + '%',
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
        objectPosition: img?.object_position || '50% 50%',
    };
};

const goToSlide = (index) => {
    if (isTransitioning.value || index === currentSlideIndex.value) return;
    
    isTransitioning.value = true;
    currentSlideIndex.value = index;
    
    setTimeout(() => {
        isTransitioning.value = false;
    }, 300);
};

// Автопрокрутка
// autoplay disabled
let autoplayInterval = null;
const startAutoplay = () => {};
const stopAutoplay = () => {};

// Обработка скролла для плавающей кнопки
const handleScroll = () => {
    const scrollY = window.scrollY;
};

// Жизненный цикл
onMounted(() => {
    startAutoplay();
    window.addEventListener('scroll', handleScroll);
    window.addEventListener('keydown', onLightboxKey);
    handleScroll();
});

onBeforeUnmount(() => {
    stopAutoplay();
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('keydown', onLightboxKey);
});

// Генерация QR-кода
const generateQR = async () => {
    if (qrCode.value) {
        isQrUnlocked.value = true;
        return;
    }

    isQrLoading.value = true;

    try {
        const url = props.propertyUrl;
        
        console.log('URL для QR:', url);

        const response = await fetch('/qr/generate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ 
                data: url,
                size: 300
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();
        
        if (result.success && result.qrCode) {
            qrCode.value = result.qrCode;
            isQrUnlocked.value = true;
        } else {
            throw new Error(result.message || 'Не удалось сгенерировать QR-код');
        }
    } catch (error) {
        console.error('Ошибка генерации QR:', error);
        alert('Не удалось сгенерировать QR-код. Попробуйте позже.');
    } finally {
        isQrLoading.value = false;
    }
};

// Сброс QR (скрыть)
const resetQR = () => {
    isQrUnlocked.value = false;
};

// Скачивание QR-кода
const downloadQR = () => {
    if (!qrCode.value) {
        alert('Сначала сгенерируйте QR-код');
        return;
    }

    isDownloading.value = true;

    // Создаем ссылку для скачивания
    const link = document.createElement('a');
    link.href = qrCode.value;
    link.download = `qrcode_${props.property.id}_${Date.now()}.png`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    isDownloading.value = false;
};

// Удобства
const amenities = computed(() => {
    return props.property.amenities || [];
});

// Метка статуса
const statusClass = computed(() => {
    const statusMap = {
        'Опубликован': 'bg-brand-teal',
        'Скрыт': 'bg-brand-muted',
        'Продан': 'bg-red-500',
    };
    return statusMap[props.property.status] || 'bg-brand-soft';
});

// Форматирование цены
const formatPrice = (v) => new Intl.NumberFormat('ru-RU').format(Number(v || 0));
const hasValue = (v) => v !== null && v !== undefined && v !== '' && Number(v) > 0;
const hasDiscount = computed(() => {
    const oldP = Number(props.property.price || 0);
    const newP = Number(props.property.discount_price || 0);
    return newP > 0 && oldP > 0 && newP < oldP;
});
const discountPercent = computed(() => {
    if (!hasDiscount.value) return 0;
    const oldP = Number(props.property.price || 0);
    const newP = Number(props.property.discount_price || 0);
    return Math.round((1 - newP / oldP) * 100);
});
const displayPrice = computed(() => hasDiscount.value ? Number(props.property.discount_price || 0) : Number(props.property.price || 0));
const formattedPrice = computed(() => formatPrice(displayPrice.value));
const roomsLabel = computed(() => {
    const r = props.property.rooms;
    if (r === 0 || r === '0') return 'Студия';
    if (r === null || r === undefined || r === '') return null;
    return r;
});
</script>

<template>
    <SeoHead
        :title="seoTitle || property.seo_title || property.title"
        :description="seoDescription"
        :image="mainImage"
        :canonical="propertyUrl"
        type="product"
        :schema="propertySchema"
    />

    <div class="py-8 sm:py-12">
        <div class="site-container">
            <nav aria-label="Хлебные крошки" class="mb-6 flex flex-wrap items-center gap-1 text-xs text-brand-muted sm:text-sm">
                <Link :href="route('home')" class="transition hover:text-brand">Главная</Link>
                <span class="mx-1">/</span>
                <Link :href="route('catalog.index')" class="transition hover:text-brand">Каталог</Link>
                <span class="mx-1">/</span>
                <span class="truncate text-brand">{{ property.title }}</span>
            </nav>

            <!-- Основная карточка -->
            <div class="site-card glass-card overflow-hidden">
                <div class="grid grid-cols-1 gap-6 p-5 sm:p-8 lg:grid-cols-2">
                    <!-- Левая колонка - Галерея -->
                    <div class="self-start">
                        <div class="relative h-[400px] overflow-hidden rounded-3xl bg-brand-sand/50">
                            <img :src="currentImage.preview || currentImage.image" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 h-full w-full scale-125 object-cover blur-2xl brightness-[0.92] saturate-150" />
                            <div class="absolute inset-0 z-[1] flex items-center justify-center" style="container-type:size">
                                <button type="button" class="relative overflow-hidden cursor-zoom-in focus:outline-none" :style="showFrameStyle(currentImage)" @click="openLightbox" aria-label="Открыть фото">
                                    <img 
                                        :src="currentImage.preview || currentImage.image" 
                                        :alt="`${property.title} - ${property.type}`"
                                        class="transition-opacity duration-300"
                                        :class="{ 'opacity-75': isTransitioning }"
                                        :style="showImageStyle(currentImage)"
                                        fetchpriority="high"
                                        decoding="async"
                                    />
                                </button>
                            </div>
                            
                            <div v-if="showNavigation" class="absolute bottom-3 sm:bottom-4 right-3 sm:right-4 z-20 rounded-full bg-black/60 px-2 py-0.5 text-[10px] text-white sm:px-3 sm:py-1 sm:text-xs dark:bg-black/80 dark:text-gray-100 dark:ring-1 dark:ring-white/10">
                                {{ currentSlideIndex + 1 }} / {{ totalImages }}
                            </div>
                            
                            <div class="absolute top-3 sm:top-4 left-3 sm:left-4 z-20 flex flex-col gap-1 sm:gap-2">
                                <span class="px-2 sm:px-3 py-0.5 sm:py-1 bg-brand text-white text-[10px] sm:text-xs font-semibold rounded-full">
                                    {{ property.type }}
                                </span>
                                <span 
                                    v-if="property.is_featured"
                                    class="px-2 sm:px-3 py-0.5 sm:py-1 bg-brand-gold text-brand text-[10px] sm:text-xs font-semibold rounded-full"
                                >
                                    Рекомендуем
                                </span>
                            </div>
                            
                            <span 
                                :class="['absolute top-3 sm:top-4 right-3 sm:right-4 z-20 px-2 sm:px-3 py-0.5 sm:py-1 text-white text-[10px] sm:text-xs font-semibold rounded-full', statusClass]"
                            >
                                {{ property.status }}
                            </span>

                            <button
                                v-if="showNavigation"
                                @click="prevSlide"
                                @mouseenter="stopAutoplay"
                                @mouseleave="startAutoplay"
                                class="absolute left-2 sm:left-3 top-1/2 z-30 -translate-y-1/2 rounded-md bg-black/35 px-2.5 py-5 sm:px-3 sm:py-6 text-white shadow-lg transition-all hover:bg-black/55 focus:outline-none"
                                aria-label="Предыдущее фото"
                            >
                                <svg class="h-7 w-7 sm:h-8 sm:w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>

                            <button
                                v-if="showNavigation"
                                @click="nextSlide"
                                @mouseenter="stopAutoplay"
                                @mouseleave="startAutoplay"
                                class="absolute right-2 sm:right-3 top-1/2 z-30 -translate-y-1/2 rounded-md bg-black/35 px-2.5 py-5 sm:px-3 sm:py-6 text-white shadow-lg transition-all hover:bg-black/55 focus:outline-none"
                                aria-label="Следующее фото"
                            >
                                <svg class="h-7 w-7 sm:h-8 sm:w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>

                        <!-- Индикаторы -->
                        <div v-if="showIndicators" class="flex justify-center gap-1.5 sm:gap-2 mt-3 sm:mt-4">
                            <button
                                v-for="(image, index) in allImages"
                                :key="index"
                                @click="goToSlide(index)"
                                @mouseenter="stopAutoplay"
                                @mouseleave="startAutoplay"
                                class="h-1.5 sm:h-2 rounded-full transition-all duration-300 focus:outline-none"
                                :class="[
                                    index === currentSlideIndex
                                        ? 'w-4 sm:w-8 bg-brand'
                                        : 'w-1.5 sm:w-2 bg-brand-line hover:bg-brand-soft'
                                ]"
                                :aria-label="`Перейти к фото ${index + 1}`"
                            />
                        </div>

                        <!-- Миниатюры -->
                        <!-- Миниатюры -->
                        <div v-if="showNavigation" class="flex gap-1.5 sm:gap-2 mt-2 sm:mt-3 overflow-x-auto pb-2">
                            <button
                                v-for="(image, index) in allImages"
                                :key="index"
                                @click="goToSlide(index)"
                                @mouseenter="stopAutoplay"
                                @mouseleave="startAutoplay"
                                class="flex-shrink-0 w-10 h-10 sm:w-14 sm:h-14 lg:w-16 lg:h-16 rounded-lg overflow-hidden border-2 transition-all duration-200 focus:outline-none"
                                :class="[
                                    index === currentSlideIndex
                                        ? 'border-brand ring-2 ring-brand-gold-light/60'
                                        : 'border-transparent hover:border-brand-line'
                                ]"
                            >
                                <img 
                                    :src="image.thumbnail || image.image" 
                                    :alt="`Фото ${index + 1}`"
                                    class="w-full h-full object-cover"
                                    :style="{ objectPosition: image.object_position || '50% 50%' }"
                                    width="64"
                                    height="64"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </button>
                        </div>

                        <div v-if="property.description" class="mt-5 border-t border-brand-line pt-5">
                            <h2 class="text-lg sm:text-xl font-semibold text-brand mb-3">Описание</h2>
                            <p class="text-sm sm:text-base text-brand leading-relaxed whitespace-pre-line">{{ property.description }}</p>
                        </div>
                    </div>

                    <!-- Правая колонка - Информация -->
                    <div class="self-start">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="inline-flex rounded-full bg-brand-sand px-3 py-1 text-xs font-semibold text-brand-muted ring-1 ring-brand-line">№ {{ property.listing_number || (property.id * 11) }}</span>
                        </div>
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-brand mb-1 sm:mb-2">
                            {{ property.title }}
                        </h1>
                        
                        <p class="text-sm sm:text-base text-brand-muted mb-3 sm:mb-4 flex items-center gap-1 sm:gap-2">
                            <svg class="h-4 w-4 sm:h-5 sm:w-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="truncate">{{ property.city }}<template v-if="property.region && property.region !== property.city">, {{ property.region }}</template>, {{ property.address }}</span>
                        </p>

                        <div class="mb-4 sm:mb-6">
                            <div v-if="hasDiscount" class="mb-1 flex items-center gap-2">
                                <span class="text-base sm:text-lg text-brand-muted line-through">{{ formatPrice(property.price) }} {{ property.currency || '₽' }}</span>
                                <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600">-{{ discountPercent }}%</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-2xl sm:text-3xl font-bold text-brand">
                                    {{ formattedPrice }} {{ property.currency || '₽' }}
                                </span>
                            </div>
                        </div>

                        <!-- Характеристики -->
                        <div class="grid grid-cols-2 gap-2 sm:gap-4 mb-4 sm:mb-6">
                            <div v-if="hasValue(property.area)" class="p-2 sm:p-3 bg-brand-cream rounded-xl">
                                <span class="block text-[10px] sm:text-sm text-brand-muted">Площадь объекта</span>
                                <span class="text-base sm:text-lg font-semibold">{{ property.area }} м²</span>
                            </div>
                            <div v-if="hasValue(property.land_area)" class="p-2 sm:p-3 bg-brand-cream rounded-xl">
                                <span class="block text-[10px] sm:text-sm text-brand-muted">Площадь участка</span>
                                <span class="text-base sm:text-lg font-semibold">{{ property.land_area }} м²</span>
                            </div>
                            <div v-if="roomsLabel !== null" class="p-2 sm:p-3 bg-brand-cream rounded-xl">
                                <span class="block text-[10px] sm:text-sm text-brand-muted">Комнат</span>
                                <span class="text-base sm:text-lg font-semibold">{{ roomsLabel }}</span>
                            </div>
                            <div v-if="property.floor !== null && property.floor !== ''" class="p-2 sm:p-3 bg-brand-cream rounded-xl">
                                <span class="block text-[10px] sm:text-sm text-brand-muted">Этаж</span>
                                <span class="text-base sm:text-lg font-semibold">{{ property.floor }}<template v-if="property.total_floors"> / {{ property.total_floors }}</template></span>
                            </div>
                            <div class="p-2 sm:p-3 bg-brand-cream rounded-xl">
                                <span class="block text-[10px] sm:text-sm text-brand-muted">Дата</span>
                                <span class="text-base sm:text-lg font-semibold">{{ new Date(property.published_at).toLocaleDateString('ru-RU') }}</span>
                            </div>
                        </div>

                        <div v-if="amenities.length" class="mb-4 sm:mb-6">
                            <h3 class="text-xs sm:text-sm font-medium text-brand mb-1.5 sm:mb-2">Удобства:</h3>
                            <div class="flex flex-wrap gap-1 sm:gap-2">
                                <span 
                                    v-for="amenity in amenities" 
                                    :key="amenity"
                                    class="px-2 sm:px-3 py-0.5 sm:py-1 bg-brand-sand text-brand text-[10px] sm:text-xs rounded-full"
                                >
                                    {{ amenity }}
                                </span>
                            </div>
                        </div>

                        <div v-if="hasContacts" class="mt-5 rounded-2xl border border-brand-line bg-brand-cream/60 p-4 sm:p-5 dark:border-white/10 dark:bg-white/5">
                            <h2 class="text-base sm:text-lg font-semibold text-brand">Получить консультацию</h2>
                            <div class="mt-3 space-y-2 text-sm sm:text-base text-brand">
                                <a v-if="contactPhone" :href="contactPhoneHref" class="flex items-center gap-2 hover:text-brand-gold-dark dark:hover:text-brand-gold-light">
                                    <span class="text-brand-muted">Телефон:</span>
                                    <span class="font-medium">{{ contactPhone }}</span>
                                </a>
                                <a v-if="contactEmail" :href="`mailto:${contactEmail}`" class="flex items-center gap-2 hover:text-brand-gold-dark dark:hover:text-brand-gold-light break-all">
                                    <span class="text-brand-muted">Email:</span>
                                    <span class="font-medium">{{ contactEmail }}</span>
                                </a>
                            </div>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <a v-if="contactPhone" :href="contactPhoneHref" class="site-btn-dark px-4 py-2 text-sm">Позвонить</a>
                                <a v-if="contactWhatsapp" :href="contactWhatsapp" target="_blank" rel="noopener noreferrer" class="site-btn-outline px-4 py-2 text-sm dark:border-white/15 dark:text-content dark:hover:bg-white/10">WhatsApp</a>
                                <a v-if="contactTelegram" :href="contactTelegram" target="_blank" rel="noopener noreferrer" class="site-btn-outline px-4 py-2 text-sm dark:border-white/15 dark:text-content dark:hover:bg-white/10">Telegram</a>
                                <a v-if="contactMax" :href="contactMax" target="_blank" rel="noopener noreferrer" class="site-btn-outline px-4 py-2 text-sm dark:border-white/15 dark:text-content dark:hover:bg-white/10">MAX</a>
                            </div>
                        </div>

                        <div class="mt-5 inline-flex w-fit max-w-full rounded-2xl border border-white/60 bg-white/40 p-3 backdrop-blur-xl shadow-[inset_0_1px_0_rgba(255,255,255,0.85)] dark:border-white/10 dark:bg-[#1b2a27]/80 dark:shadow-[inset_0_1px_0_rgba(255,255,255,0.08)]">
                        <div class="flex items-center gap-3">
                            <div class="shrink-0">
                                <div v-if="!isQrUnlocked" @click="generateQR" class="relative cursor-pointer group">
                                    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-brand-sand rounded-xl flex items-center justify-center relative overflow-hidden border border-brand-line dark:bg-[#243532] dark:border-white/10">
                                        <svg class="w-10 h-10 text-brand-soft dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                                        <div class="absolute inset-0 bg-brand-sand/70 backdrop-blur-sm dark:bg-black/25"></div>
                                        <div class="absolute inset-0 flex items-center justify-center"><div class="bg-surface-overlay/90 p-1.5 rounded-full shadow-lg dark:bg-[#2b3d39]/95 dark:ring-1 dark:ring-white/10"><svg class="w-4 h-4 text-brand dark:text-gray-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg></div></div>
                                    </div>
                                </div>
                                <div v-else class="w-20 h-20 sm:w-24 sm:h-24 relative">
                                    <img v-if="qrCode" :src="qrCode" alt="QR Code" class="w-full h-full object-contain rounded-lg bg-white" :class="{ 'opacity-50': isDownloading }" />
                                    <div v-else-if="isQrLoading" class="w-full h-full flex items-center justify-center bg-brand-sand rounded-xl dark:bg-[#243532]"><div class="animate-spin rounded-full h-7 w-7 border-b-2 border-brand dark:border-gray-200"></div></div>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-brand">QR-код</p>
                                <p class="mt-1 text-xs text-brand-muted">{{ isQrUnlocked ? 'Отсканируйте или скачайте.' : 'Нажмите, чтобы открыть.' }}</p>
                                <div v-if="isQrUnlocked" class="mt-2 flex flex-wrap items-center gap-2">
                                    <button @click="generateQR" class="px-2 py-1 text-xs text-brand hover:text-brand-gold-dark">Обновить</button>
                                    <button @click="downloadQR" :disabled="isDownloading || !qrCode" class="site-btn-dark gap-1 px-3 py-1.5 text-xs disabled:opacity-50 disabled:cursor-not-allowed">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                        {{ isDownloading ? '...' : 'PNG' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Группы объектов -->
            <div v-if="propertyGroups && propertyGroups.length" class="mt-8 sm:mt-12 space-y-8">
                <div v-for="group in propertyGroups" :key="group.id">
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        <h2 class="text-xl sm:text-2xl font-bold text-brand">{{ group.name }}</h2>
                        <span class="inline-flex min-w-6 items-center justify-center rounded-full border border-brand-line bg-surface-card px-2 py-0.5 text-xs font-semibold text-brand-muted">{{ (group.properties || []).length }}</span>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:gap-6" :class="(group.properties || []).length === 2 ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3'">
                        <div v-for="groupProperty in groupVisible(group)" :key="groupProperty.id" class="site-card site-card-hover h-full overflow-hidden">
                            <Link :href="route('catalog.show', groupProperty.slug)">
                                <img :src="groupProperty.thumbnail || groupProperty.image" :alt="groupProperty.title" class="w-full h-36 sm:h-48 object-cover" width="640" height="480" loading="lazy" decoding="async" />
                                <div class="p-3 sm:p-4">
                                    <p class="mb-1 text-[10px] font-semibold text-brand-muted">№ {{ groupProperty.listing_number || (groupProperty.id * 11) }}</p>
                                    <h3 class="text-base sm:text-lg font-semibold text-brand mb-0.5 sm:mb-1">{{ groupProperty.title }}</h3>
                                    <p class="text-xs sm:text-sm text-brand-muted mb-1.5 sm:mb-2 truncate">{{ groupProperty.address }}</p>
                                    <p class="text-base sm:text-lg font-bold text-brand">{{ formatPrice((Number(groupProperty.discount_price) > 0 && Number(groupProperty.discount_price) < Number(groupProperty.price)) ? groupProperty.discount_price : groupProperty.price) }} {{ groupProperty.currency || '₽' }}</p>
                                </div>
                            </Link>
                        </div>
                    </div>
                    <div v-if="(group.properties || []).length > 3" class="mt-4 text-center">
                        <button type="button" class="site-btn-outline" @click="toggleGroup(group.id)">{{ expandedGroups[group.id] ? 'Свернуть' : `Показать еще ${(group.properties || []).length - 3}` }}</button>
                    </div>
                </div>
            </div>

            <!-- Похожие объекты -->
            <div v-if="similarProperties.length" class="mt-8 sm:mt-12">
                <h2 class="text-xl sm:text-2xl font-bold text-brand mb-4 sm:mb-6">Похожие объекты</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                    <div v-for="similarProperty in similarProperties" :key="similarProperty.id" class="site-card site-card-hover overflow-hidden">
                        <Link :href="route('catalog.show', similarProperty.slug)">
                            <img :src="similarProperty.thumbnail || similarProperty.image" :alt="similarProperty.title" class="w-full h-36 sm:h-48 object-cover" width="640" height="480" loading="lazy" decoding="async" />
                            <div class="p-3 sm:p-4">
                                <p class="mb-1 text-[10px] font-semibold text-brand-muted">№ {{ similarProperty.listing_number || (similarProperty.id * 11) }}</p>
                                <h3 class="text-base sm:text-lg font-semibold text-brand mb-0.5 sm:mb-1">{{ similarProperty.title }}</h3>
                                <p class="text-xs sm:text-sm text-brand-muted mb-1.5 sm:mb-2 truncate">{{ similarProperty.address }}</p>
                                <div v-if="Number(similarProperty.discount_price) > 0 && Number(similarProperty.discount_price) < Number(similarProperty.price)" class="mb-0.5 flex items-center gap-2">
                                    <span class="text-xs text-brand-muted line-through">{{ formatPrice(similarProperty.price) }} {{ similarProperty.currency || '₽' }}</span>
                                    <span class="rounded-full bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold text-red-600">-{{ Math.round((1 - Number(similarProperty.discount_price) / Number(similarProperty.price)) * 100) }}%</span>
                                </div>
                                <p class="text-base sm:text-lg font-bold text-brand">{{ formatPrice((Number(similarProperty.discount_price) > 0 && Number(similarProperty.discount_price) < Number(similarProperty.price)) ? similarProperty.discount_price : similarProperty.price) }} {{ similarProperty.currency || '₽' }}</p>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

        <div v-if="lightboxOpen" class="fixed inset-0 z-[120] bg-black/95 p-3 sm:p-6" @mousedown.self="closeLightbox">
            <button type="button" class="absolute right-3 top-3 z-40 rounded-full bg-black/70 px-4 py-2 text-lg text-white ring-1 ring-white/20 hover:bg-black/85" style="top: max(0.75rem, env(safe-area-inset-top)); right: max(0.75rem, env(safe-area-inset-right));" @click="closeLightbox" aria-label="Закрыть">✕</button>
            <div class="flex h-full w-full items-center justify-center overflow-hidden touch-none" @mousedown.self="closeLightbox" @touchstart="lbTouchStart" @touchmove="lbTouchMove" @touchend="lbTouchEnd" @touchcancel="lbTouchEnd">
                <div class="relative inline-block max-h-full max-w-full" @mouseleave="hideLightboxLens">
                    <button v-if="showNavigation" type="button" class="absolute left-2 sm:left-3 top-1/2 z-30 -translate-y-1/2 rounded-md bg-black/45 px-3 py-6 sm:px-3.5 sm:py-7 text-white shadow-lg ring-1 ring-white/15 transition-all hover:bg-black/65 focus:outline-none" @click.stop="prevSlide(); hideLightboxLens(); resetLightboxZoom()" aria-label="Предыдущее фото">
                        <svg class="h-7 w-7 sm:h-8 sm:w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <img
                        ref="lightboxImageRef"
                        :src="currentImage.image || currentImage.preview"
                        :alt="property.title"
                        class="max-h-[85vh] max-w-full select-none rounded-lg object-contain md:cursor-crosshair"
                        :style="{ transform: `translate(${lbPan.x}px, ${lbPan.y}px) scale(${lbScale})`, transition: lbGesturing ? 'none' : 'transform 0.18s ease-out', transformOrigin: 'center center', touchAction: 'none', willChange: 'transform' }"
                        draggable="false"
                        @mousemove="updateLightboxLens"
                        @mouseenter="updateLightboxLens"
                    />
                    <div
                        v-if="lightboxLens.visible && lbScale === 1"
                        class="pointer-events-none absolute z-20 hidden rounded-xl border-2 border-white/90 bg-white shadow-2xl md:block"
                        :style="{
                            width: lensSize + 'px',
                            height: lensSize + 'px',
                            left: lightboxLens.left + 'px',
                            top: lightboxLens.top + 'px',
                            backgroundImage: `url(${currentImage.image || currentImage.preview})`,
                            backgroundRepeat: 'no-repeat',
                            backgroundSize: lightboxLens.bgW + 'px ' + lightboxLens.bgH + 'px',
                            backgroundPosition: (-lightboxLens.bgX) + 'px ' + (-lightboxLens.bgY) + 'px',
                        }"
                    ></div>
                    <button v-if="showNavigation" type="button" class="absolute right-2 sm:right-3 top-1/2 z-30 -translate-y-1/2 rounded-md bg-black/45 px-3 py-6 sm:px-3.5 sm:py-7 text-white shadow-lg ring-1 ring-white/15 transition-all hover:bg-black/65 focus:outline-none" @click.stop="nextSlide(); hideLightboxLens(); resetLightboxZoom()" aria-label="Следующее фото">
                        <svg class="h-7 w-7 sm:h-8 sm:w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="absolute bottom-4 left-1/2 z-30 -translate-x-1/2 rounded-full bg-black/50 px-3 py-1 text-xs text-white">{{ currentSlideIndex + 1 }} / {{ totalImages }}</div>
        </div>
</template>

<style scoped>
.transition-opacity {
    transition: opacity 0.3s ease;
}

.overflow-x-auto::-webkit-scrollbar {
    height: 4px;
}

.overflow-x-auto::-webkit-scrollbar-track {
    background: rgb(var(--brand-sand));
    border-radius: 2px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
    background: rgb(var(--brand-line));
    border-radius: 2px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
    background: rgb(var(--brand-soft));
}
</style>