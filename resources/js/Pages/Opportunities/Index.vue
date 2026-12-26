<script setup>
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { label } from '@/Composables/useLabels';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ opportunities: { type: Object, required: true } });
</script>

<template>
    <Head title="Opportunities" />

    <PublicLayout>
        <div class="mx-auto max-w-5xl py-12">
            <PageCard title="Open opportunities">
                <ul class="divide-y divide-gray-200">
                    <li v-for="opportunity in opportunities.data" :key="opportunity.id" class="py-4">
                        <Link :href="route('opportunities.show', opportunity.slug)" class="font-medium text-indigo-600">
                            {{ opportunity.title }}
                        </Link>
                        <p class="text-sm text-gray-600">
                            {{ opportunity.company.name }}, {{ label(opportunity.type) }}, {{ label(opportunity.work_mode) }}
                            <template v-if="opportunity.city">, {{ opportunity.city }}</template>
                        </p>
                    </li>
                </ul>
                <p v-if="!opportunities.data.length" class="text-gray-600">Nothing is open right now.</p>

                <Pagination :links="opportunities.links" />
            </PageCard>
        </div>
    </PublicLayout>
</template>
