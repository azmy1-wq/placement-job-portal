<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { label } from '@/Composables/useLabels';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import OpportunityCard from '@/Pages/Opportunities/Partials/OpportunityCard.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    company: { type: Object, required: true },
    opportunities: { type: Object, required: true },
});
</script>

<template>
    <Head :title="company.name" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl space-y-6 py-6 lg:py-8">
            <PageCard class="break-words">
                <h1 class="text-2xl font-semibold text-gray-900">{{ company.name }}</h1>
                <p class="mt-1 text-sm text-gray-600">
                    {{ [`${label(company.verification_status)} company`, company.industry, company.city].filter(Boolean).join(', ') }}
                </p>
                <p v-if="company.description" class="mt-4 whitespace-pre-line text-gray-800">{{ company.description }}</p>
                <a
                    v-if="company.website"
                    :href="company.website"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mt-3 inline-block break-all rounded py-1 text-sm font-medium text-indigo-600 hover:underline"
                >
                    Visit the website<span class="sr-only"> (opens in a new tab)</span>
                </a>
            </PageCard>

            <h2 class="text-lg font-medium text-gray-900">Open opportunities</h2>
            <ul v-if="opportunities.data.length" class="grid gap-4 md:grid-cols-2">
                <li v-for="opportunity in opportunities.data" :key="opportunity.id" class="min-w-0">
                    <OpportunityCard :opportunity="opportunity" />
                </li>
            </ul>
            <PageCard v-else><EmptyState title="Nothing open right now" /></PageCard>
            <Pagination :links="opportunities.links" :meta="opportunities.meta" />
        </div>
    </PublicLayout>
</template>
