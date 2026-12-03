<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AuthNotice from '@/Components/AuthNotice.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';

defineOptions({ name: 'HomeLeadSection' });

const page = usePage();
const user = page.props.auth?.user ?? null;

const leadForm = useForm({
    name: user?.name ?? '',
    email: user?.email ?? '',
    phone: user?.phone ?? '',
    message: '',
    consent: false,
});

const submitLead = () => {
    leadForm.post(route('leads.store'), {
        preserveScroll: true,
        onSuccess: () => leadForm.reset('message'),
    });
};
</script>

<template>
<section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
    <div class="overflow-hidden rounded-[2rem] border border-brand-line bg-white shadow-lg">
        <div class="grid lg:grid-cols-2">
            <div class="bg-brand-sand p-8 sm:p-12">
                <h2 class="text-3xl font-semibold text-brand sm:text-4xl">Поможем найти подходящий объект</h2>
                <p class="mt-4 max-w-lg text-sm leading-7 text-brand-muted">
                    Расскажите о ваших планах: бюджет, город и тип недвижимости. Мы свяжемся с вами и подберём варианты.
                </p>
                <div class="mt-8 space-y-4 text-sm text-brand-muted">
                    <p class="flex items-start gap-3">
                        <span class="mt-0.5 text-lg text-brand-gold">✓</span>
                        Учитываем ваш бюджет и параметры поиска
                    </p>
                    <p class="flex items-start gap-3">
                        <span class="mt-0.5 text-lg text-brand-gold">✓</span>
                        Отвечаем на заявки в рабочее время
                    </p>
                    <p class="flex items-start gap-3">
                        <span class="mt-0.5 text-lg text-brand-gold">✓</span>
                        Без спама и рассылок без вашего согласия
                    </p>
                </div>
            </div>

            <form class="space-y-5 p-8 sm:p-12" @submit.prevent="submitLead">
                <AuthNotice
                    v-if="leadForm.recentlySuccessful"
                    tone="success"
                    message="Заявка отправлена. Мы свяжемся с вами в ближайшее время."
                />

                <p class="flex items-center justify-end gap-1 text-sm text-brand-muted">
                    <span class="relative top-px text-danger-solid">*</span>
                    <span>– обязательное поле</span>
                </p>
                <div>
                    <InputLabel for="lead-name">
                        Как к вам обращаться <span class="text-danger-solid">*</span>
                    </InputLabel>
                    <input
                        id="lead-name"
                        v-model="leadForm.name"
                        type="text"
                        required
                        autocomplete="name"
                        placeholder="Например, Анна"
                        class="mt-2 w-full rounded-xl border-brand-line bg-brand-cream px-4 py-3 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold"
                    />
                    <InputError class="mt-2" :message="leadForm.errors.name" />
                </div>

                <div class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-[1fr_auto_1fr] sm:items-start">
                        <div>
                            <InputLabel for="lead-email">
                                Email <span class="text-danger-solid">*</span>
                            </InputLabel>
                            <input
                                id="lead-email"
                                v-model="leadForm.email"
                                type="email"
                                autocomplete="email"
                                placeholder="name@example.com"
                                class="mt-2 w-full rounded-xl border-brand-line bg-brand-cream px-4 py-3 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold"
                            />
                            <InputError class="mt-2" :message="leadForm.errors.email" />
                        </div>
                        <p class="hidden text-sm font-medium text-brand-soft sm:mt-11 sm:block">и/или</p>
                        <div>
                            <InputLabel for="lead-phone">
                                Телефон <span class="text-danger-solid">*</span>
                            </InputLabel>
                            <input
                                id="lead-phone"
                                v-model="leadForm.phone"
                                type="tel"
                                autocomplete="tel"
                                placeholder="+7 999 123-45-67"
                                class="mt-2 w-full rounded-xl border-brand-line bg-brand-cream px-4 py-3 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold"
                            />
                            <InputError class="mt-2" :message="leadForm.errors.phone" />
                        </div>
                    </div>
                    <p class="text-sm text-brand-soft sm:hidden">Укажите email и/или телефон.</p>
                </div>

                <div>
                    <InputLabel for="lead-message" value="Что ищете" />
                    <textarea
                        id="lead-message"
                        v-model="leadForm.message"
                        rows="4"
                        placeholder="Например, двухкомнатная квартира до 10 млн ₽"
                        class="mt-2 w-full rounded-xl border-brand-line bg-brand-cream px-4 py-3 text-sm shadow-sm focus:border-brand-gold focus:ring-brand-gold"
                    ></textarea>
                    <InputError class="mt-2" :message="leadForm.errors.message" />
                </div>

                <div>
                    <label class="flex items-start gap-3 text-sm leading-6 text-brand-muted">
                        <Checkbox v-model:checked="leadForm.consent" class="mt-1" />
                        <span>
                            Я согласен на обработку персональных данных и ознакомлен с
                            <Link :href="route('privacy')" class="text-brand underline">политикой конфиденциальности</Link>
                            <span class="text-danger-solid"> *</span>.
                        </span>
                    </label>
                    <InputError class="mt-2" :message="leadForm.errors.consent" />
                </div>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-brand-gold px-6 py-3.5 text-sm font-semibold text-brand transition hover:bg-brand-gold-light disabled:opacity-50"
                    :disabled="leadForm.processing"
                >
                    Отправить заявку
                </button>
            </form>
        </div>
    </div>
</section>
</template>
