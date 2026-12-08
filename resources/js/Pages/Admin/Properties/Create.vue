<script setup>
import { computed, ref, watch } from 'vue';
import { useForm, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import InputError from '@/Components/InputError.vue';
import FieldHint from '@/Components/FieldHint.vue';
import ImageCropperModal from '@/Components/ImageCropperModal.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    types: Array,
    statuses: Array,
    amenitiesList: Array,
    regions: { type: Array, default: () => [] },
});

const defaultSettings = () => ({ width: 1200, height: 800, object_position: '50% 50%', frame_x: null, frame_y: null, frame_w: null, frame_h: null, is_main: false });

const form = useForm({
    title: '',
    seo_title: '',
    description: '',
    price: '',
    discount_price: '',
    currency: '₽',
    address: '',
    region: 'Калининградская область',
    city: '',
    area: '',
    land_area: '',
    rooms: '',
    floor: '',
    total_floors: '',
    type: '',
    status: 'Продается',
    images: [],
    images_settings: [],
    is_featured: false,
    is_active: true,
    amenities: [],
    published_at: new Date().toISOString().split('T')[0],
});

const submitting = ref(false);
const errors = ref({});
const localErrors = ref({});
const amenitiesInput = ref('');
const imagePreviews = ref([]);
const cropper = ref({ show: false, index: -1, src: '', title: '' });

const allErrors = computed(() => ({ ...errors.value, ...localErrors.value }));
const errorFor = (field) => {
    const value = allErrors.value[field];
    return Array.isArray(value) ? String(value[0] ?? '') : String(value ?? '');
};
const normalizeAmenities = (input) => (!input || !input.trim()) ? [] : input.split(',').map((item) => item.trim()).filter(Boolean);
const checkFormating = (event) => {
    const value = event.target.value;
    amenitiesInput.value = value;
    const regex = /^[\p{L}\p{N}\s.,()\-\/]+(?:\s*,\s*[\p{L}\p{N}\s.,()\-\/]+)*\s*,?\s*$/u;
    if (value === '' || regex.test(value)) { localErrors.value = {}; form.amenities = normalizeAmenities(value); }
    else { localErrors.value = { amenities: 'Неверный формат: разделяйте удобства запятой.' }; form.amenities = []; }
};

const markMain = (index) => {
    form.images_settings = form.images_settings.map((s, i) => ({ ...s, is_main: i === index }));
    if (form.images_settings[index]) form.images_settings[index].is_main = true;
};

const handleImagesUpload = async (event) => {
    const files = Array.from(event.target.files || []);
    if (!files.length) return;
    const start = form.images.length;
    files.forEach((file) => form.images.push(file));
    files.forEach(() => form.images_settings.push(defaultSettings()));
    if (!form.images_settings.some(s => s.is_main) && form.images_settings.length) form.images_settings[0].is_main = true;

    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        const dataUrl = await new Promise((resolve) => { const r = new FileReader(); r.onload = (e) => resolve(String(e.target?.result || '')); r.readAsDataURL(file); });
        imagePreviews.value[start + i] = dataUrl;
    }
    event.target.value = '';
};

const removeImage = (index) => {
    const wasMain = !!form.images_settings[index]?.is_main;
    form.images.splice(index, 1);
    form.images_settings.splice(index, 1);
    imagePreviews.value.splice(index, 1);
    if (wasMain && form.images_settings.length) form.images_settings[0].is_main = true;
};
const moveImage = (index, dir) => {
    const next = index + dir;
    if (next < 0 || next >= form.images.length) return;
    const swap = (arr) => { const copy = [...arr]; const [item] = copy.splice(index, 1); copy.splice(next, 0, item); return copy; };
    form.images = swap(form.images);
    form.images_settings = swap(form.images_settings);
    imagePreviews.value = swap(imagePreviews.value);
};
const openCropper = (index) => {
    cropper.value = { show: true, index, src: imagePreviews.value[index], title: index === mainIndex.value ? 'Кадрирование главного фото' : 'Кадрирование фото' };
};
const applyCrop = ({ object_position, width, height, frame_x = null, frame_y = null, frame_w = null, frame_h = null }) => {
    const i = cropper.value.index;
    if (i < 0 || !form.images_settings[i]) return;
    form.images_settings[i] = { ...form.images_settings[i], object_position, width, height, frame_x, frame_y, frame_w, frame_h };
    cropper.value.show = false;
};
const mainIndex = computed(() => {
    const idx = form.images_settings.findIndex(s => s && s.is_main);
    return idx >= 0 ? idx : 0;
});

const submit = () => {
    submitting.value = true;
    errors.value = {}; localErrors.value = {};
    if (form.images.length && !form.images_settings.some(s => s.is_main)) form.images_settings[0].is_main = true;
    const formData = new FormData();
    Object.keys(form).forEach((key) => {
        if (key === 'images') {
            form.images.forEach((file, index) => { if (file instanceof File) formData.append(`images[${index}]`, file); });
        } else if (key === 'images_settings') {
            form.images_settings.forEach((s, index) => {
                formData.append(`images_settings[${index}][width]`, String(s.width ?? 1200));
                formData.append(`images_settings[${index}][height]`, String(s.height ?? 800));
                formData.append(`images_settings[${index}][object_position]`, s.object_position || '50% 50%');
                if (s.frame_x !== null && s.frame_x !== undefined) formData.append(`images_settings[${index}][frame_x]`, String(s.frame_x));
                if (s.frame_y !== null && s.frame_y !== undefined) formData.append(`images_settings[${index}][frame_y]`, String(s.frame_y));
                if (s.frame_w !== null && s.frame_w !== undefined) formData.append(`images_settings[${index}][frame_w]`, String(s.frame_w));
                if (s.frame_h !== null && s.frame_h !== undefined) formData.append(`images_settings[${index}][frame_h]`, String(s.frame_h));
                formData.append(`images_settings[${index}][is_main]`, s.is_main ? '1' : '0');
                formData.append(`images_settings[${index}][sort_order]`, String(index));
            });
        } else if (key === 'amenities') {
            form.amenities.forEach((item, index) => formData.append(`amenities[${index}]`, item));
        } else if (typeof form[key] === 'boolean') {
            formData.append(key, form[key] ? '1' : '0');
        } else {
            formData.append(key, form[key] ?? '');
        }
    });
    formData.append('main_new_image_index', String(mainIndex.value));

    router.post(route('admin.properties.store'), formData, {
        preserveState: true,
        preserveScroll: false,
        onFinish: () => { submitting.value = false; },
        onError: (err) => { errors.value = err; window.scrollTo({ top: 0, behavior: 'smooth' }); },
    });
};
</script>

<template>
    <div>
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-brand">Добавить объект</h1>
            <Link :href="route('admin.properties.index')" class="site-btn-outline">Назад к списку</Link>
        </div>

        <div class="site-card p-6">
            <form @submit.prevent="submit" enctype="multipart/form-data">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-brand-ink">Название *</label>
                        <input id="title" v-model="form.title" type="text" required class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('title')" />
                    </div>

                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-brand-ink">SEO-заголовок <span class="ml-1 text-xs font-normal text-brand-muted">(необязательно, генерируется автоматически)</span></label>
                        <input id="seo_title" v-model="form.seo_title" type="text" maxlength="255" class="site-input mt-1" placeholder="Например: Купить 2-комн. квартиру 54 м² в Калининграде" />
                        <p class="mt-1 text-xs text-brand-muted">Отображается в title вкладки браузера и в поисковой выдаче.</p>
                        <InputError class="mt-2" :message="errorFor('seo_title')" />
                    </div>

                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-brand-ink">Описание</label>
                        <textarea id="description" v-model="form.description" rows="4" class="site-input mt-1"></textarea>
                        <InputError class="mt-2" :message="errorFor('description')" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Цена *</label>
                        <input id="price" v-model="form.price" type="number" required min="0" step="0.01" class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('price')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Валюта</label>
                        <select id="currency" v-model="form.currency" class="site-input mt-1">
                            <option value="₽">₽</option><option value="$">$</option><option value="€">€</option>
                        </select>
                        <InputError class="mt-2" :message="errorFor('currency')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Цена со скидкой</label>
                        <input id="discount_price" v-model="form.discount_price" type="number" min="0" step="0.01" class="site-input mt-1" placeholder="Например: 4500000" />
                        <p class="mt-1 text-xs text-brand-muted">Необязательно. Должна быть ниже обычной цены. На сайте старая цена будет зачёркнута, процент скидки посчитается автоматически.</p>
                        <InputError class="mt-2" :message="errorFor('discount_price')" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Регион *</label>
                        <input id="region" v-model="form.region" type="text" required list="russia-regions-create" class="site-input mt-1" />
                        <datalist id="russia-regions-create"><option v-for="r in regions" :key="r" :value="r" /></datalist>
                        <InputError class="mt-2" :message="errorFor('region')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Город *</label>
                        <input id="city" v-model="form.city" type="text" required class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('city')" />
                    </div>

                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-brand-ink">Адрес *</label>
                        <input id="address" v-model="form.address" type="text" required class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('address')" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Площадь объекта (м²)</label>
                        <input id="area" v-model="form.area" type="number" min="0" step="0.1" class="site-input mt-1" placeholder="Например: 54.5" />
                        <p class="mt-1 text-xs text-brand-muted">Заполните площадь объекта или площадь участка (хотя бы одно поле обязательно). Если не заполнено — на сайте не показывается.</p>
                        <InputError class="mt-2" :message="errorFor('area')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Площадь участка (м²)</label>
                        <input id="land_area" v-model="form.land_area" type="number" min="0" step="0.01" class="site-input mt-1" placeholder="Например: 6" />
                        <p class="mt-1 text-xs text-brand-muted">Необязательно. Если не заполнено — на карточке не показывается.</p>
                        <InputError class="mt-2" :message="errorFor('land_area')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Комнат *</label>
                        <input id="rooms" v-model="form.rooms" type="number"  min="0" class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('rooms')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Этаж *</label>
                        <input id="floor" v-model="form.floor" type="number" required min="0" class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('floor')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Этажей в доме *</label>
                        <input id="total_floors" v-model="form.total_floors" type="number" required min="1" class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('total_floors')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Тип *</label>
                        <select id="type" v-model="form.type" required class="site-input mt-1">
                            <option value="">Выберите тип</option>
                            <option v-for="type in props.types" :key="type" :value="type">{{ type }}</option>
                        </select>
                        <InputError class="mt-2" :message="errorFor('type')" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Статус *</label>
                        <select id="status" v-model="form.status" required class="site-input mt-1">
                            <option v-for="status in props.statuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                        <InputError class="mt-2" :message="errorFor('status')" />
                    </div>

                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-brand-ink">Удобства</label>
                        <input id="amenities" v-model="amenitiesInput" type="text" @input="checkFormating" class="site-input mt-1" placeholder="Балкон, Лифт, Паркинг" />
                        <FieldHint :show="amenitiesInput.length > 0">Удобства через запятую.</FieldHint>
                        <InputError class="mt-2" :message="errorFor('amenities')" />
                    </div>

                    <div class="col-span-2 flex flex-wrap gap-6">
                        <label class="flex items-center"><input id="is_featured" v-model="form.is_featured" type="checkbox" class="rounded border-brand-line text-brand" /><span class="ml-2 text-sm text-brand-ink">Избранное</span></label>
                        <label class="flex items-center"><input id="is_active" v-model="form.is_active" type="checkbox" class="rounded border-brand-line text-brand" /><span class="ml-2 text-sm text-brand-ink">Активно</span></label>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-brand-ink">Дата публикации</label>
                        <input id="published_at" v-model="form.published_at" type="date" class="site-input mt-1" />
                        <InputError class="mt-2" :message="errorFor('published_at')" />
                    </div>

                    <div class="col-span-2 rounded-2xl border border-brand-line p-4">
                        <label class="block text-sm font-medium text-brand-ink">Фотографии объекта</label>
                        <input id="images" type="file" accept="image/*" multiple class="mt-2 block w-full text-sm" @change="handleImagesUpload" />
                        <p class="mt-1 text-xs text-brand-muted">Добавьте фото одним выбором. В списке можно выбрать главное, изменить порядок и кадрировать.</p>
                        <InputError class="mt-2" :message="errorFor('images')" />

                        <div v-if="imagePreviews.length" class="mt-4 space-y-4">
                            <div v-for="(preview, index) in imagePreviews" :key="index" class="grid gap-4 rounded-xl border border-brand-line p-3 md:grid-cols-[180px_1fr_auto]">
                                <img :src="preview" class="h-32 w-full rounded border object-cover" :style="{ objectPosition: form.images_settings[index]?.object_position || '50% 50%' }" />
                                <div class="space-y-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <label class="inline-flex items-center gap-2 text-sm font-medium text-brand-ink">
                                            <input type="radio" name="main_new_image" :checked="!!form.images_settings[index]?.is_main" @change="markMain(index)" />
                                            Главное фото
                                        </label>
                                        <span v-if="form.images_settings[index]?.is_main" class="rounded-full bg-brand-cream px-2 py-1 text-xs text-brand">Будет на обложке</span>
                                    </div>
                                    <div class="text-xs text-brand-muted">Позиция кадра: {{ form.images_settings[index]?.object_position || '50% 50%' }}</div>
                                    <button type="button" class="rounded-lg border border-brand-line px-3 py-2 text-sm hover:bg-brand-sand" @click="openCropper(index)">Кадрировать</button>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <button type="button" class="rounded border px-2 py-1 text-xs" @click="moveImage(index, -1)">Вверх</button>
                                    <button type="button" class="rounded border px-2 py-1 text-xs" @click="moveImage(index, 1)">Вниз</button>
                                    <button type="button" class="rounded border border-red-200 px-2 py-1 text-xs text-red-600" @click="removeImage(index)">Удалить</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-4 border-t border-brand-line pt-6">
                    <Link :href="route('admin.properties.index')" class="site-btn-outline">Отмена</Link>
                    <button type="submit" :disabled="submitting" class="rounded-xl bg-brand px-4 py-2 text-white hover:bg-brand-forest disabled:opacity-50">
                        {{ submitting ? 'Сохранение...' : 'Сохранить' }}
                    </button>
                </div>
            </form>
        </div>

        <ImageCropperModal
            :show="cropper.show"
            :src="cropper.src"
            :title="cropper.title"
            :initial-object-position="cropper.index >= 0 ? (form.images_settings[cropper.index]?.object_position || '50% 50%') : '50% 50%'"
            :initial-width="cropper.index >= 0 ? Number(form.images_settings[cropper.index]?.width || 1200) : 1200"
            :initial-height="cropper.index >= 0 ? Number(form.images_settings[cropper.index]?.height || 800) : 800"
            :initial-frame-x="cropper.index >= 0 ? form.images_settings[cropper.index]?.frame_x : null"
            :initial-frame-y="cropper.index >= 0 ? form.images_settings[cropper.index]?.frame_y : null"
            :initial-frame-w="cropper.index >= 0 ? form.images_settings[cropper.index]?.frame_w : null"
            :initial-frame-h="cropper.index >= 0 ? form.images_settings[cropper.index]?.frame_h : null"
            @close="cropper.show = false"
            @apply="applyCrop"
        />
    </div>
</template>
