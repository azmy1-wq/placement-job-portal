<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import ReasonModal from '@/Components/ReasonModal.vue';
import { formatDate } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    opportunities: { type: Object, required: true },
    status: { type: String, required: true },
    statuses: { type: Array, required: true },
});

/** { action: 'reject' | 'remove', opportunity }, while the reason window is open. */
const moderating = ref(null);

const filter = (event) => router.get(route('admin.opportunities.index'), { status: event.target.value });
</script>

<template>
    <Head title="Moderate opportunities" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Moderate opportunities</h1>
            <p class="mt-1 text-sm text-gray-600">
                An opportunity goes online only after an approval. Removing one hides its page and keeps its applications.
            </p>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <FormField id="status" :model-value="status" as="select" label="Status" class="max-w-xs" @change="filter">
                    <option v-for="option in statuses" :key="option" :value="option">{{ label(option) }}</option>
                </FormField>

                <ul v-if="opportunities.data.length" class="mt-4 divide-y divide-gray-200">
                    <li
                        v-for="opportunity in opportunities.data"
                        :key="opportunity.id"
                        class="flex flex-wrap items-center justify-between gap-4 py-4"
                    >
                        <div class="min-w-0 break-words">
                            <Link :href="route('opportunities.show', opportunity.slug)" class="font-medium text-gray-900 hover:underline">
                                {{ opportunity.title }}
                            </Link>
                            <p class="text-sm text-gray-600">
                                {{ opportunity.company.name }}
                                <template v-if="opportunity.company.verification_status !== 'verified'">(not verified)</template>
                            </p>
                            <p class="text-sm text-gray-600">
                                <template v-if="opportunity.status === 'pending_review'">
                                    Submitted {{ formatDate(opportunity.submitted_at) }}
                                </template>
                                <template v-else>
                                    {{ opportunity.applications_count }}
                                    {{ opportunity.applications_count === 1 ? 'application' : 'applications' }}
                                </template>
                            </p>
                        </div>
                        <div class="flex gap-4 text-sm font-medium">
                            <template v-if="opportunity.status === 'pending_review'">
                                <Link
                                    :href="route('admin.opportunities.approve', opportunity.id)"
                                    method="patch"
                                    :data="{ submitted_at: opportunity.submitted_at }"
                                    as="button"
                                    preserve-scroll
                                    class="py-2 text-indigo-600 hover:underline"
                                >
                                    Approve<span class="sr-only"> {{ opportunity.title }}</span>
                                </Link>
                                <button
                                    type="button"
                                    class="py-2 text-red-700 hover:underline"
                                    @click="moderating = { action: 'reject', opportunity }"
                                >
                                    Reject<span class="sr-only"> {{ opportunity.title }}</span>
                                </button>
                            </template>
                            <button
                                v-if="['published', 'closed'].includes(opportunity.status)"
                                type="button"
                                class="py-2 text-red-700 hover:underline"
                                @click="moderating = { action: 'remove', opportunity }"
                            >
                                Remove<span class="sr-only"> {{ opportunity.title }}</span>
                            </button>
                        </div>
                    </li>
                </ul>
                <EmptyState v-else class="mt-4" title="Nothing here" description="No opportunity has this status." />
                <Pagination :links="opportunities.links" :meta="opportunities.meta" />
            </PageCard>
        </div>

        <ReasonModal
            :url="moderating && route(`admin.opportunities.${moderating.action}`, moderating.opportunity.id)"
            :title="`${label(moderating?.action ?? 'remove')} ${moderating?.opportunity.title ?? 'opportunity'}`"
            :action="label(moderating?.action ?? 'remove')"
            @close="moderating = null"
        />
    </AuthenticatedLayout>
</template>
