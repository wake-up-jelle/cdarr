<script setup lang="ts">
import {
    faArrowsRotate,
    faBug,
    faCircleInfo,
    faSliders,
    faTrashCan,
    faTriangleExclamation,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EventsController from '@/actions/App/Http/Controllers/System/EventsController';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import TableOptionsModal from '@/components/TableOptionsModal.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useDateFormat } from '@/composables/useDateFormat';
import { useTablePageSize } from '@/composables/useTablePageSize';
import { events as eventsRoute } from '@/routes/system';

type SystemEventItem = {
    id: number;
    level: 'info' | 'warning' | 'error';
    levelLabel: string;
    component: string;
    message: string;
    context: Record<string, unknown> | null;
    exception: string | null;
    createdAt: string;
};

type PaginatedEvents = {
    data: SystemEventItem[];
    currentPage: number;
    lastPage: number;
    from: number | null;
    to: number | null;
    total: number;
    prevPageUrl: string | null;
    nextPageUrl: string | null;
};

const props = defineProps<{
    levelFilter: string | null;
    pageSize: number;
    events: PaginatedEvents;
}>();

const filters = [
    { value: null, label: 'All' },
    { value: 'info', label: 'Info' },
    { value: 'warning', label: 'Warning' },
    { value: 'error', label: 'Error' },
] as const;

const isRefreshing = ref(false);
const isClearing = ref(false);
const isOptionsOpen = ref(false);
const inspecting = ref<SystemEventItem | null>(null);

const { formatDateCell, formatDateTime } = useDateFormat();

const isInspectingOpen = computed({
    get: () => inspecting.value !== null,
    set: (open: boolean) => {
        if (!open) {
            inspecting.value = null;
        }
    },
});

function refresh(): void {
    if (isRefreshing.value) {
        return;
    }

    isRefreshing.value = true;

    router.reload({
        only: ['events'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
}

function clearEvents(): void {
    if (
        isClearing.value ||
        props.events.total === 0 ||
        !window.confirm('Clear all recorded events? This cannot be undone.')
    ) {
        return;
    }

    isClearing.value = true;

    router.delete(EventsController.destroy.url(), {
        preserveScroll: true,
        onFinish: () => {
            isClearing.value = false;
        },
    });
}

const { applyPageSize, buildQuery } = useTablePageSize(
    'events',
    50,
    () => props.pageSize,
    (query) => eventsRoute.url({ query }),
    () => ({ level: props.levelFilter }),
);

function setFilter(level: string | null): void {
    const query = buildQuery({ level });

    router.get(
        eventsRoute.url(Object.keys(query).length > 0 ? { query } : undefined),
        {},
        { preserveScroll: true },
    );
}

function levelIcon(level: SystemEventItem['level']) {
    switch (level) {
        case 'error':
            return faBug;
        case 'warning':
            return faTriangleExclamation;
        default:
            return faCircleInfo;
    }
}

function levelIconClass(level: SystemEventItem['level']): string {
    switch (level) {
        case 'error':
            return 'text-danger';
        case 'warning':
            return 'text-warning';
        default:
            return 'text-info';
    }
}

function formatContext(context: Record<string, unknown>): string {
    return JSON.stringify(context, null, 2);
}
</script>

<template>
    <Head title="Events" />

    <PageToolbar>
        <PageToolbarButton
            label="Refresh"
            :icon="faArrowsRotate"
            :is-spinning="isRefreshing"
            data-test="refresh-events"
            @click="refresh"
        />
        <PageToolbarButton
            label="Clear"
            :icon="faTrashCan"
            :is-spinning="isClearing"
            :is-disabled="events.total === 0"
            data-test="clear-events"
            @click="clearEvents"
        />
        <PageToolbarButton
            label="Options"
            :icon="faSliders"
            data-test="events-options"
            @click="isOptionsOpen = true"
        />
    </PageToolbar>

    <PageContentBody>
        <div
            class="mb-4 flex flex-wrap items-center justify-between gap-2"
            data-test="events-filters"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <Button
                    v-for="filter in filters"
                    :key="filter.label"
                    type="button"
                    size="sm"
                    :variant="
                        levelFilter === filter.value ? 'default' : 'outline'
                    "
                    :data-test="`filter-${filter.value ?? 'all'}`"
                    @click="setFilter(filter.value)"
                >
                    {{ filter.label }}
                </Button>
            </div>

            <span
                v-if="events.total > 0"
                class="text-xs text-muted-foreground tabular-nums"
            >
                {{ events.from }}–{{ events.to }} of {{ events.total }}
            </span>
        </div>

        <Alert
            v-if="events.data.length === 0"
            class="border-info/30 bg-info/10"
            data-test="events-empty"
        >
            <FontAwesomeIcon :icon="faCircleInfo" class="text-info" />
            <AlertDescription>
                {{
                    levelFilter
                        ? `No ${levelFilter} events found.`
                        : 'No events found.'
                }}
            </AlertDescription>
        </Alert>

        <div
            v-else
            class="overflow-x-auto rounded-[4px] bg-card shadow-[0_0_10px_1px_rgba(0,0,0,0.1)]"
        >
            <table class="w-full text-sm">
                <thead>
                    <tr
                        class="border-b border-border/60 text-left text-xs text-muted-foreground"
                    >
                        <th class="w-10 px-3 py-2.5" />
                        <th class="w-44 px-3 py-2.5 font-medium">Component</th>
                        <th class="px-3 py-2.5 font-medium">Message</th>
                        <th class="w-40 px-3 py-2.5 font-medium">Time</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="event in events.data"
                        :key="event.id"
                        class="cursor-pointer border-b border-border/40 last:border-b-0 hover:bg-accent/50"
                        data-test="event-row"
                        @click="inspecting = event"
                    >
                        <td class="px-3 py-2.5 text-center">
                            <FontAwesomeIcon
                                :icon="levelIcon(event.level)"
                                :class="levelIconClass(event.level)"
                                :title="event.levelLabel"
                            />
                        </td>
                        <td
                            class="px-3 py-2.5 font-medium whitespace-nowrap text-muted-foreground"
                        >
                            {{ event.component }}
                        </td>
                        <td class="max-w-0 px-3 py-2.5">
                            <div class="truncate" :title="event.message">
                                {{ event.message }}
                            </div>
                        </td>
                        <td
                            class="px-3 py-2.5 text-xs whitespace-nowrap text-muted-foreground"
                            :title="formatDateTime(event.createdAt)"
                        >
                            {{ formatDateCell(event.createdAt) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <div
                v-if="events.lastPage > 1"
                class="flex items-center justify-between border-t border-border/60 px-3 py-2.5 text-xs text-muted-foreground"
            >
                <span>
                    Page {{ events.currentPage }} of {{ events.lastPage }}
                </span>
                <div class="flex items-center gap-2">
                    <Button
                        v-if="events.prevPageUrl"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="events.prevPageUrl" preserve-scroll>
                            Previous
                        </Link>
                    </Button>
                    <Button
                        v-if="events.nextPageUrl"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="events.nextPageUrl" preserve-scroll>
                            Next
                        </Link>
                    </Button>
                </div>
            </div>
        </div>
    </PageContentBody>

    <Dialog v-model:open="isInspectingOpen">
        <DialogContent
            v-if="inspecting"
            class="max-h-[90vh] overflow-x-hidden overflow-y-auto sm:max-w-[700px]"
            data-test="event-details-dialog"
        >
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2 pr-6">
                    <FontAwesomeIcon
                        :icon="levelIcon(inspecting.level)"
                        :class="levelIconClass(inspecting.level)"
                    />
                    <span>{{ inspecting.component }}</span>
                </DialogTitle>
                <DialogDescription>
                    {{ formatDateTime(inspecting.createdAt) }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4 text-sm">
                <div>
                    <div class="mb-1 text-xs font-medium text-muted-foreground">
                        Message
                    </div>
                    <pre
                        class="overflow-x-auto rounded-[4px] bg-muted p-3 font-mono text-xs break-words whitespace-pre-wrap"
                        >{{ inspecting.message }}</pre>
                </div>

                <div v-if="inspecting.context">
                    <div class="mb-1 text-xs font-medium text-muted-foreground">
                        Context
                    </div>
                    <pre
                        class="overflow-x-auto rounded-[4px] bg-muted p-3 font-mono text-xs break-words whitespace-pre-wrap"
                        >{{ formatContext(inspecting.context) }}</pre>
                </div>

                <div v-if="inspecting.exception">
                    <div class="mb-1 text-xs font-medium text-muted-foreground">
                        Exception
                    </div>
                    <pre
                        class="max-h-72 overflow-auto rounded-[4px] bg-muted p-3 font-mono text-xs break-all whitespace-pre-wrap"
                        >{{ inspecting.exception }}</pre>
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <TableOptionsModal
        v-model:open="isOptionsOpen"
        :page-size="pageSize"
        @save="applyPageSize"
    />
</template>
