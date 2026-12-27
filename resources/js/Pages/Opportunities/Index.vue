<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import Pagination from '@/Components/Pagination.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { label } from '@/Composables/useLabels';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, onUnmounted, reactive, ref } from 'vue';
import OpportunityCard from './Partials/OpportunityCard.vue';

const props = defineProps({
    opportunities: { type: Object, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
});

const TYPING_DELAY = 350;

const form = reactive({
    q: props.filters.q ?? '',
    work_mode: props.filters.work_mode ?? '',
    type: props.filters.type ?? '',
    city: props.filters.city ?? '',
});

const loading = ref(false);
const showFilters = ref(false);
let timer = null;

const activeFilters = computed(
    () => [form.work_mode, form.type, form.city].filter(Boolean).length,
);
const hasCriteria = computed(() => activeFilters.value > 0 || form.q.trim() !== '');

// A shared link can name a city that has no open offer any more. It must still show as selected.
const cities = computed(() =>
    form.city && !props.options.cities.includes(form.city)
        ? [form.city, ...props.options.cities]
        : props.options.cities,
);

/**
 * The URL is the source of truth: only the filters in use go in it, and any change starts again at page 1.
 * Typing replaces the history entry, so Back does not step through every keystroke.
 */
const search = ({ replace = false } = {}) => {
    clearTimeout(timer);

    const query = Object.fromEntries(
        Object.entries({ ...form, q: form.q.trim() }).filter(([, value]) => value !== ''),
    );

    router.get(route('opportunities.index'), query, {
        only: ['opportunities', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace,
        onStart: () => (loading.value = true),
        onFinish: ({ cancelled }) => {
            // A newer search cancels this one and is still loading.
            if (!cancelled) {
                loading.value = false;
            }
        },
    });
};

const searchAfterTyping = () => {
    clearTimeout(timer);
    timer = setTimeout(() => search({ replace: true }), TYPING_DELAY);
};

const clearAll = () => {
    Object.assign(form, { q: '', work_mode: '', type: '', city: '' });
    search();
};

onUnmounted(() => clearTimeout(timer));
</script>

<template>
    <Head title="Opportunities" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl py-6 lg:py-8">
            <h1 class="text-2xl font-semibold text-gray-900">Find an opportunity</h1>

            <form
                role="search"
                class="mt-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200"
                @submit.prevent="search()"
            >
                <label for="q" class="sr-only">Search by job title, skill or company</label>
                <div class="flex flex-col gap-2">
                    <div class="relative min-w-0 flex-1">
                        <AppIcon name="search" class="pointer-events-none absolute left-3 top-3 text-gray-500" />
                        <input
                            id="q"
                            v-model="form.q"
                            type="search"
                            maxlength="100"
                            autocomplete="off"
                            placeholder="Job title, skill or company"
                            class="block h-11 w-full rounded-md border-gray-300 ps-10 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            @input="searchAfterTyping"
                        />
                    </div>
                    <SecondaryButton
                        class="min-h-11 justify-center sm:hidden"
                        :aria-expanded="showFilters"
                        aria-controls="filters"
                        @click="showFilters = !showFilters"
                    >
                        Filters<template v-if="activeFilters"> ({{ activeFilters }})</template>
                    </SecondaryButton>
                </div>

                <div
                    id="filters"
                    class="mt-4 gap-4 sm:grid sm:grid-cols-3"
                    :class="showFilters ? 'grid' : 'hidden'"
                >
                    <FormField id="work_mode" v-model="form.work_mode" as="select" label="Work mode" @change="search()">
                        <option value="">Any work mode</option>
                        <option v-for="mode in options.work_modes" :key="mode" :value="mode">{{ label(mode) }}</option>
                    </FormField>
                    <FormField id="city" v-model="form.city" as="select" label="City" @change="search()">
                        <option value="">Any city</option>
                        <option v-for="city in cities" :key="city" :value="city">{{ city }}</option>
                    </FormField>
                    <FormField id="type" v-model="form.type" as="select" label="Job type" @change="search()">
                        <option value="">Any type</option>
                        <option v-for="type in options.types" :key="type" :value="type">{{ label(type) }}</option>
                    </FormField>
                </div>
            </form>

            <div class="mt-6 flex min-h-8 items-center justify-between gap-4 text-sm">
                <p class="text-gray-600" role="status">
                    <template v-if="opportunities.meta.total">
                        {{ opportunities.meta.from }}–{{ opportunities.meta.to }} of {{ opportunities.meta.total }}
                        {{ opportunities.meta.total === 1 ? 'opportunity' : 'opportunities' }}
                    </template>
                    <template v-else>No opportunities found</template>
                </p>
                <button
                    v-if="hasCriteria"
                    type="button"
                    class="rounded px-1 py-1.5 font-medium text-indigo-600 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    @click="clearAll"
                >
                    Clear all
                </button>
            </div>

            <div class="mt-2 transition-opacity" :class="{ 'opacity-50': loading }" :aria-busy="loading">
                <ul v-if="opportunities.data.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <li v-for="opportunity in opportunities.data" :key="opportunity.id" class="min-w-0">
                        <OpportunityCard :opportunity="opportunity" />
                    </li>
                </ul>
                <EmptyState
                    v-else-if="hasCriteria"
                    title="No opportunity matches your search"
                    description="Try fewer words, or remove a filter."
                >
                    <SecondaryButton @click="clearAll">Clear all</SecondaryButton>
                </EmptyState>
                <EmptyState v-else title="Nothing is open right now" description="New opportunities will show up here." />
            </div>

            <Pagination :links="opportunities.links" :meta="opportunities.meta" />
        </div>
    </PublicLayout>
</template>
