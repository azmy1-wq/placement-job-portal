<script setup>
import BarList from '@/Components/BarList.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import { formatDate } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stages: { type: Array, required: true },
    funnel: { type: Array, required: true },
    activeByType: { type: Array, required: true },
    activeByCity: { type: Array, required: true },
    firstReview: { type: Object, required: true },
});

const number = (value) => value.toLocaleString('en');
const total = computed(() => props.funnel[0].count);
const hired = computed(() => props.funnel.at(-1));
const active = computed(() => props.activeByType.reduce((sum, group) => sum + group.count, 0));

const duration = computed(() => {
    const hours = props.firstReview.average_hours;

    if (hours === null) {
        return 'No data';
    }

    return hours < 48 ? `${hours} h` : `${(hours / 24).toFixed(1)} days`;
});

const stats = computed(() => [
    { label: 'Applications', value: number(total.value), hint: 'All time' },
    {
        label: 'Conversion rate',
        value: hired.value.conversion === null ? 'No data' : `${hired.value.conversion}%`,
        hint: `${number(hired.value.count)} of ${number(total.value)} applications led to a hire`,
    },
    { label: 'Active roles', value: number(active.value), hint: 'Published and before the deadline' },
    {
        label: 'Average time to first review',
        value: duration.value,
        hint: props.firstReview.waiting
            ? `${number(props.firstReview.waiting)} still waiting, the oldest since ${formatDate(props.firstReview.oldest_waiting_at)}`
            : 'Nobody is waiting',
    },
]);

const share = (count, whole) => (whole ? (count / whole) * 100 : 0);

const funnelBars = computed(() =>
    props.funnel.map((stage) => ({
        label: label(stage.status),
        percent: stage.conversion ?? 0,
        text:
            stage.from_previous === null
                ? `${number(stage.count)} (${stage.conversion}%)`
                : `${number(stage.count)} (${stage.conversion}%), ${stage.from_previous}% of the previous stage`,
    })),
);

const stageBars = computed(() =>
    props.stages.map((stage) => ({
        label: label(stage.status),
        percent: share(stage.count, total.value),
        text: number(stage.count),
    })),
);

const groupBars = (groups, emptyName) =>
    groups.map((group) => ({
        label: group.name === null ? emptyName : label(group.name),
        percent: share(group.count, active.value),
        text: number(group.count),
    }));
</script>

<template>
    <Head title="Analytics" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Analytics</h1>
        </template>

        <div class="space-y-6 py-6 lg:py-8">
            <dl class="grid gap-4 sm:grid-cols-2 sm:gap-6 xl:grid-cols-4">
                <div v-for="stat in stats" :key="stat.label" class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <dt class="text-sm font-medium text-gray-600">{{ stat.label }}</dt>
                    <dd class="mt-2 text-3xl font-semibold text-gray-900">{{ stat.value }}</dd>
                    <dd class="mt-1 text-sm text-gray-600">{{ stat.hint }}</dd>
                </div>
            </dl>

            <div class="grid gap-6 lg:grid-cols-2">
                <PageCard title="Hiring funnel">
                    <template v-if="total">
                        <BarList :items="funnelBars" />
                        <p class="mt-4 text-sm text-gray-600">
                            Counts every application that ever reached the stage, even if it was rejected or withdrawn later.
                        </p>
                    </template>
                    <EmptyState v-else title="No applications yet" />
                </PageCard>
                <PageCard title="Applications per stage now">
                    <BarList v-if="total" :items="stageBars" />
                    <EmptyState v-else title="No applications yet" />
                </PageCard>
                <PageCard title="Active roles by category">
                    <BarList v-if="active" :items="groupBars(activeByType)" />
                    <EmptyState v-else title="No active roles" />
                </PageCard>
                <PageCard title="Active roles by city">
                    <BarList v-if="active" :items="groupBars(activeByCity, 'Remote, no city')" />
                    <EmptyState v-else title="No active roles" />
                </PageCard>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
