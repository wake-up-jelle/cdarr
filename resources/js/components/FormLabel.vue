<script setup lang="ts">
defineProps<{
    for?: string;
    hasError?: boolean;
    isAdvanced?: boolean;
}>();
</script>

<template>
    <label
        :for="$props.for"
        class="flex min-h-[35px] shrink-0 grow-0 basis-[250px] justify-start pt-2 font-bold min-[1200px]:mr-5 min-[1200px]:justify-end min-[1200px]:text-end"
        :class="{
            'text-danger': hasError,
            'text-[#ff902b]': !hasError && isAdvanced,
        }"
    >
        <slot />
    </label>
</template>
