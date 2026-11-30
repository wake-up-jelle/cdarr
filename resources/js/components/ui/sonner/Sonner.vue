<script lang="ts" setup>
import type { ToasterProps } from "vue-sonner"
import { faCircleCheck, faCircleInfo, faCircleXmark, faSpinner, faTriangleExclamation, faXmark } from "@fortawesome/free-solid-svg-icons"
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome"
import { Toaster as Sonner } from "vue-sonner"
import { cn } from "@/lib/utils"

import 'vue-sonner/style.css';

const props = defineProps<ToasterProps>()
</script>

<template>
  <Sonner
    :class="cn('toaster group', props.class)"
    :style="{
      '--normal-bg': 'var(--popover)',
      '--normal-text': 'var(--popover-foreground)',
      '--normal-border': 'var(--border)',
      '--border-radius': 'var(--radius)',
    }"
    v-bind="props"
  >
    <template #success-icon>
      <FontAwesomeIcon :icon="faCircleCheck" class="size-4" />
    </template>
    <template #info-icon>
      <FontAwesomeIcon :icon="faCircleInfo" class="size-4" />
    </template>
    <template #warning-icon>
      <FontAwesomeIcon :icon="faTriangleExclamation" class="size-4" />
    </template>
    <template #error-icon>
      <FontAwesomeIcon :icon="faCircleXmark" class="size-4" />
    </template>
    <template #loading-icon>
      <div>
        <FontAwesomeIcon :icon="faSpinner" class="size-4 animate-spin" />
      </div>
    </template>
    <template #close-icon>
      <FontAwesomeIcon :icon="faXmark" class="size-4" />
    </template>
  </Sonner>
</template>
