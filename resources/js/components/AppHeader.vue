<script setup lang="ts">
import {
    faBars,
    faRightFromBracket,
    faUser,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { logout } from '@/routes';
import { queue } from '@/routes/activity';

defineEmits<{
    toggleSidebar: [];
}>();

const page = usePage<{ canLogout?: boolean }>();
const canLogout = computed(() => page.props.canLogout ?? false);
</script>

<template>
    <header
        class="z-30 flex h-15 shrink-0 items-center bg-header text-header-foreground"
    >
        <div class="flex w-15 shrink-0 items-center pl-5 md:w-[210px]">
            <Link :href="queue()" class="flex items-center gap-3">
                <AppLogoIcon class="size-8 text-white md:hidden" />
                <AppLogo class="ml-[26px] hidden h-8 text-white md:block" />
            </Link>
        </div>

        <button
            type="button"
            class="flex h-full w-[45px] items-center justify-center hover:text-brand md:hidden"
            aria-label="Toggle sidebar"
            @click="$emit('toggleSidebar')"
        >
            <FontAwesomeIcon :icon="faBars" class="text-xl" />
        </button>

        <div class="flex flex-1 justify-end pr-5">
            <DropdownMenu v-if="canLogout">
                <DropdownMenuTrigger
                    class="flex h-15 w-[35px] items-center justify-center hover:text-brand focus-visible:text-brand focus-visible:outline-none"
                    aria-label="Actions"
                >
                    <FontAwesomeIcon :icon="faUser" />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="min-w-40">
                    <DropdownMenuItem as-child>
                        <Link
                            :href="logout()"
                            as="button"
                            class="w-full"
                            data-test="logout-button"
                            @click="router.flushAll()"
                        >
                            <FontAwesomeIcon :icon="faRightFromBracket" />
                            Log out
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>
</template>
