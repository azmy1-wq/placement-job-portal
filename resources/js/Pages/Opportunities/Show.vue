<script setup>
import PageCard from '@/Components/PageCard.vue';
import { label } from '@/Composables/useLabels';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ opportunity: { type: Object, required: true } });
</script>

<template>
    <Head :title="opportunity.title" />

    <PublicLayout>
        <div class="mx-auto max-w-3xl py-12">
            <PageCard :title="opportunity.title">
                <p class="text-sm text-gray-600">
                    {{ opportunity.company.name }}, {{ label(opportunity.type) }}, {{ label(opportunity.work_mode) }}
                    <template v-if="opportunity.city">, {{ opportunity.city }}</template>
                </p>
                <p v-if="opportunity.salary_min || opportunity.salary_max" class="mt-2 text-sm text-gray-600">
                    Salary:
                    {{ [opportunity.salary_min, opportunity.salary_max].filter(Boolean).join(' to ') }}
                    {{ opportunity.currency }}
                </p>
                <p v-if="opportunity.deadline_at" class="mt-2 text-sm text-gray-600">
                    Apply before {{ new Date(opportunity.deadline_at).toLocaleString() }}
                </p>
                <p class="mt-4 whitespace-pre-line text-gray-800">{{ opportunity.description }}</p>
                <ul class="mt-4 flex flex-wrap gap-2 text-sm">
                    <li v-for="skill in opportunity.skills" :key="skill.id" class="rounded-full bg-gray-100 px-3 py-1">
                        {{ skill.name }}<span v-if="!skill.is_required"> (optional)</span>
                    </li>
                </ul>
            </PageCard>
        </div>
    </PublicLayout>
</template>
