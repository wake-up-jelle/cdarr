<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { faBars } from "@fortawesome/free-solid-svg-icons"
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome"
import { cn } from "@/lib/utils"
import { Button } from '@/components/ui/button'
import { useSidebar } from "./utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()

const { isMobile, state, toggleSidebar } = useSidebar()
</script>

<template>
  <Button
    data-sidebar="trigger"
    data-slot="sidebar-trigger"
    variant="ghost"
    size="icon"
    :class="cn('h-7 w-7', props.class)"
    @click="toggleSidebar"
  >
    <FontAwesomeIcon :icon="faBars" v-if="isMobile || state === 'collapsed'" />
    <FontAwesomeIcon :icon="faBars" v-else />
    <span class="sr-only">Toggle sidebar</span>
  </Button>
</template>
