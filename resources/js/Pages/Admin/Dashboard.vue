<script setup>
import PageCard from '@/Components/PageCard.vue';
import PrimaryLink from '@/Components/PrimaryLink.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ pendingCompanies: { type: Number, required: true } });
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Dashboard</h1>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard title="Company verification">
                <p class="text-4xl font-semibold text-gray-900">{{ pendingCompanies }}</p>
                <p class="mt-1 text-sm text-gray-600">
                    {{ pendingCompanies === 1 ? 'company is' : 'companies are' }} waiting for verification
                </p>
                <PrimaryLink :href="route('admin.companies.index')" class="mt-4">Review companies</PrimaryLink>
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
