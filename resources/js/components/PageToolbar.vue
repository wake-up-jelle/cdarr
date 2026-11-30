<template>
    <div
        class="flex h-15 shrink-0 items-stretch justify-between bg-toolbar px-2.5 text-toolbar-foreground md:px-5"
    >
        <div class="flex flex-1 items-stretch justify-start overflow-hidden">
            <slot />
        </div>
        <div class="flex flex-1 items-stretch justify-end overflow-hidden">
            <slot name="right" />
        </div>
    </div>
</template>
