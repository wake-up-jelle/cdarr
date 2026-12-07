<script setup lang="ts">
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

const props = defineProps<{
    item: NavItem;
}>();

const { isCurrentUrl } = useCurrentUrl();

const badgeClasses: Record<NonNullable<NavItem['badgeKind']>, string> = {
    primary: 'bg-primary text-primary-foreground',
    warning: 'bg-warning text-white',
    danger: 'bg-danger text-white',
};

const isActive = computed(
    () =>
        isCurrentUrl(props.item.href) ||
        (props.item.children ?? []).some((child) => isCurrentUrl(child.href)),
);
</script>

<template>
    <div
        class="border-l-3 transition-[border-color] duration-300 ease-in-out"
        :class="isActive ? 'border-brand' : 'border-transparent'"
    >
        <Link
            :href="item.href"
            class="flex items-center justify-between px-6 py-3 hover:text-brand focus:text-brand"
            :class="[
                isCurrentUrl(item.href)
                    ? 'text-brand'
                    : 'text-sidebar-foreground',
                { 'bg-sidebar-accent': isActive },
            ]"
        >
            <span>
                <span class="mr-[7px] inline-block w-[18px] text-center">
                    <FontAwesomeIcon v-if="item.icon" :icon="item.icon" />
                </span>
                {{ item.title }}
            </span>
            <span
                v-if="!isActive && item.badge && item.badge > 0"
                class="rounded-full px-1.5 py-0.5 text-[11px] leading-none font-medium"
                :class="badgeClasses[item.badgeKind ?? 'primary']"
            >
                {{ item.badge }}
            </span>
        </Link>

        <template v-if="isActive">
            <Link
                v-for="child in item.children"
                :key="child.title"
                :href="child.href"
                class="flex items-center justify-between py-2.5 pr-6 pl-[35px] hover:text-brand focus:text-brand"
                :class="
                    isCurrentUrl(child.href)
                        ? 'text-brand'
                        : 'text-sidebar-foreground'
                "
            >
                <span>{{ child.title }}</span>
                <span
                    v-if="child.badge && child.badge > 0"
                    class="rounded-full px-1.5 py-0.5 text-[11px] leading-none font-medium"
                    :class="badgeClasses[child.badgeKind ?? 'primary']"
                >
                    {{ child.badge }}
                </span>
            </Link>
        </template>
    </div>
</template>
