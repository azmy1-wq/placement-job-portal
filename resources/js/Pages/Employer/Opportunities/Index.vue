<script setup>
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    opportunities: { type: Object, required: true },
    companyIsVerified: { type: Boolean, required: true },
    status: { type: String, default: null },
    statuses: { type: Array, required: true },
});

const filter = (event) =>
    router.get(route('employer.opportunities.index'), event.target.value ? { status: event.target.value } : {});
</script>

<template>
    <Head title="My opportunities" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">
                My opportunities
            </h1>
        </template>

        <div class="mx-auto max-w-5xl py-12">
            <PageCard>
                <Link :href="route('employer.opportunities.create')" class="text-indigo-600 underline">
                    New opportunity
                </Link>
                <p v-if="!companyIsVerified" class="mt-2 text-sm text-gray-600">
                    You can prepare drafts now. You can submit them once your company is verified.
                </p>

                <FormField id="status" :model-value="status ?? ''" as="select" label="Status" class="mt-4 max-w-xs" @change="filter">
                    <option value="">All statuses</option>
                    <option v-for="option in statuses" :key="option" :value="option">{{ label(option) }}</option>
                </FormField>

                <ul class="mt-4 divide-y divide-gray-200">
                    <li
                        v-for="opportunity in opportunities.data"
                        :key="opportunity.id"
                        class="flex flex-wrap items-center justify-between gap-4 py-4"
                    >
                        <div class="min-w-0 break-words">
                            <p class="font-medium text-gray-900">{{ opportunity.title }}</p>
                            <p class="text-sm text-gray-600">
                                {{ label(opportunity.status) }}, {{ label(opportunity.type) }}, {{ label(opportunity.work_mode) }}
                            </p>
                            <p v-if="opportunity.status === 'rejected'" class="mt-1 text-sm text-red-700">
                                Reason: {{ opportunity.review_note }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-4 text-sm text-indigo-600">
                            <Link
                                v-if="opportunity.status !== 'draft'"
                                :href="route('employer.opportunities.applications.index', opportunity.id)"
                            >
                                Applicants
                            </Link>
                            <Link
                                v-if="['draft', 'rejected'].includes(opportunity.status) && companyIsVerified"
                                :href="route('employer.opportunities.submit', opportunity.id)"
                                method="patch"
                                as="button"
                            >
                                Submit for review
                            </Link>
                            <Link
                                v-if="opportunity.status === 'published'"
                                :href="route('employer.opportunities.close', opportunity.id)"
                                method="patch"
                                as="button"
                            >
                                Close
                            </Link>
                            <Link
                                v-if="!['closed', 'removed'].includes(opportunity.status)"
                                :href="route('employer.opportunities.edit', opportunity.id)"
                            >
                                Edit
                            </Link>
                            <Link
                                v-if="opportunity.status !== 'removed'"
                                :href="route('employer.opportunities.destroy', opportunity.id)"
                                method="delete"
                                as="button"
                                class="text-red-600"
                            >
                                Delete
                            </Link>
                        </div>
                    </li>
                </ul>
                <p v-if="!opportunities.data.length" class="mt-4 text-gray-600">{{ status ? 'No opportunities with this status.' : 'No opportunities yet.' }}</p>

                <Pagination :links="opportunities.links" />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
