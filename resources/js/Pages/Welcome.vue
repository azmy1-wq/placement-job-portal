<script setup>
import PageCard from '@/Components/PageCard.vue';
import PrimaryLink from '@/Components/PrimaryLink.vue';
import { Head, Link } from '@inertiajs/vue3';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const audiences = [
    { title: 'Candidates', text: 'Search open roles, apply once with your resume and follow every step.' },
    { title: 'Employers', text: 'Publish reviewed opportunities, manage applicants and find candidates.' },
    { title: 'Admins', text: 'Verify companies, review offers and see how hiring is going.' },
];
</script>

<template>
    <Head title="Welcome" />

    <div class="min-h-screen bg-gray-100">
        <nav class="border-b border-gray-200 bg-white" aria-label="Main">
            <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-x-6 px-4 text-sm sm:px-6 lg:px-8">
                <span class="font-semibold text-gray-900">{{ appName }}</span>
                <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="py-2 text-gray-600 hover:underline">
                    Dashboard
                </Link>
                <div v-else class="flex gap-6 text-gray-600">
                    <Link :href="route('login')" class="py-2 hover:underline">Log in</Link>
                    <Link :href="route('register')" class="py-2 hover:underline">Register</Link>
                </div>
            </div>
        </nav>

        <main class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-20">
            <h1 class="max-w-2xl text-3xl font-semibold text-gray-900 sm:text-4xl">
                Find a role, and always know where your application stands
            </h1>
            <PrimaryLink :href="route('opportunities.index')" class="mt-6">Browse opportunities</PrimaryLink>

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <PageCard v-for="{ title, text } in audiences" :key="title" :title="title">
                    <p class="text-gray-600">{{ text }}</p>
                </PageCard>
            </div>
        </main>
    </div>
</template>
