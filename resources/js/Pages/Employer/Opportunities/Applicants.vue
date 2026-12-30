<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDate } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    opportunity: { type: Object, required: true },
    applicants: { type: Object, required: true },
});

const form = useForm({ status: '' });

const moveTo = (application, status) => {
    form.status = status;
    form.patch(route('employer.applications.status', application.id), { preserveScroll: true });
};
</script>

<template>
    <Head :title="`Applicants, ${opportunity.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <Link :href="route('employer.opportunities.index')" class="text-sm font-medium text-indigo-600 hover:underline">
                My opportunities
            </Link>
            <h1 class="mt-1 break-words text-xl font-semibold leading-tight text-gray-800">
                Applicants for {{ opportunity.title }}
            </h1>
        </template>

        <div class="py-6 lg:py-8">
            <ul v-if="applicants.data.length" class="space-y-4">
                <li v-for="application in applicants.data" :key="application.id">
                    <PageCard class="break-words">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="font-semibold text-gray-900">{{ application.candidate.name }}</h2>
                                <p class="text-sm text-gray-900">{{ application.candidate.headline }}</p>
                            </div>
                            <StatusBadge :status="application.status" />
                        </div>

                        <p class="mt-1 text-sm text-gray-600">
                            <template v-if="application.candidate.city">{{ application.candidate.city }}, </template>
                            {{ application.candidate.years_experience }}
                            {{ application.candidate.years_experience === 1 ? 'year' : 'years' }} of experience, applied on
                            {{ formatDate(application.applied_at) }}
                        </p>
                        <p v-if="application.candidate.email" class="mt-1 text-sm text-gray-600">
                            <a :href="`mailto:${application.candidate.email}`" class="text-indigo-600 hover:underline">{{ application.candidate.email }}</a>
                            <template v-if="application.candidate.phone">, {{ application.candidate.phone }}</template>
                        </p>
                        <p v-if="application.candidate.skills.length" class="mt-1 text-sm text-gray-600">
                            {{ application.candidate.skills.join(', ') }}
                        </p>

                        <details v-if="application.cover_letter" class="mt-3 text-sm">
                            <summary class="cursor-pointer py-1 font-medium text-gray-900">Cover letter</summary>
                            <p class="mt-1 whitespace-pre-line text-gray-600">{{ application.cover_letter }}</p>
                        </details>

                        <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                            <button
                                v-for="status in application.next_statuses"
                                :key="status"
                                type="button"
                                class="min-h-10 rounded-md px-4 font-medium ring-1 ring-inset focus:outline-none focus-visible:ring-2 disabled:opacity-60"
                                :class="
                                    status === 'rejected'
                                        ? 'text-red-700 ring-red-300 hover:bg-red-50 focus-visible:ring-red-500'
                                        : 'text-indigo-700 ring-indigo-300 hover:bg-indigo-50 focus-visible:ring-indigo-500'
                                "
                                :disabled="form.processing"
                                @click="moveTo(application, status)"
                            >
                                {{ status === 'rejected' ? 'Reject' : `Move to ${label(status).toLowerCase()}` }}
                                <span class="sr-only">, {{ application.candidate.name }}</span>
                            </button>
                            <!-- A plain link: Inertia cannot receive a file. -->
                            <a
                                v-if="application.has_resume"
                                :href="route('applications.resume', application.id)"
                                class="inline-flex min-h-10 items-center px-2 font-medium text-indigo-600 hover:underline"
                            >
                                Download resume<span class="sr-only"> of {{ application.candidate.name }}</span>
                            </a>
                        </div>
                    </PageCard>
                </li>
            </ul>
            <PageCard v-else>
                <EmptyState title="No applicants yet" description="Applications to this opportunity will appear here." />
            </PageCard>

            <Pagination :links="applicants.links" :meta="applicants.meta" />
        </div>
    </AuthenticatedLayout>
</template>
