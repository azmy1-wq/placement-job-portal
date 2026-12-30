<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import StatusTimeline from '@/Components/StatusTimeline.vue';
import { formatDate } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    applications: { type: Object, required: true },
    status: { type: String, default: null },
    statuses: { type: Array, required: true },
});

/** The application whose withdrawal is waiting for a confirmation. */
const confirming = ref(null);

const filter = (event) =>
    router.get(route('applications.index'), event.target.value ? { status: event.target.value } : {});
</script>

<template>
    <Head title="My applications" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">My applications</h1>
        </template>

        <div class="space-y-4 py-6 lg:py-8">
            <FormField id="status" :model-value="status ?? ''" as="select" label="Status" class="max-w-xs" @change="filter">
                <option value="">All statuses</option>
                <option v-for="option in statuses" :key="option" :value="option">{{ label(option) }}</option>
            </FormField>

            <PageCard v-for="application in applications.data" :key="application.id">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0 break-words">
                        <h2 class="font-semibold text-gray-900">
                            <Link
                                v-if="application.slug"
                                :href="route('opportunities.show', application.slug)"
                                class="hover:underline"
                            >
                                {{ application.opportunity }}
                            </Link>
                            <template v-else>{{ application.opportunity }}</template>
                        </h2>
                        <p class="text-sm text-gray-600">
                            {{ application.company }}, applied on {{ formatDate(application.applied_at) }}
                        </p>
                    </div>
                    <StatusBadge :status="application.status" />
                </div>

                <StatusTimeline :history="application.history" class="mt-4" />

                <div class="mt-3 flex flex-wrap gap-4 text-sm font-medium">
                    <!-- A plain link: Inertia cannot receive a file. -->
                    <a
                        v-if="application.has_resume"
                        :href="route('applications.resume', application.id)"
                        class="py-2 text-indigo-600 hover:underline"
                    >
                        Download my resume
                    </a>
                    <template v-if="application.can_withdraw">
                        <button
                            v-if="confirming !== application.id"
                            type="button"
                            class="py-2 text-red-700 hover:underline"
                            @click="confirming = application.id"
                        >
                            Withdraw<span class="sr-only"> from {{ application.opportunity }}</span>
                        </button>
                        <template v-else>
                            <Link
                                :href="route('applications.withdraw', application.id)"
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
                        </template>
                    </template>
                </div>
            </PageCard>

            <PageCard v-if="!applications.data.length">
                <EmptyState :title="status ? 'No applications with this status' : 'No applications yet'" />
            </PageCard>
            <Pagination :links="applications.links" :meta="applications.meta" />
        </div>
    </AuthenticatedLayout>
</template>
