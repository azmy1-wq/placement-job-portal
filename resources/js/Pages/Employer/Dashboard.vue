<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryLink from '@/Components/PrimaryLink.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    company: { type: Object, default: null },
    jobs: { type: Object, default: null },
    applicants: { type: Object, default: null },
});

const stats = computed(() => [
    {
        label: 'Published jobs',
        value: props.jobs.published,
        hint: props.jobs.expired
            ? `${props.jobs.expired} past the deadline`
            : 'Visible to candidates',
    },
    {
        label: 'Pending jobs',
        value: props.jobs.pending,
        hint: 'Drafts, in review or rejected',
    },
    {
        label: 'Total applicants',
        value: props.applicants.people,
        hint: `${props.applicants.applications} ${props.applicants.applications === 1 ? 'application' : 'applications'}`,
    },
]);

const funnel = computed(() =>
    [
        { label: 'Applied', count: props.applicants.applications },
        { label: 'Shortlisted', count: props.applicants.shortlisted },
        { label: 'Interview', count: props.applicants.interview },
        { label: 'Hired', count: props.applicants.hired },
    ].map((stage) => ({
        ...stage,
        percent: Math.round((stage.count / props.applicants.applications) * 100),
    })),
);

const verificationNotices = {
    pending: 'Your company is waiting for verification. You can prepare drafts now and submit them once it is verified.',
    rejected: 'Your company was not verified, so you cannot submit opportunities. Check your company details.',
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold leading-tight text-gray-800">Dashboard</h1>
                    <p v-if="company" class="mt-1 truncate text-sm text-gray-600">{{ company.name }}</p>
                </div>
                <PrimaryLink v-if="company" :href="route('employer.opportunities.create')">
                    <AppIcon name="plus" />
                    Post opportunity
                </PrimaryLink>
            </div>
        </template>

        <div v-if="company" class="space-y-6 py-6 lg:py-8">
            <p
                v-if="verificationNotices[company.verification_status]"
                class="rounded-lg bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20"
            >
                {{ verificationNotices[company.verification_status] }}
                <Link :href="route('employer.company.show')" class="font-medium underline">My company</Link>
            </p>

            <dl class="grid gap-4 sm:grid-cols-3 sm:gap-6">
                <div
                    v-for="stat in stats"
                    :key="stat.label"
                    class="rounded-lg bg-white p-4 shadow-sm sm:p-6"
                >
                    <dt class="text-sm font-medium text-gray-600">{{ stat.label }}</dt>
                    <dd class="mt-2 text-3xl font-semibold text-gray-900">{{ stat.value }}</dd>
                    <dd class="mt-1 text-sm text-gray-600">{{ stat.hint }}</dd>
                </div>
            </dl>

            <PageCard title="Hiring funnel">
                <template v-if="applicants.applications">
                    <ol class="space-y-4">
                        <li v-for="stage in funnel" :key="stage.label">
                            <div class="flex items-baseline justify-between gap-4 text-sm">
                                <span class="font-medium text-gray-900">{{ stage.label }}</span>
                                <span class="text-gray-600">
                                    <span class="font-semibold text-gray-900">{{ stage.count }}</span>
                                    ({{ stage.percent }}%)
                                </span>
                            </div>
                            <div class="mt-1.5 h-3 rounded bg-gray-100" aria-hidden="true">
                                <div class="h-full rounded bg-indigo-600" :style="{ width: `${stage.percent}%` }" />
                            </div>
                        </li>
                    </ol>
                    <p class="mt-4 text-sm text-gray-600">
                        Each stage counts the applications that got at least that far, even if they
                        were rejected or withdrawn later.
                    </p>
                </template>
                <EmptyState
                    v-else
                    title="No applicants yet"
                    description="Applications to your published opportunities will be counted here."
                />
            </PageCard>
        </div>

        <div v-else class="py-6 lg:py-8">
            <PageCard>
                <EmptyState
                    title="Create your company first"
                    description="Opportunities are posted in the name of a company, so you need one before you can start hiring."
                >
                    <PrimaryLink :href="route('employer.company.show')">Create my company</PrimaryLink>
                </EmptyState>
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
