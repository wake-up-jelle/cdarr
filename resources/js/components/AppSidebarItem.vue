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
            class="block px-6 py-3 hover:text-brand focus:text-brand"
            :class="[
                isCurrentUrl(item.href)
                    ? 'text-brand'
                    : 'text-sidebar-foreground',
                { 'bg-sidebar-accent': isActive },
            ]"
        >
            <span class="mr-[7px] inline-block w-[18px] text-center">
                <FontAwesomeIcon v-if="item.icon" :icon="item.icon" />
            </span>
            {{ item.title }}
        </Link>

        <template v-if="isActive">
            <Link
                v-for="child in item.children"
                :key="child.title"
                :href="child.href"
                class="block py-2.5 pr-6 pl-[35px] hover:text-brand focus:text-brand"
                :class="
                    isCurrentUrl(child.href)
                        ? 'text-brand'
                        : 'text-sidebar-foreground'
                "
            >
                {{ child.title }}
            </Link>
        </template>
    </div>
</template>
