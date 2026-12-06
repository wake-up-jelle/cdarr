<script setup lang="ts">
import { faClock, faGears } from '@fortawesome/free-solid-svg-icons';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppSidebarItem from '@/components/AppSidebarItem.vue';
import { activity, settings } from '@/routes';
import { history, queue } from '@/routes/activity';
import { index as arrIndex } from '@/routes/settings/arr';
import { edit as editGeneral } from '@/routes/settings/general';
import type { NavItem } from '@/types';

defineProps<{
    isVisible: boolean;
}>();

const page = usePage<{ queueCount?: number }>();

const queueCount = computed(() => page.props.queueCount ?? 0);

const items = computed<NavItem[]>(() => [
    {
        title: 'Activity',
        href: activity(),
        icon: faClock,
        badge: queueCount.value,
        children: [
            { title: 'Queue', href: queue(), badge: queueCount.value },
            { title: 'History', href: history() },
        ],
    },
    {
        title: 'Settings',
        href: settings(),
        icon: faGears,
        children: [
            { title: 'General', href: editGeneral() },
            { title: 'Sonarr', href: arrIndex('sonarr') },
            { title: 'Radarr', href: arrIndex('radarr') },
        ],
    },
]);
</script>

<template>
    <nav
        class="fixed top-15 bottom-0 left-0 z-20 w-[210px] shrink-0 overflow-y-auto bg-sidebar transition-transform duration-300 ease-in-out md:static md:translate-x-0"
        :class="isVisible ? 'translate-x-0' : '-translate-x-full'"
        aria-label="Main"
    >
        <AppSidebarItem v-for="item in items" :key="item.title" :item="item" />
    </nav>
</template>
