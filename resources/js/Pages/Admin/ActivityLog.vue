<script setup>
import ActivityEntry from '@/Components/ActivityEntry.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { actionLabel } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    entries: { type: Object, required: true },
    filters: { type: Object, required: true },
    actions: { type: Array, required: true },
});

const form = reactive({
    action: props.filters.action ?? '',
    user: props.filters.user ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});

const filter = () =>
    router.get(
        route('admin.activity.index'),
        Object.fromEntries(Object.entries(form).filter(([, value]) => value)),
    );
</script>

<template>
    <Head title="Activity log" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Activity log</h1>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <form class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="filter">
                    <FormField id="action" v-model="form.action" as="select" label="Action">
                        <option value="">All actions</option>
                        <option v-for="option in actions" :key="option" :value="option">{{ actionLabel(option) }}</option>
                    </FormField>
                    <FormField id="user" v-model="form.user" label="Name or email" maxlength="100" />
                    <FormField id="from" v-model="form.from" type="date" label="From" />
                    <FormField id="to" v-model="form.to" type="date" label="To" />
                    <div><PrimaryButton type="submit">Filter</PrimaryButton></div>
                </form>

                <ul v-if="entries.data.length" class="mt-4 divide-y divide-gray-200 text-sm">
                    <ActivityEntry v-for="entry in entries.data" :key="entry.id" :entry="entry" />
                </ul>
                <EmptyState v-else class="mt-4" title="No activity to show" />
                <Pagination :links="entries.links" :meta="entries.meta" />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
