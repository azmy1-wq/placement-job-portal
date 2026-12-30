<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import Pagination from '@/Components/Pagination.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, onUnmounted, reactive, ref } from 'vue';

const props = defineProps({
    candidates: { type: Object, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
});

const TYPING_DELAY = 350;

const form = reactive({
    q: props.filters.q ?? '',
    city: props.filters.city ?? '',
    min_experience: props.filters.min_experience ?? '',
    skills: [...props.filters.skills],
});

const loading = ref(false);
let timer = null;

const hasCriteria = computed(
    () => Boolean(form.q.trim() || form.city || form.min_experience) || form.skills.length > 0,
);
const selectedSkills = computed(() => props.options.skills.filter(({ id }) => form.skills.includes(id)));
const otherSkills = computed(() => props.options.skills.filter(({ id }) => !form.skills.includes(id)));

// A shared link can name a city where nobody is searchable any more. It must still show as selected.
const cities = computed(() =>
    form.city && !props.options.cities.includes(form.city)
        ? [form.city, ...props.options.cities]
        : props.options.cities,
);

/** The URL holds the filters in use, and any change starts again at page 1. */
const search = ({ replace = false } = {}) => {
    clearTimeout(timer);

    const query = Object.fromEntries(
        Object.entries({ ...form, q: form.q.trim() }).filter(([, value]) => value !== '' && value.length !== 0),
    );

    router.get(route('employer.candidates.index'), query, {
        only: ['candidates', 'filters'],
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

const addSkill = (event) => {
    form.skills.push(Number(event.target.value));
    event.target.value = '';
    search();
};

const removeSkill = (id) => {
    form.skills = form.skills.filter((skill) => skill !== id);
    search();
};

const clearAll = () => {
    Object.assign(form, { q: '', city: '', min_experience: '', skills: [] });
    search();
};

onUnmounted(() => clearTimeout(timer));
</script>

<template>
    <Head title="Find candidates" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Find candidates</h1>
            <p class="mt-1 text-sm text-gray-600">Only people who chose to be found by employers appear here.</p>
        </template>

        <div class="py-6 lg:py-8">
            <form role="search" class="rounded-lg bg-white p-4 shadow-sm sm:p-6" @submit.prevent="search()">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <FormField
                        id="q"
                        v-model="form.q"
                        type="search"
                        label="Keyword"
                        maxlength="100"
                        autocomplete="off"
                        placeholder="Headline, bio or skill"
                        @input="searchAfterTyping"
                    />
                    <FormField id="city" v-model="form.city" as="select" label="City" @change="search()">
                        <option value="">Any city</option>
                        <option v-for="city in cities" :key="city" :value="city">{{ city }}</option>
                    </FormField>
                    <FormField
                        id="min_experience"
                        v-model="form.min_experience"
                        type="number"
                        min="0"
                        max="60"
                        label="Minimum years of experience"
                        @input="searchAfterTyping"
                    />
                    <FormField
                        id="skill"
                        model-value=""
                        as="select"
                        label="Skills (all required)"
                        :disabled="form.skills.length >= 10"
                        @change="addSkill"
                    >
                        <option value="">Add a skill</option>
                        <option v-for="skill in otherSkills" :key="skill.id" :value="skill.id">{{ skill.name }}</option>
                    </FormField>
                </div>

                <ul v-if="selectedSkills.length" class="mt-4 flex flex-wrap gap-2" aria-label="Selected skills">
                    <li v-for="skill in selectedSkills" :key="skill.id">
                        <button
                            type="button"
                            class="inline-flex min-h-9 items-center gap-1 rounded-full bg-indigo-50 ps-3 pe-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                            @click="removeSkill(skill.id)"
                        >
                            <span class="sr-only">Remove</span>
                            {{ skill.name }}
                            <AppIcon name="close" class="!h-4 !w-4" />
                        </button>
                    </li>
                </ul>
            </form>

            <div class="mt-6 flex min-h-8 items-center justify-between gap-4 text-sm">
                <p class="text-gray-600" role="status">
                    <template v-if="candidates.meta.total">
                        {{ candidates.meta.from }}–{{ candidates.meta.to }} of {{ candidates.meta.total }}
                        {{ candidates.meta.total === 1 ? 'candidate' : 'candidates' }}
                    </template>
                    <template v-else>No candidates found</template>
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
                <ul v-if="candidates.data.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <li
                        v-for="candidate in candidates.data"
                        :key="candidate.id"
                        class="min-w-0 break-words rounded-lg bg-white p-4 shadow-sm sm:p-6"
                    >
                        <h2 class="font-semibold text-gray-900">{{ candidate.name }}</h2>
                        <p class="text-sm text-gray-900">{{ candidate.headline }}</p>
                        <p class="mt-1 text-sm text-gray-600">
                            <template v-if="candidate.city">{{ candidate.city }}, </template>
                            {{ candidate.years_experience }}
                            {{ candidate.years_experience === 1 ? 'year' : 'years' }} of experience
                        </p>
                        <p v-if="candidate.bio" class="mt-3 text-sm text-gray-600">{{ candidate.bio }}</p>
                        <ul v-if="candidate.skills.length" class="mt-3 flex flex-wrap gap-1.5" aria-label="Skills">
                            <li
                                v-for="skill in candidate.skills"
                                :key="skill"
                                class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700"
                            >
                                {{ skill }}
                            </li>
                        </ul>
                    </li>
                </ul>
                <EmptyState
                    v-else-if="hasCriteria"
                    title="No candidate matches your search"
                    description="Try fewer words, or remove a filter."
                >
                    <SecondaryButton @click="clearAll">Clear all</SecondaryButton>
                </EmptyState>
                <EmptyState v-else title="Nobody is searchable yet" description="Candidates appear here once they opt in." />
            </div>

            <Pagination :links="candidates.links" :meta="candidates.meta" />
        </div>
    </AuthenticatedLayout>
</template>
