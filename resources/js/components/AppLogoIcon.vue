<script setup lang="ts">
defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 100 100"
        v-bind="$attrs"
    >
        <path
            d="M77.58 26.86 A36 36 0 1 0 77.58 73.14"
            fill="none"
            stroke="currentColor"
            stroke-width="15"
            stroke-linecap="round"
        />
        <path
            d="M85.94 36.82 L84.84 16.84 L66.46 32.28 Z"
            fill="currentColor"
            stroke="currentColor"
            stroke-width="4"
            stroke-linejoin="round"
        />
        <path
            d="M40 33 L40 67 L67 50 Z"
            fill="var(--brand)"
            stroke="var(--brand)"
            stroke-width="6"
            stroke-linejoin="round"
        />
    </svg>
</template>
