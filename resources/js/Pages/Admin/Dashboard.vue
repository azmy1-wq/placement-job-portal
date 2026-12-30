<script setup>
import ActivityEntry from '@/Components/ActivityEntry.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    pendingCompanies: { type: Number, required: true },
    pendingOpportunities: { type: Number, required: true },
    activeOpportunities: { type: Number, required: true },
    recentActivity: { type: Array, required: true },
});

const stats = computed(() => [
    { label: 'Companies to verify', value: props.pendingCompanies, link: 'Review companies', name: 'admin.companies.index' },
    { label: 'Opportunities to review', value: props.pendingOpportunities, link: 'Open the review queue', name: 'admin.opportunities.index' },
    { label: 'Active opportunities', value: props.activeOpportunities, link: 'See analytics', name: 'admin.analytics.index' },
]);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Dashboard</h1>
        </template>

        <div class="space-y-6 py-6 lg:py-8">
            <dl class="grid gap-4 sm:grid-cols-3 sm:gap-6">
                <div v-for="stat in stats" :key="stat.label" class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <dt class="text-sm font-medium text-gray-600">{{ stat.label }}</dt>
                    <dd class="mt-2 text-3xl font-semibold text-gray-900">{{ stat.value }}</dd>
                    <dd class="mt-2 text-sm">
                        <Link :href="route(stat.name)" class="font-medium text-indigo-600 hover:underline">{{ stat.link }}</Link>
                    </dd>
                </div>
            </dl>

            <PageCard title="Recent activity">
                <template v-if="recentActivity.length">
                    <ul class="divide-y divide-gray-200 text-sm">
                        <ActivityEntry v-for="entry in recentActivity" :key="entry.id" :entry="entry" />
                    </ul>
                    <Link :href="route('admin.activity.index')" class="mt-4 inline-block text-sm font-medium text-indigo-600 hover:underline">
                        Full activity log
                    </Link>
                </template>
                <EmptyState v-else title="No activity yet" />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
