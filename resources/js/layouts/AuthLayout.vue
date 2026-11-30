<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

defineProps<{
    title?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh justify-center bg-background px-4">
        <div class="mt-[50px] w-full max-w-[325px]">
            <div
                class="flex justify-center rounded-t-[4px] bg-panel-header p-2.5"
            >
                <AppLogoIcon class="size-8 text-white" />
            </div>
            <div class="rounded-b-[4px] bg-panel p-5">
                <h1 class="py-2.5 text-center uppercase">{{ title }}</h1>
                <slot />
            </div>
        </div>
    </div>
</template>
