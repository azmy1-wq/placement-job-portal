<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <AuthenticatedLayout v-if="$page.props.auth.user">
        <slot />
    </AuthenticatedLayout>

    <div v-else class="min-h-screen bg-gray-100">
        <nav class="border-b border-gray-100 bg-white">
            <div
                class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 text-sm text-gray-600 sm:px-6 lg:px-8"
            >
                <Link :href="route('opportunities.index')">Opportunities</Link>
                <div class="space-x-6">
                    <Link :href="route('login')">Log in</Link>
                    <Link :href="route('register')">Register</Link>
                </div>
            </div>
        </nav>
        <main class="px-4 sm:px-6 lg:px-8">
            <slot />
        </main>
    </div>
</template>
