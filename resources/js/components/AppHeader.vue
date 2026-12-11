<script setup lang="ts">
import {
    faBars,
    faCheck,
    faCircleHalfStroke,
    faHeart,
    faMoon,
    faRightFromBracket,
    faSun,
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
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/composables/useAppearance';
import { logout } from '@/routes';
import { queue } from '@/routes/activity';
import type { Appearance } from '@/types';

defineEmits<{
    toggleSidebar: [];
}>();

const page = usePage<{
    canLogout?: boolean;
    currentUsername?: string | null;
}>();
const canLogout = computed(() => page.props.canLogout ?? false);
const currentUsername = computed(() => page.props.currentUsername ?? null);

const { appearance, resolvedAppearance, updateAppearance } = useAppearance();

const donateUrl = 'https://github.com/sponsors/wake-up-jelle';

const themes: {
    value: Appearance;
    label: string;
    icon: typeof faCircleHalfStroke;
}[] = [
    { value: 'system', label: 'Auto', icon: faCircleHalfStroke },
    { value: 'light', label: 'Light', icon: faSun },
    { value: 'dark', label: 'Dark', icon: faMoon },
];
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

        <div class="flex flex-1 items-center justify-end gap-1 pr-5">
            <a
                :href="donateUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="hidden h-15 w-[35px] items-center justify-center text-[#c4273c] hover:text-[#e0384f] focus-visible:text-[#e0384f] focus-visible:outline-none sm:flex"
                title="Donate"
                aria-label="Donate"
                data-test="donate-link"
            >
                <FontAwesomeIcon :icon="faHeart" />
            </a>

            <DropdownMenu>
                <DropdownMenuTrigger
                    class="flex h-15 w-[35px] items-center justify-center hover:text-brand focus-visible:text-brand focus-visible:outline-none"
                    title="Theme"
                    aria-label="Theme"
                    data-test="theme-switcher"
                >
                    <FontAwesomeIcon
                        :icon="resolvedAppearance === 'dark' ? faMoon : faSun"
                    />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="min-w-36">
                    <DropdownMenuItem
                        v-for="theme in themes"
                        :key="theme.value"
                        class="flex items-center justify-between"
                        :data-test="`theme-option-${theme.value}`"
                        @select="updateAppearance(theme.value)"
                    >
                        <span class="flex items-center gap-2">
                            <FontAwesomeIcon
                                :icon="theme.icon"
                                class="w-4 text-center"
                            />
                            {{ theme.label }}
                        </span>
                        <FontAwesomeIcon
                            v-if="appearance === theme.value"
                            :icon="faCheck"
                            class="text-xs text-primary"
                        />
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu v-if="canLogout">
                <DropdownMenuTrigger
                    class="flex h-15 w-[35px] items-center justify-center hover:text-brand focus-visible:text-brand focus-visible:outline-none"
                    title="Menu"
                    aria-label="Actions"
                >
                    <FontAwesomeIcon :icon="faUser" />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="min-w-40">
                    <template v-if="currentUsername">
                        <DropdownMenuLabel
                            class="text-xs font-normal text-muted-foreground"
                        >
                            Signed in as
                            <span class="font-semibold text-foreground">{{
                                currentUsername
                            }}</span>
                        </DropdownMenuLabel>
                        <DropdownMenuSeparator />
                    </template>
                    <DropdownMenuItem as-child>
                        <Link
                            :href="logout()"
                            as="button"
                            class="w-full cursor-pointer"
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
