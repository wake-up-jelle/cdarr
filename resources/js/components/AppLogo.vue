<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <AppLogoIcon class="size-8 shrink-0 text-white" />
    <span class="ml-1 truncate text-base text-white">{{ name }}</span>
</template>
