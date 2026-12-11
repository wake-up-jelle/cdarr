<script setup lang="ts">
import type { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import { faSpinner } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';

withDefaults(
    defineProps<{
        label: string;
        icon: IconDefinition;
        type?: 'button' | 'submit';
        isSpinning?: boolean;
        isDisabled?: boolean;
    }>(),
    {
        type: 'button',
        isSpinning: false,
        isDisabled: false,
    },
);
</script>

<template>
    <button
        :type="type"
        :disabled="isDisabled || isSpinning"
        class="group flex w-min min-w-15 flex-col items-center pt-2.5 text-center enabled:hover:text-brand disabled:text-disabled"
    >
        <FontAwesomeIcon
            :icon="isSpinning ? faSpinner : icon"
            :spin="isSpinning"
            class="text-[21px]"
        />
        <span
            class="mt-0.5 flex h-6 items-center justify-center overflow-hidden"
        >
            <span
                class="px-[3px] text-[11px] leading-[12px] text-toolbar-foreground group-enabled:group-hover:text-brand group-disabled:text-disabled"
            >
                {{ label }}
            </span>
        </span>
    </button>
</template>
