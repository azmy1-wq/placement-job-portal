<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import ReasonModal from '@/Components/ReasonModal.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ opportunities: { type: Object, required: true } });

const removing = ref(null);
</script>

<template>
    <Head title="Moderate opportunities" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Moderate opportunities</h1>
            <p class="mt-1 text-sm text-gray-600">A removed opportunity loses its public page. Its applications are kept.</p>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <ul v-if="opportunities.data.length" class="divide-y divide-gray-200">
                    <li
                        v-for="opportunity in opportunities.data"
                        :key="opportunity.id"
                        class="flex flex-wrap items-center justify-between gap-4 py-4"
                    >
                        <div class="min-w-0 break-words">
                            <Link :href="route('opportunities.show', opportunity.slug)" class="font-medium text-gray-900 hover:underline">
                                {{ opportunity.title }}
                            </Link>
                            <p class="text-sm text-gray-600">{{ opportunity.company.name }}, {{ label(opportunity.status) }}</p>
                        </div>
                        <button
                            v-if="opportunity.status !== 'removed'"
                            type="button"
                            class="py-2 text-sm font-medium text-red-700 hover:underline"
                            @click="removing = opportunity"
                        >
                            Remove<span class="sr-only"> {{ opportunity.title }}</span>
                        </button>
                    </li>
                </ul>
                <EmptyState v-else title="Nothing has been published yet" />
                <Pagination :links="opportunities.links" :meta="opportunities.meta" />
            </PageCard>
        </div>

        <ReasonModal
            :url="removing && route('admin.opportunities.remove', removing.id)"
            :title="`Remove ${removing?.title ?? 'opportunity'}`"
            action="Remove"
            @close="removing = null"
        />
    </AuthenticatedLayout>
</template>
