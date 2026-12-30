<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import RoleBadge from '@/Components/RoleBadge.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Shown twice: in the desktop sidebar and in the mobile drawer. */
const user = computed(() => usePage().props.auth.user);

const linksByRole = {
    candidate: [
        { name: 'applications.index', active: 'applications.*', label: 'My applications', icon: 'list' },
        { name: 'candidate.profile.show', active: 'candidate.*', label: 'My profile', icon: 'user' },
    ],
    employer: [
        { name: 'employer.company.show', active: 'employer.company.*', label: 'My company', icon: 'building' },
        { name: 'employer.opportunities.index', active: 'employer.opportunities.*', label: 'My opportunities', icon: 'list' },
        { name: 'employer.candidates.index', active: 'employer.candidates.*', label: 'Find candidates', icon: 'user' },
    ],
    admin: [
        { name: 'admin.companies.index', active: 'admin.companies.*', label: 'Companies', icon: 'building' },
        { name: 'admin.opportunities.index', active: 'admin.opportunities.*', label: 'Moderation', icon: 'list' },
        { name: 'admin.users.index', active: 'admin.users.*', label: 'Users', icon: 'user' },
        { name: 'admin.skills.index', active: 'admin.skills.*', label: 'Skills', icon: 'check' },
        { name: 'admin.analytics.index', active: 'admin.analytics.*', label: 'Analytics', icon: 'chart' },
        { name: 'admin.activity.index', active: 'admin.activity.*', label: 'Activity log', icon: 'clock' },
    ],
};

const navLinks = computed(() => [
    { name: 'dashboard', active: 'dashboard', label: 'Dashboard', icon: 'home' },
    { name: 'opportunities.index', active: 'opportunities.*', label: 'Opportunities', icon: 'search' },
    ...linksByRole[user.value.role],
    {
        name: 'notifications.index',
        active: 'notifications.*',
        label: 'Notifications',
        icon: 'bell',
        count: usePage().props.unreadNotifications,
    },
]);

const logoutForm = useForm({});
</script>

<template>
    <div class="flex h-full flex-col overflow-y-auto">
        <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Main">
            <Link
                v-for="link in navLinks"
                :key="link.name"
                :href="route(link.name)"
                :aria-current="route().current(link.active) ? 'page' : undefined"
                class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                :class="
                    route().current(link.active)
                        ? 'bg-indigo-50 text-indigo-700'
                        : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'
                "
            >
                <AppIcon :name="link.icon" />
                {{ link.label }}
                <span v-if="link.count" class="ms-auto rounded-full bg-indigo-600 px-2 py-0.5 text-xs text-white">
                    {{ link.count }}<span class="sr-only"> unread</span>
                </span>
            </Link>
        </nav>

        <div class="border-t border-gray-200 p-4">
            <p class="truncate text-sm font-medium text-gray-900">{{ user.name }}</p>
            <p class="mb-2 truncate text-sm text-gray-600">{{ user.email }}</p>
            <RoleBadge :role="user.role" />
            <div class="mt-3 flex items-center justify-between text-sm font-medium text-gray-600">
                <Link :href="route('profile.edit')" class="rounded py-2 hover:text-gray-900">
                    Account settings
                </Link>
                <button
                    type="button"
                    class="rounded py-2 hover:text-gray-900 disabled:opacity-60"
                    :disabled="logoutForm.processing"
                    @click="logoutForm.post(route('logout'))"
                >
                    {{ logoutForm.processing ? 'Logging out…' : 'Log out' }}
                </button>
            </div>
        </div>
    </div>
</template>
