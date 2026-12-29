<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import ReasonModal from '@/Components/ReasonModal.vue';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ companies: { type: Object, required: true } });

/** { action: 'reject' | 'unverify', company }, while the reason window is open. */
const moderating = ref(null);
</script>

<template>
    <Head title="Companies" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Companies</h1>
            <p class="mt-1 text-sm text-gray-600">Only verified companies can submit opportunities and search candidates.</p>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <ul v-if="companies.data.length" class="divide-y divide-gray-200">
                    <li
                        v-for="company in companies.data"
                        :key="company.id"
                        class="flex flex-wrap items-center justify-between gap-4 py-4"
                    >
                        <div class="min-w-0 break-words">
                            <p class="font-medium text-gray-900">{{ company.name }}</p>
                            <p class="text-sm text-gray-600">
                                {{ [label(company.verification_status), company.industry, company.city].filter(Boolean).join(', ') }}
                            </p>
                            <p class="text-sm text-gray-600">
                                Owner: {{ company.owner.name }}, {{ company.active_opportunities_count }} active
                                {{ company.active_opportunities_count === 1 ? 'opportunity' : 'opportunities' }}
                            </p>
                            <p v-if="company.website" class="break-all text-sm text-gray-600">{{ company.website }}</p>
                        </div>
                        <div class="flex gap-4 text-sm font-medium">
                            <Link
                                v-if="company.verification_status !== 'verified'"
                                :href="route('admin.companies.verify', company.id)"
                                method="patch"
                                as="button"
                                preserve-scroll
                                class="py-2 text-indigo-600 hover:underline"
                            >
                                Verify<span class="sr-only"> {{ company.name }}</span>
                            </Link>
                            <button
                                v-if="company.verification_status === 'pending'"
                                type="button"
                                class="py-2 text-red-700 hover:underline"
                                @click="moderating = { action: 'reject', company }"
                            >
                                Reject<span class="sr-only"> {{ company.name }}</span>
                            </button>
                            <button
                                v-if="company.verification_status === 'verified'"
                                type="button"
                                class="py-2 text-red-700 hover:underline"
                                @click="moderating = { action: 'unverify', company }"
                            >
                                Remove verification<span class="sr-only"> of {{ company.name }}</span>
                            </button>
                        </div>
                    </li>
                </ul>
                <EmptyState v-else title="No companies yet" />
                <Pagination :links="companies.links" :meta="companies.meta" />
            </PageCard>
        </div>

        <ReasonModal
            :url="moderating && route(`admin.companies.${moderating.action}`, moderating.company.id)"
            :title="`${moderating?.action === 'unverify' ? 'Remove the verification of' : 'Reject'} ${moderating?.company.name ?? 'company'}`"
            :action="moderating?.action === 'unverify' ? 'Remove verification' : 'Reject'"
            @close="moderating = null"
        />
    </AuthenticatedLayout>
</template>
