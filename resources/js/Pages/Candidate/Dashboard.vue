<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryLink from '@/Components/PrimaryLink.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    completeness: { type: Object, required: true },
    applications: { type: Object, required: true },
    timeline: { type: Array, required: true },
    openOpportunities: { type: Number, required: true },
});

const stepLabels = {
    headline: 'Headline',
    bio: 'Bio',
    phone: 'Phone number',
    city: 'City',
    skills: 'At least one skill',
    background: 'Education or experience',
};

/** The timeline entry whose withdrawal is waiting for a confirmation. */
const confirming = ref(null);

const formatDate = (iso) =>
    new Date(iso).toLocaleDateString('en', { dateStyle: 'medium' });
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold leading-tight text-gray-800">Dashboard</h1>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ openOpportunities }}
                        {{ openOpportunities === 1 ? 'opportunity is' : 'opportunities are' }}
                        open right now.
                    </p>
                </div>
                <PrimaryLink :href="route('opportunities.index')">
                    <AppIcon name="search" />
                    Browse opportunities
                </PrimaryLink>
            </div>
        </template>

        <div class="grid items-start gap-6 py-6 lg:py-8 xl:grid-cols-3">
            <PageCard title="Active applications" class="xl:col-span-2">
                <template v-if="applications.total">
                    <p class="text-4xl font-semibold text-gray-900">{{ applications.active }}</p>
                    <p class="mt-1 text-sm text-gray-600">
                        waiting for an answer, out of {{ applications.total }} sent
                    </p>
                    <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-5">
                        <div
                            v-for="{ status, count } in applications.by_status"
                            :key="status"
                            class="flex flex-col-reverse justify-end rounded-lg bg-gray-50 p-3"
                        >
                            <dt class="text-sm text-gray-600">{{ label(status) }}</dt>
                            <dd class="text-xl font-semibold text-gray-900">{{ count }}</dd>
                        </div>
                    </dl>
                </template>
                <EmptyState
                    v-else
                    title="No applications yet"
                    description="Once you apply, you can follow each application here."
                />
            </PageCard>

            <PageCard title="Profile completeness" class="xl:row-span-2">
                <div class="flex items-center gap-4">
                    <div
                        class="h-2 flex-1 overflow-hidden rounded-full bg-gray-200"
                        role="progressbar"
                        aria-label="Profile completeness"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-valuenow="completeness.percent"
                    >
                        <div
                            class="h-full rounded-full bg-indigo-600"
                            :style="{ width: `${completeness.percent}%` }"
                        />
                    </div>
                    <span class="text-lg font-semibold text-gray-900">{{ completeness.percent }}%</span>
                </div>
                <ul class="mt-4 space-y-2 text-sm">
                    <li
                        v-for="{ key, done } in completeness.steps"
                        :key="key"
                        class="flex items-center gap-2"
                        :class="done ? 'text-gray-600' : 'font-medium text-gray-900'"
                    >
                        <AppIcon v-if="done" name="check" class="text-green-700" />
                        <span v-else class="m-0.5 h-4 w-4 shrink-0 rounded-full border-2 border-gray-300" aria-hidden="true" />
                        {{ stepLabels[key] }}
                        <span class="sr-only">{{ done ? '(done)' : '(missing)' }}</span>
                    </li>
                </ul>
                <Link
                    :href="route('candidate.profile.show')"
                    class="mt-4 inline-block py-1 text-sm font-medium text-indigo-600 hover:underline"
                >
                    {{ completeness.percent === 100 ? 'View my profile' : 'Complete my profile' }}
                </Link>
            </PageCard>

            <PageCard title="Recent activity" class="xl:col-span-2">
                <ol v-if="timeline.length">
                    <li
                        v-for="(change, index) in timeline"
                        :key="change.id"
                        class="relative flex gap-4 pb-6 last:pb-0"
                    >
                        <span
                            v-if="index < timeline.length - 1"
                            class="absolute bottom-0 left-[5px] top-4 w-0.5 bg-gray-200"
                            aria-hidden="true"
                        />
                        <span class="relative mt-1.5 h-3 w-3 shrink-0 rounded-full bg-indigo-600" aria-hidden="true" />
                        <div class="min-w-0 flex-1 sm:flex sm:items-start sm:justify-between sm:gap-4">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-gray-900">
                                    <Link
                                        v-if="change.slug"
                                        :href="route('opportunities.show', change.slug)"
                                        class="hover:underline"
                                    >
                                        {{ change.opportunity }}
                                    </Link>
                                    <template v-else>{{ change.opportunity }}</template>
                                </p>
                                <p class="text-sm text-gray-600">{{ change.company }}</p>
                                <template v-if="change.withdraw_id">
                                    <button
                                        v-if="confirming !== change.id"
                                        type="button"
                                        class="py-2 text-sm font-medium text-red-700 hover:underline"
                                        @click="confirming = change.id"
                                    >
                                        Withdraw<span class="sr-only"> from {{ change.opportunity }}</span>
                                    </button>
                                    <div v-else class="flex flex-wrap gap-4 text-sm font-medium">
                                        <Link
                                            :href="route('applications.withdraw', change.withdraw_id)"
                                            method="post"
                                            as="button"
                                            preserve-scroll
                                            class="py-2 text-red-700 hover:underline"
                                        >
                                            Yes, withdraw
                                        </Link>
                                        <button type="button" class="py-2 text-gray-700 hover:underline" @click="confirming = null">
                                            Keep it
                                        </button>
                                    </div>
                                </template>
                            </div>
                            <div class="mt-1 flex shrink-0 items-center gap-3 sm:mt-0">
                                <StatusBadge :status="change.status" />
                                <time :datetime="change.changed_at" class="text-sm text-gray-600">
                                    {{ formatDate(change.changed_at) }}
                                </time>
                            </div>
                        </div>
                    </li>
                </ol>
                <EmptyState
                    v-else
                    title="Nothing has happened yet"
                    description="Every status change on your applications will show up here."
                />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
