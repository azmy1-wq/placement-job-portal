<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    entries: { type: Object, required: true },
    action: { type: String, default: null },
    actions: { type: Array, required: true },
});

/** "application.status_changed" becomes "Application status changed". */
const actionLabel = (action) => label(action.replace('.', '_'));

const filter = (event) =>
    router.get(route('admin.activity.index'), event.target.value ? { action: event.target.value } : {});

const formatTime = (iso) => new Date(iso).toLocaleString('en', { dateStyle: 'medium', timeStyle: 'short' });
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
                    <li v-for="entry in entries.data" :key="entry.id" class="gap-4 py-3 sm:flex sm:justify-between">
                        <div class="min-w-0 break-words">
                            <p class="font-medium text-gray-900">
                                {{ actionLabel(entry.action) }}
                                <span class="font-normal text-gray-600">({{ entry.subject_type }} {{ entry.subject_id }})</span>
                            </p>
                            <p v-if="entry.properties.title || entry.properties.name" class="text-gray-900">
                                {{ entry.properties.title ?? entry.properties.name }}
                            </p>
                            <p v-if="entry.properties.to" class="text-gray-600">
                                {{ label(entry.properties.from) }} to {{ label(entry.properties.to).toLowerCase() }}
                            </p>
                            <p v-if="entry.properties.reason" class="text-gray-600">Reason: {{ entry.properties.reason }}</p>
                        </div>
                        <p class="shrink-0 text-gray-600 sm:text-right">
                            {{ entry.user ? `${entry.user.name} (${entry.user.role})` : 'Deleted account' }}
                            <time class="block" :datetime="entry.created_at">{{ formatTime(entry.created_at) }}</time>
                        </p>
                    </li>
                </ul>
                <EmptyState v-else class="mt-4" title="No activity to show" />
                <Pagination :links="entries.links" :meta="entries.meta" />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
