<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import { index as arrIndex } from '@/routes/settings/arr';
import { edit as editGeneral } from '@/routes/settings/general';
import { edit as editMediaManagement } from '@/routes/settings/media-management';
import { edit as editUi } from '@/routes/settings/ui';

const sections = [
    {
        title: 'Media Management',
        href: editMediaManagement(),
        summary:
            'Recycle bin, free disk space checks, file dates and permissions',
    },
    {
        title: 'Sonarr',
        href: arrIndex('sonarr'),
        summary: 'Sonarr instances, webhooks and remote path mappings',
    },
    {
        title: 'Radarr',
        href: arrIndex('radarr'),
        summary: 'Radarr instances, webhooks and remote path mappings',
    },
    {
        title: 'General',
        href: editGeneral(),
        summary:
            'Instance name, authentication, API key, proxy, logging and backups',
    },
    {
        title: 'UI',
        href: editUi(),
        summary: 'Theme, date and time formats',
    },
];
</script>

<template>
    <Head title="Settings" />

    <div class="flex min-h-0 flex-1 flex-col">
        <PageToolbar />

        <PageContentBody>
            <div class="space-y-7">
                <div v-for="section in sections" :key="section.title">
                    <Link
                        :href="section.href"
                        class="inline-block border-b border-border pb-0.5 text-[21px] leading-snug text-foreground transition-colors hover:text-muted-foreground"
                        :data-test="`settings-link-${section.title.toLowerCase().replace(/\s+/g, '-')}`"
                    >
                        {{ section.title }}
                    </Link>
                    <p class="mt-2.5 text-sm text-muted-foreground">
                        {{ section.summary }}
                    </p>
                </div>
            </div>
        </PageContentBody>
    </div>
</template>
