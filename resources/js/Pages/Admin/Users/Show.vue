<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import ReasonModal from '@/Components/ReasonModal.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import StatusTimeline from '@/Components/StatusTimeline.vue';
import { formatDate } from '@/Composables/useFormat';
import { label } from '@/Composables/useLabels';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    account: { type: Object, required: true },
    canChangeStatus: { type: Boolean, required: true },
    company: { type: Object, default: null },
    profile: { type: Object, default: null },
    applications: { type: Array, required: true },
});

const suspending = ref(false);
</script>

<template>
    <Head :title="account.name" />

    <AuthenticatedLayout>
        <template #header>
            <Link :href="route('admin.users.index')" class="text-sm font-medium text-indigo-600 hover:underline">Users</Link>
            <h1 class="mt-1 break-words text-xl font-semibold leading-tight text-gray-800">{{ account.name }}</h1>
        </template>

        <div class="space-y-6 py-6 lg:py-8">
            <PageCard title="Account" class="break-words text-sm">
                <p class="text-gray-900">{{ account.email }}</p>
                <p class="mt-1 text-gray-600">
                    {{ label(account.role) }}, {{ account.status }}, joined {{ formatDate(account.created_at) }},
                    {{ account.email_verified_at ? 'email confirmed' : 'email not confirmed' }}
                </p>
                <div v-if="canChangeStatus" class="mt-3 font-medium">
                    <button
                        v-if="account.status === 'active'"
                        type="button"
                        class="py-2 text-red-700 hover:underline"
                        @click="suspending = true"
                    >
                        Suspend this account
                    </button>
                    <Link
                        v-else
                        :href="route('admin.users.reactivate', account.id)"
                        method="patch"
                        as="button"
                        class="py-2 text-indigo-600 hover:underline"
                    >
                        Reactivate this account
                    </Link>
                </div>
            </PageCard>

            <PageCard v-if="company" title="Company" class="break-words text-sm">
                <p class="text-gray-900">{{ company.name }}</p>
                <p class="text-gray-600">
                    {{ [label(company.verification_status), company.industry, company.city].filter(Boolean).join(', ') }}
                </p>
            </PageCard>

            <PageCard v-if="profile" title="Candidate profile" class="break-words text-sm">
                <p class="font-medium text-gray-900">{{ profile.headline }}</p>
                <p class="text-gray-600">
                    {{ [profile.city, `${profile.years_experience} years of experience`, profile.phone].filter(Boolean).join(', ') }}
                </p>
                <p class="mt-2 text-gray-600">{{ profile.skills.join(', ') }}</p>
                <p v-if="profile.bio" class="mt-2 whitespace-pre-line text-gray-800">{{ profile.bio }}</p>
            </PageCard>

            <PageCard v-if="account.role === 'candidate'" title="Applications (read-only)">
                <ul v-if="applications.length" class="divide-y divide-gray-200">
                    <li v-for="application in applications" :key="application.id" class="py-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="min-w-0 break-words font-medium text-gray-900">
                                {{ application.opportunity }}, {{ application.company }}
                            </p>
                            <StatusBadge :status="application.status" />
                        </div>
                        <details class="mt-2">
                            <summary class="cursor-pointer py-1 text-indigo-600">History and cover letter</summary>
                            <StatusTimeline :history="application.history" class="mt-2" />
                            <p v-if="application.cover_letter" class="mt-2 whitespace-pre-line break-words text-gray-600">
                                {{ application.cover_letter }}
                            </p>
                        </details>
                    </li>
                </ul>
                <EmptyState v-else title="No applications" />
            </PageCard>
        </div>

        <ReasonModal
            :url="suspending ? route('admin.users.suspend', account.id) : null"
            :title="`Suspend ${account.name}`"
            action="Suspend"
            @close="suspending = false"
        />
    </AuthenticatedLayout>
</template>
