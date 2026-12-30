<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { formatDate, formatSalary } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({ opportunity: { type: Object, required: true } });

const VISIBLE_SKILLS = 3;

const salary = computed(() => formatSalary(props.opportunity));
const hiddenSkills = computed(() => props.opportunity.skills.length - VISIBLE_SKILLS);
</script>

<template>
    <article
        class="relative flex h-full flex-col rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-200 transition focus-within:ring-2 focus-within:ring-indigo-500 hover:shadow-md sm:p-5"
    >
        <h2 class="break-words font-semibold text-gray-900">
            <!-- The link covers the whole card, so there is a single, large target. -->
            <Link
                :href="route('opportunities.show', opportunity.slug)"
                class="after:absolute after:inset-0 focus:outline-none"
            >
                {{ opportunity.title }}
            </Link>
        </h2>
        <p class="mt-0.5 break-words text-sm text-gray-600">{{ opportunity.company.name }}</p>

        <ul class="mt-3 flex flex-wrap gap-2 text-xs font-medium">
            <li class="rounded-full bg-indigo-50 px-2.5 py-1 text-indigo-700">{{ label(opportunity.type) }}</li>
            <li class="rounded-full bg-gray-100 px-2.5 py-1 text-gray-700">{{ label(opportunity.work_mode) }}</li>
        </ul>

        <p v-if="opportunity.city" class="mt-3 flex items-center gap-1.5 text-sm text-gray-600">
            <AppIcon name="pin" class="!h-4 !w-4" />
            {{ opportunity.city }}
        </p>
        <p v-if="salary" class="mt-1 text-sm text-gray-900">{{ salary }}</p>

        <p v-if="opportunity.skills.length" class="mt-3 text-sm text-gray-600">
            <span class="sr-only">Skills:</span>
            {{ opportunity.skills.slice(0, VISIBLE_SKILLS).map(({ name }) => name).join(' · ') }}
            <template v-if="hiddenSkills > 0"> +{{ hiddenSkills }} more</template>
        </p>

        <p class="mt-auto flex items-center gap-1.5 pt-4 text-sm text-gray-600">
            <template v-if="opportunity.deadline_at">
                <AppIcon name="clock" class="!h-4 !w-4" />
                Apply by {{ formatDate(opportunity.deadline_at) }}
            </template>
            <template v-else>Posted {{ formatDate(opportunity.published_at) }}</template>
        </p>
    </article>
</template>
