<script setup>
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineOptions({
    layout: AdminLayout
});

const props = defineProps({
    properties: Object,
    statistics: Object,
    filters: Object,
    sort: Object
});

const search = ref(props.filters?.search || '');
const activeMenu = ref(null);

const formatPrice = (price) => {
    return new Intl.NumberFormat('ru-RU').format(price);
};

const getStatusBadge = (status) => {
    const statusMap = {
        'Опубликован': 'bg-brand-teal/20 text-brand-forest',
        'Скрыт': 'bg-brand-sand text-brand-muted',
        'Продан': 'bg-red-100 text-red-700',
    };
    return statusMap[status] || 'bg-brand-sand text-brand-ink';
};

const performSearch = () => {
    router.get('/admin/properties', { 
        ...props.filters, 
        search: search.value 
    }, {
        preserveState: true
    });
};

const deleteProperty = (property) => {
    if (confirm(`Вы уверены, что хотите удалить "${property.title}"?`)) {
        router.delete(route('admin.properties.destroy', property.slug));
    }
};

// Открыть/закрыть меню действий
const toggleActionMenu = (propertyId) => {
    if (activeMenu.value === propertyId) {
        activeMenu.value = null;
    } else {
        activeMenu.value = propertyId;
    }
};

// Закрыть меню при клике вне
const closeMenu = () => {
    activeMenu.value = null;
};
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <!-- Заголовок и кнопка добавления -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 sm:gap-0 mb-4 sm:mb-6">
            <h1 class="text-xl sm:text-2xl font-bold text-brand">Управление недвижимостью</h1>
            <Link 
                :href="route('admin.properties.create')"
                class="w-full sm:w-auto inline-flex items-center justify-center px-4 py-2 bg-brand border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-forest"
            >
                + Добавить объект
            </Link>
        </div>

        <!-- Статистика -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 sm:gap-4 mb-4 sm:mb-6">
            <div class="site-card p-3 sm:p-4">
                <p class="text-[10px] sm:text-sm text-brand-muted">Всего</p>
                <p class="text-lg sm:text-2xl font-bold">{{ statistics?.total || 0 }}</p>
            </div>
            <div class="site-card p-3 sm:p-4">
                <p class="text-[10px] sm:text-sm text-brand-muted">Опубликованы</p>
                <p class="text-lg sm:text-2xl font-bold text-brand-forest">{{ statistics?.active || 0 }}</p>
            </div>
            <div class="site-card p-3 sm:p-4">
                <p class="text-[10px] sm:text-sm text-brand-muted">Скрыты</p>
                <p class="text-lg sm:text-2xl font-bold text-brand-muted">{{ statistics?.hidden || 0 }}</p>
            </div>
            <div class="site-card p-3 sm:p-4">
                <p class="text-[10px] sm:text-sm text-brand-muted">Проданы</p>
                <p class="text-lg sm:text-2xl font-bold text-red-600">{{ statistics?.sold || 0 }}</p>
            </div>
            <div class="site-card p-3 sm:p-4">
                <p class="text-[10px] sm:text-sm text-brand-muted">В избранном</p>
                <p class="text-lg sm:text-2xl font-bold text-brand-gold-dark">{{ statistics?.featured || 0 }}</p>
            </div>
        </div>

        <!-- Поиск -->
        <div class="site-card p-3 sm:p-4 mb-4 sm:mb-6">
            <div class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                <input 
                    v-model="search"
                    type="text"
                    placeholder="Поиск по названию или адресу..."
                    class="site-input flex-1"
                    @keyup.enter="performSearch"
                >
                <button 
                    @click="performSearch"
                    class="w-full sm:w-auto px-4 py-2 bg-brand text-white rounded-xl hover:bg-brand-forest"
                >
                    Найти
                </button>
            </div>
        </div>

        <!-- Таблица и карточки -->
        <div class="site-card overflow-hidden">
            <!-- Десктопная таблица (скрыта на мобилках) -->
            <div class="hidden sm:block overflow-x-auto">
                <table class="min-w-full divide-y divide-brand-line">
                    <thead class="bg-brand-cream">
                        <tr>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-[10px] sm:text-xs font-medium text-brand-muted uppercase tracking-wider">
                                ID
                            </th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-[10px] sm:text-xs font-medium text-brand-muted uppercase tracking-wider">
                                Изображение
                            </th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-[10px] sm:text-xs font-medium text-brand-muted uppercase tracking-wider">
                                Название
                            </th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-[10px] sm:text-xs font-medium text-brand-muted uppercase tracking-wider">
                                Цена
                            </th>
                            <th class="hidden md:table-cell px-3 sm:px-6 py-2 sm:py-3 text-left text-[10px] sm:text-xs font-medium text-brand-muted uppercase tracking-wider">
                                Тип
                            </th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-left text-[10px] sm:text-xs font-medium text-brand-muted uppercase tracking-wider">
                                Статус
                            </th>
                            <th class="px-3 sm:px-6 py-2 sm:py-3 text-right text-[10px] sm:text-xs font-medium text-brand-muted uppercase tracking-wider">
                                Действия
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-brand-line">
                        <tr v-for="property in properties.data" :key="property.id">
                            <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-brand">
                                {{ property.id }}
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap">
                                <img
                                    :src="property.thumbnail || property.image || 'https://via.placeholder.com/50x50/15594F/F7F4EF?text=No+Image'"
                                    :alt="property.title"
                                    class="h-10 w-10 sm:h-12 sm:w-12 object-cover rounded"
                                    width="48"
                                    height="48"
                                    loading="lazy"
                                    decoding="async"
                                >
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4">
                            <Link :href="`/catalog/${property.slug}`">
                                <div class="text-xs sm:text-sm font-medium text-brand">
                                    {{ property.title }}
                                </div>
                                <div class="text-[10px] sm:text-sm text-brand-muted">
                                    {{ property.address }}
                                </div>
                            </Link>
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm font-medium text-brand">
                                {{ formatPrice(property.price) }} ₽
                            </td>
                            <td class="hidden md:table-cell px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-xs sm:text-sm text-brand">
                                {{ property.type }}
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap">
                                <span 
                                    :class="['px-1.5 sm:px-2 py-0.5 sm:py-1 text-[8px] sm:text-xs font-semibold rounded-full', getStatusBadge(property.status)]"
                                >
                                    {{ property.status }}
                                </span>
                            </td>
                            <td class="px-3 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-right text-xs sm:text-sm font-medium">
                                <Link 
                                    :href="route('admin.properties.edit', property.slug)"
                                    class="text-brand hover:text-brand-forest mr-2 sm:mr-3"
                                >
                                    Редактировать
                                </Link>
                                <button 
                                    @click="deleteProperty(property)"
                                    class="text-red-600 hover:text-red-900"
                                >
                                    Удалить
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Мобильные карточки (показываем только на sm и меньше) -->
            <div class="sm:hidden divide-y divide-brand-line">
                <div 
                    v-for="property in properties.data" 
                    :key="property.id"
                    class="relative flex flex-col gap-2 px-4 py-4 hover:bg-brand-cream"
                >
                    <div class="flex justify-between items-start">
                        <div class="flex items-center gap-3">
                            <img
                                :src="property.thumbnail || property.image || 'https://via.placeholder.com/50x50/15594F/F7F4EF?text=No+Image'"
                                :alt="property.title"
                                class="h-14 w-14 object-cover rounded"
                                width="56"
                                height="56"
                                loading="lazy"
                                decoding="async"
                            >
                            <div>
                                <div class="text-sm font-medium text-brand">
                                    {{ property.title }}
                                </div>
                                <div class="text-xs text-brand-muted">
                                    {{ property.address }}
                                </div>
                                <div class="text-sm font-bold text-brand mt-1">
                                    {{ formatPrice(property.price) }} ₽
                                </div>
                            </div>
                        </div>
                        <button 
                            class="text-brand-muted hover:text-brand hover:bg-brand-sand rounded-2xl p-2 text-xl font-bold"
                            @click.stop="toggleActionMenu(property.id)"
                        >
                            ⋮
                        </button>
                    </div>
                    <div class="flex justify-between items-center pt-2 border-t border-brand-line">
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-brand-muted">ID: {{ property.id }}</span>
                            <span 
                                :class="['px-2 py-0.5 text-[10px] font-semibold rounded-full', getStatusBadge(property.status)]"
                            >
                                {{ property.status }}
                            </span>
                        </div>
                        <span class="text-xs text-brand-muted">{{ property.type }}</span>
                    </div>

                    <!-- Выпадающее меню действий (показывается при клике на три точки) -->
                    <div 
                        v-if="activeMenu === property.id"
                        class="absolute right-4 top-16 z-20 w-48 bg-white rounded-2xl shadow-xl border border-brand-line py-1"
                        @click.stop
                    >
                        <Link 
                            :href="route('admin.properties.edit', property.slug)"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm text-brand-ink hover:bg-brand-sand hover:text-brand transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Редактировать
                        </Link>
                        <Link 
                            :href="`/catalog/${property.slug}`"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm text-brand-ink hover:bg-brand-sand hover:text-brand transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            Просмотр
                        </Link>
                        <div class="border-t border-brand-line"></div>
                        <button 
                            @click="deleteProperty(property)"
                            class="flex items-center gap-3 w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            Удалить
                        </button>
                    </div>
                </div>
            </div>

            <!-- Пагинация -->
            <div v-if="properties.links" class="px-3 sm:px-6 py-3 sm:py-4 border-t border-brand-line">
                <div class="flex flex-col sm:flex-row justify-between items-center gap-3 sm:gap-0">
                    <div class="text-xs sm:text-sm text-brand-ink">
                        Показано {{ properties.from }} - {{ properties.to }} из {{ properties.total }}
                    </div>
                    <div class="flex flex-wrap justify-center gap-1 sm:gap-2">
                        <Link 
                            v-for="link in properties.links" 
                            :key="link.label"
                            :href="link.url || '#'"
                            class="px-2 sm:px-3 py-0.5 sm:py-1 rounded text-[10px] sm:text-sm"
                            :class="[
                                link.active ? 'bg-brand text-white' : 'bg-brand-sand hover:bg-brand-line',
                                !link.url ? 'opacity-50 cursor-not-allowed' : ''
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Клик вне меню для закрытия -->
        <div 
            v-if="activeMenu !== null"
            class="fixed inset-0 z-10"
            @click="closeMenu"
        ></div>
    </div>
</template>