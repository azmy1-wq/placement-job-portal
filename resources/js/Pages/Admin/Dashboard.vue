<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800">Dashboard</h1>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <EmptyState
                    title="No admin tools yet"
                    description="Company verification and moderation will appear here."
                />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
