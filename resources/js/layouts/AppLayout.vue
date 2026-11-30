<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import { Toaster } from '@/components/ui/sonner';

const isSidebarVisible = ref(false);

const stopListening = router.on('navigate', () => {
    isSidebarVisible.value = false;
});

onUnmounted(stopListening);
</script>

<template>
    <div class="flex h-dvh flex-col">
        <AppHeader @toggle-sidebar="isSidebarVisible = !isSidebarVisible" />

        <div class="relative flex min-h-0 flex-1">
            <AppSidebar :is-visible="isSidebarVisible" />

            <div
                v-if="isSidebarVisible"
                class="fixed inset-0 top-15 z-10 md:hidden"
                @click="isSidebarVisible = false"
            />

            <main class="flex min-w-0 flex-1 flex-col overflow-x-hidden">
                <slot />
            </main>
        </div>

        <Toaster />
    </div>
</template>
