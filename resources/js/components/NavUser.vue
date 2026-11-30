<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { logout } from '@/routes';
</script>

<template>
    <SidebarMenu>
        <SidebarMenuItem>
            <SidebarMenuButton as-child>
                <Link
                    :href="logout()"
                    as="button"
                    data-test="logout-button"
                    @click="router.flushAll()"
                >
                    <LogOut />
                    <span>Log out</span>
                </Link>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
