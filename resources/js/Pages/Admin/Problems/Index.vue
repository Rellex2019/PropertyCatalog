<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    issues: Object,
    counts: Object,
    filters: Object,
});

const filterForm = useForm({
    show_hidden: !!props.filters?.show_hidden,
    severity: props.filters?.severity || '',
    search: props.filters?.search || '',
});

const applyFilters = () => {
    filterForm.get(route('admin.problems.index'), { preserveState: true, preserveScroll: true, replace: true });
};

const scan = (force = false) => {
    router.post(route('admin.problems.scan'), { force: force ? 1 : 0 }, { preserveScroll: true });
};

const hideIssue = (id) => router.patch(route('admin.problems.hide', id), {}, { preserveScroll: true });
const unhideIssue = (id) => router.patch(route('admin.problems.unhide', id), {}, { preserveScroll: true });
const hideWarnings = () => router.post(route('admin.problems.hide-all'), { severity: 'warning' }, { preserveScroll: true });

const severityLabel = (s) => s === 'critical' ? 'Критично' : 'Предупреждение';
const severityClass = (s) => s === 'critical'
    ? 'bg-red-100 text-red-700 ring-red-200'
    : 'bg-amber-100 text-amber-800 ring-amber-200';
</script>

<template>
    <div>
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-brand">Проблемы</h1>
                <p class="mt-1 text-sm text-brand-muted">Журнал проблем объектов. Предупреждения можно скрывать, критичные лучше исправлять.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="site-btn-outline" @click="scan(false)">Сканировать</button>
                <button type="button" class="site-btn-primary" @click="scan(true)">Принудительно (показать скрытые)</button>
            </div>
        </div>

        <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="site-card p-4"><div class="text-xs text-brand-muted">Критичные</div><div class="mt-1 text-2xl font-semibold text-red-600">{{ counts.critical }}</div></div>
            <div class="site-card p-4"><div class="text-xs text-brand-muted">Предупреждения</div><div class="mt-1 text-2xl font-semibold text-amber-600">{{ counts.warning }}</div></div>
            <div class="site-card p-4"><div class="text-xs text-brand-muted">Скрытые</div><div class="mt-1 text-2xl font-semibold text-brand">{{ counts.hidden }}</div></div>
            <div class="site-card p-4"><div class="text-xs text-brand-muted">Всего записей</div><div class="mt-1 text-2xl font-semibold text-brand">{{ counts.total }}</div></div>
        </div>

        <div class="site-card mb-4 p-4">
            <form class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_180px_auto_auto_auto] md:items-end" @submit.prevent="applyFilters">
                <div>
                    <label class="block text-xs font-medium text-brand-muted mb-1">Поиск</label>
                    <input v-model="filterForm.search" type="text" class="site-input" placeholder="Объект, адрес, текст проблемы" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-brand-muted mb-1">Важность</label>
                    <select v-model="filterForm.severity" class="site-input">
                        <option value="">Все</option>
                        <option value="critical">Критичные</option>
                        <option value="warning">Предупреждения</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 pb-2 text-sm text-brand-ink">
                    <input v-model="filterForm.show_hidden" type="checkbox" class="rounded border-brand-line text-brand" />
                    Показать скрытые
                </label>
                <button type="submit" class="site-btn-outline">Применить</button>
                <button type="button" class="rounded-xl border border-amber-200 px-4 py-2 text-sm text-amber-800 hover:bg-amber-50" @click="hideWarnings">Скрыть все предупреждения</button>
            </form>
        </div>

        <div class="site-card overflow-hidden">
            <div v-if="!issues.data?.length" class="p-8 text-center text-brand-muted">Проблем не найдено. Нажмите «Сканировать».</div>
            <div v-else class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-brand-sand/60 text-left text-brand-muted">
                        <tr>
                            <th class="px-4 py-3 font-medium">Важность</th>
                            <th class="px-4 py-3 font-medium">Объект</th>
                            <th class="px-4 py-3 font-medium">Проблема</th>
                            <th class="px-4 py-3 font-medium">Обнаружено</th>
                            <th class="px-4 py-3 font-medium">Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="issue in issues.data" :key="issue.id" class="border-t border-brand-line align-top" :class="issue.is_hide ? 'opacity-60' : ''">
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium ring-1" :class="severityClass(issue.severity)">{{ severityLabel(issue.severity) }}</span>
                                <div v-if="issue.is_hide" class="mt-1 text-xs text-brand-muted">Скрыто</div>
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="issue.property" class="font-medium text-brand">
                                    <Link :href="route('admin.properties.edit', issue.property.slug)" class="hover:underline">#{{ issue.property.id }} {{ issue.property.title }}</Link>
                                </div>
                                <div v-else class="text-brand-muted">Объект удалён</div>
                                <div v-if="issue.property" class="mt-1 text-xs text-brand-muted">{{ issue.property.city }}<span v-if="issue.property.address">, {{ issue.property.address }}</span></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-brand-ink">{{ issue.title }}</div>
                                <div class="mt-1 text-brand-muted">{{ issue.message }}</div>
                                <div class="mt-1 text-xs text-brand-soft">Код: {{ issue.code }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-brand-muted">{{ issue.last_seen_at || '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <Link v-if="issue.property" :href="route('admin.properties.edit', issue.property.slug)" class="rounded-lg border border-brand-line px-3 py-1.5 text-xs hover:bg-brand-sand">Открыть</Link>
                                    <button v-if="!issue.is_hide && issue.severity !== 'critical'" type="button" class="rounded-lg border border-amber-200 px-3 py-1.5 text-xs text-amber-800 hover:bg-amber-50" @click="hideIssue(issue.id)">Скрыть</button>
                                    <button v-if="issue.is_hide" type="button" class="rounded-lg border border-brand-line px-3 py-1.5 text-xs hover:bg-brand-sand" @click="unhideIssue(issue.id)">Вернуть</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="issues.links?.length > 3" class="flex flex-wrap gap-2 border-t border-brand-line p-4">
                <template v-for="(link, i) in issues.links" :key="i">
                    <Link v-if="link.url" :href="link.url" class="rounded-lg px-3 py-1.5 text-sm" :class="link.active ? 'bg-brand text-white' : 'border border-brand-line text-brand hover:bg-brand-sand'" v-html="link.label" />
                    <span v-else class="rounded-lg px-3 py-1.5 text-sm text-brand-soft" v-html="link.label" />
                </template>
            </div>
        </div>
    </div>
</template>
