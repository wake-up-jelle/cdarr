<script setup lang="ts">
import {
    faCheck,
    faCircle,
    faGear,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { useAdvancedSettings } from '@/composables/useAdvancedSettings';

const { showAdvancedSettings, toggleAdvancedSettings } = useAdvancedSettings();
</script>

<template>
    <button
        type="button"
        class="group relative flex w-min min-w-15 flex-col items-center pt-2.5 text-center hover:text-brand"
        :title="
            showAdvancedSettings
                ? 'Shown, click to hide'
                : 'Hidden, click to show'
        "
        data-test="toggle-advanced-settings"
        @click="toggleAdvancedSettings"
    >
        <span class="relative inline-flex items-center justify-center">
            <FontAwesomeIcon :icon="faGear" class="text-[21px]" />
            <span
                class="pointer-events-none absolute -top-1.5 -right-2 inline-flex size-4 items-center justify-center"
            >
                <FontAwesomeIcon
                    :icon="faCircle"
                    class="absolute text-[16px] text-toolbar"
                />
                <FontAwesomeIcon
                    :icon="showAdvancedSettings ? faCheck : faXmark"
                    class="relative text-[10px]"
                    :class="
                        showAdvancedSettings ? 'text-success' : 'text-danger'
                    "
                />
            </span>
        </span>
        <span
            class="mt-0.5 flex h-6 items-center justify-center overflow-hidden"
        >
            <span
                class="px-[3px] text-[11px] leading-[12px] text-toolbar-foreground group-hover:text-brand"
            >
                {{ showAdvancedSettings ? 'Hide Advanced' : 'Show Advanced' }}
            </span>
        </span>
    </button>
</template>
