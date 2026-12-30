<template>
    <div
        v-if="$page.props.flash.success || $page.props.flash.error"
        class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8"
        role="status"
    >
        <p
            v-if="$page.props.flash.success"
            class="rounded-md bg-green-50 p-4 text-sm text-green-800"
        >
            {{ $page.props.flash.success }}
        </p>
        <p
            v-if="$page.props.flash.error"
            class="rounded-md bg-red-50 p-4 text-sm text-red-800"
        >
            {{ $page.props.flash.error }}
        </p>
    </div>
</template>
