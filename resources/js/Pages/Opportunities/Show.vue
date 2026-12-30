<script setup>
import PageCard from '@/Components/PageCard.vue';
import { formatDate, formatSalary } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import ApplyModal from './Partials/ApplyModal.vue';
import ApplyPanel from './Partials/ApplyPanel.vue';

const props = defineProps({
    opportunity: { type: Object, required: true },
    apply: { type: Object, required: true },
});

const applying = ref(false);

const canApply = computed(() => props.apply.state === 'open');

const facts = computed(() =>
    [
        ['Job type', label(props.opportunity.type)],
        ['Work mode', label(props.opportunity.work_mode)],
        ['City', props.opportunity.city],
        ['Salary', formatSalary(props.opportunity)],
        [
            'Experience',
            props.opportunity.min_years_experience
                ? `${props.opportunity.min_years_experience}+ years`
                : 'None required',
        ],
        ['Posted', props.opportunity.published_at && formatDate(props.opportunity.published_at)],
    ].filter(([, value]) => value),
);

const skillGroups = computed(() =>
    [
        { title: 'Required skills', skills: props.opportunity.skills.filter((skill) => skill.is_required) },
        { title: 'Nice to have', skills: props.opportunity.skills.filter((skill) => !skill.is_required) },
    ].filter(({ skills }) => skills.length),
);

// "Apply Now" sends a guest to the login page, which comes back here with ?apply=1.
onMounted(() => {
    applying.value = canApply.value && new URLSearchParams(window.location.search).has('apply');
});
</script>

<template>
    <Head :title="opportunity.title" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl py-6 lg:py-8">
            <Link
                :href="route('opportunities.index')"
                class="inline-block rounded py-1 text-sm font-medium text-indigo-600 hover:underline"
            >
                All opportunities
            </Link>
            <h1 class="mt-2 break-words text-2xl font-semibold text-gray-900">{{ opportunity.title }}</h1>
            <p class="mt-1 break-words text-gray-600">
                <Link
                    v-if="opportunity.company.slug"
                    :href="route('companies.show', opportunity.company.slug)"
                    class="hover:underline"
                >
                    {{ opportunity.company.name }}
                </Link>
                <template v-else>{{ opportunity.company.name }}</template>
            </p>

            <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
                <!-- First on a phone, so the deadline and the button do not need scrolling. -->
                <ApplyPanel
                    :key="opportunity.deadline_at"
                    :opportunity="opportunity"
                    :apply="apply"
                    class="lg:sticky lg:top-6 lg:order-last"
                    @open="applying = true"
                />

                <div class="min-w-0 space-y-6 lg:col-span-2">
                    <PageCard title="About the role">
                        <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                            <div v-for="[name, value] in facts" :key="name" class="min-w-0">
                                <dt class="text-gray-600">{{ name }}</dt>
                                <dd class="mt-0.5 break-words font-medium text-gray-900">{{ value }}</dd>
                            </div>
                        </dl>
                        <p class="mt-6 whitespace-pre-line break-words text-gray-800">{{ opportunity.description }}</p>
                    </PageCard>

                    <PageCard v-if="skillGroups.length" title="Skills">
                        <div v-for="{ title, skills } in skillGroups" :key="title" class="mt-4 first-of-type:mt-0">
                            <h3 class="text-sm font-medium text-gray-900">{{ title }}</h3>
                            <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                                <li
                                    v-for="skill in skills"
                                    :key="skill.id"
                                    class="rounded-full px-3 py-1"
                                    :class="skill.is_required ? 'bg-indigo-50 text-indigo-700' : 'bg-gray-100 text-gray-700'"
                                >
                                    {{ skill.name }}
                                </li>
                            </ul>
                        </div>
                    </PageCard>

                    <PageCard title="About the company">
                        <p class="break-words font-medium text-gray-900">{{ opportunity.company.name }}</p>
                        <p v-if="opportunity.company.industry || opportunity.company.city" class="text-sm text-gray-600">
                            {{ [opportunity.company.industry, opportunity.company.city].filter(Boolean).join(', ') }}
                        </p>
                        <p v-if="opportunity.company.description" class="mt-3 whitespace-pre-line break-words text-gray-800">
                            {{ opportunity.company.description }}
                        </p>
                        <a
                            v-if="opportunity.company.website"
                            :href="opportunity.company.website"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-3 inline-block break-all rounded py-1 text-sm font-medium text-indigo-600 hover:underline"
                        >
                            Visit the website<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                    </PageCard>
                </div>
            </div>
        </div>

        <ApplyModal
            :show="applying && canApply"
            :opportunity="opportunity"
            :cover-letter-max="apply.cover_letter_max"
            :resume-max-kb="apply.resume_max_kb"
            @close="applying = false"
        />
    </PublicLayout>
</template>
