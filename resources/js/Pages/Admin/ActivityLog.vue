<script setup>
import ActivityEntry from '@/Components/ActivityEntry.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { actionLabel } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    entries: { type: Object, required: true },
    action: { type: String, default: null },
    actions: { type: Array, required: true },
});

const filter = (event) =>
    router.get(route('admin.activity.index'), event.target.value ? { action: event.target.value } : {});
</script>

<template>
    <Head title="Activity log" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Activity log</h1>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <FormField id="action" :model-value="action ?? ''" as="select" label="Action" class="max-w-xs" @change="filter">
                    <option value="">All actions</option>
                    <option v-for="option in actions" :key="option" :value="option">{{ actionLabel(option) }}</option>
                </FormField>

                <ul v-if="entries.data.length" class="mt-4 divide-y divide-gray-200 text-sm">
                    <ActivityEntry v-for="entry in entries.data" :key="entry.id" :entry="entry" />
                </ul>
                <EmptyState v-else class="mt-4" title="No activity to show" />
                <Pagination :links="entries.links" :meta="entries.meta" />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
