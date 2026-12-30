<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageCard from '@/Components/PageCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDateTime } from '@/Composables/useFormat';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ notifications: { type: Object, required: true } });
</script>

<template>
    <Head title="Notifications" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-xl font-semibold leading-tight text-gray-800">Notifications</h1>
                <Link
                    v-if="$page.props.unreadNotifications"
                    :href="route('notifications.read-all')"
                    method="patch"
                    as="button"
                    class="py-1 text-sm font-medium text-indigo-600 hover:underline"
                >
                    Mark all as read
                </Link>
            </div>
        </template>

        <div class="py-6 lg:py-8">
            <PageCard>
                <ul v-if="notifications.data.length" class="divide-y divide-gray-200">
                    <li v-for="notification in notifications.data" :key="notification.id">
                        <Link
                            :href="route('notifications.open', notification.id)"
                            method="patch"
                            as="button"
                            class="flex w-full items-start gap-3 rounded py-4 text-left text-sm hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        >
                            <span
                                class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                                :class="notification.read ? 'bg-transparent' : 'bg-indigo-600'"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 break-words">
                                <span class="block text-gray-900" :class="{ 'font-semibold': !notification.read }">
                                    <span v-if="!notification.read" class="sr-only">Unread: </span>{{ notification.title }}
                                </span>
                                <span class="block text-gray-600">{{ notification.message }}</span>
                                <time :datetime="notification.created_at" class="block text-gray-600">
                                    {{ formatDateTime(notification.created_at) }}
                                </time>
                            </span>
                        </Link>
                    </li>
                </ul>
                <EmptyState v-else title="No notifications yet" description="News about your account will appear here." />
                <Pagination :links="notifications.links" :meta="notifications.meta" />
            </PageCard>
        </div>
    </AuthenticatedLayout>
</template>
