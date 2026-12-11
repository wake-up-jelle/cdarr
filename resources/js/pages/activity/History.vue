<script setup lang="ts">
import {
    faArrowsRotate,
    faBan,
    faCircleCheck,
    faCircleInfo,
    faCircleXmark,
    faClockRotateLeft,
    faFilm,
    faForwardStep,
    faRotateLeft,
    faRotateRight,
    faSliders,
    faTv,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import HistoryController from '@/actions/App/Http/Controllers/Activity/HistoryController';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import TableOptionsModal from '@/components/TableOptionsModal.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useDateFormat } from '@/composables/useDateFormat';
import { useTablePageSize } from '@/composables/useTablePageSize';
import { history as historyRoute } from '@/routes/activity';

type ConversionSource = {
    name: string;
    type: 'radarr' | 'sonarr';
};

type CompatibilityCheck = {
    area: string;
    label: string;
    passed: boolean;
    detail: string;
};

type HistoryConversion = {
    id: number;
    fileName: string;
    directory: string;
    path: string;
    outputPath: string | null;
    recycledPath: string | null;
    status: 'done' | 'skipped' | 'failed' | 'cancelled';
    statusLabel: string;
    source: ConversionSource | null;
    duration: number | null;
    elapsedSeconds: number | null;
    steps: string[];
    checks: CompatibilityCheck[];
    command: string | null;
    ffmpegOutput: string | null;
    error: string | null;
    startedAt: string | null;
    finishedAt: string | null;
    canRetry: boolean;
    canRestore: boolean;
};

type PaginatedConversions = {
    data: HistoryConversion[];
    currentPage: number;
    lastPage: number;
    from: number | null;
    to: number | null;
    total: number;
    prevPageUrl: string | null;
    nextPageUrl: string | null;
};

const props = defineProps<{
    statusFilter: string | null;
    pageSize: number;
    conversions: PaginatedConversions;
}>();

const filters = [
    { value: null, label: 'All' },
    { value: 'done', label: 'Done' },
    { value: 'skipped', label: 'Skipped' },
    { value: 'failed', label: 'Failed' },
    { value: 'cancelled', label: 'Cancelled' },
] as const;

const isRefreshing = ref(false);
const isOptionsOpen = ref(false);
const retryingIds = ref<number[]>([]);
const restoringIds = ref<number[]>([]);
const inspecting = ref<HistoryConversion | null>(null);

const isInspectingOpen = computed({
    get: () => inspecting.value !== null,
    set: (open: boolean) => {
        if (!open) {
            inspecting.value = null;
        }
    },
});

const inspectingFailedChecks = computed(
    () => inspecting.value?.checks.filter((check) => !check.passed) ?? [],
);

const inspectingPassedChecks = computed(
    () => inspecting.value?.checks.filter((check) => check.passed) ?? [],
);

function refresh(): void {
    if (isRefreshing.value) {
        return;
    }

    isRefreshing.value = true;

    router.reload({
        only: ['conversions', 'queueCount'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
}

const { applyPageSize, buildQuery } = useTablePageSize(
    'history',
    25,
    () => props.pageSize,
    (query) => historyRoute.url({ query }),
    () => ({ status: props.statusFilter }),
);

function setFilter(status: string | null): void {
    const query = buildQuery({ status });

    router.get(
        historyRoute.url(Object.keys(query).length > 0 ? { query } : undefined),
        {},
        { preserveScroll: true },
    );
}

function retry(conversion: HistoryConversion): void {
    if (retryingIds.value.includes(conversion.id)) {
        return;
    }

    retryingIds.value = [...retryingIds.value, conversion.id];

    router.post(
        HistoryController.retry.url(conversion.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                inspecting.value = null;
            },
            onFinish: () => {
                retryingIds.value = retryingIds.value.filter(
                    (id) => id !== conversion.id,
                );
            },
        },
    );
}

function restore(conversion: HistoryConversion): void {
    if (
        restoringIds.value.includes(conversion.id) ||
        !window.confirm(
            `Restore the original ${conversion.fileName}? This replaces the converted file with the backup from the recycle bin.`,
        )
    ) {
        return;
    }

    restoringIds.value = [...restoringIds.value, conversion.id];

    router.post(
        HistoryController.restore.url(conversion.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                inspecting.value = null;
            },
            onFinish: () => {
                restoringIds.value = restoringIds.value.filter(
                    (id) => id !== conversion.id,
                );
            },
        },
    );
}

function clock(seconds: number | null): string {
    if (seconds === null) {
        return '—';
    }

    const total = Math.max(0, Math.round(seconds));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const rest = total % 60;

    return [hours, minutes, rest]
        .map((part) => String(part).padStart(2, '0'))
        .join(':');
}

const { formatDateCell, formatDateTime } = useDateFormat();
</script>

<template>
    <Head title="History" />

    <PageToolbar>
        <PageToolbarButton
            label="Refresh"
            :icon="faArrowsRotate"
            :is-spinning="isRefreshing"
            @click="refresh"
        />
        <PageToolbarButton
            label="Options"
            :icon="faSliders"
            data-test="history-options"
            @click="isOptionsOpen = true"
        />

        <template #right>
            <div class="flex items-center gap-1">
                <button
                    v-for="filter in filters"
                    :key="filter.label"
                    type="button"
                    class="rounded-[4px] px-2.5 py-1 text-xs transition-colors"
                    :class="
                        statusFilter === filter.value
                            ? 'bg-primary text-primary-foreground'
                            : 'text-toolbar-foreground/80 hover:bg-white/10 hover:text-toolbar-foreground'
                    "
                    :data-test="`history-filter-${filter.value ?? 'all'}`"
                    @click="setFilter(filter.value)"
                >
                    {{ filter.label }}
                </button>
            </div>
        </template>
    </PageToolbar>

    <PageContentBody>
        <div
            v-if="conversions.data.length === 0"
            class="flex flex-col items-center justify-center rounded-[4px] bg-card px-6 py-12 text-center shadow-[0_0_10px_1px_rgba(0,0,0,0.1)]"
            data-test="history-empty"
        >
            <FontAwesomeIcon
                :icon="faClockRotateLeft"
                class="mb-3 text-3xl text-muted-foreground"
            />
            <p class="text-lg font-light">
                {{
                    statusFilter
                        ? `No ${statusFilter} conversions`
                        : 'No conversion history yet'
                }}
            </p>
            <p class="mt-1 max-w-md text-sm text-muted-foreground">
                Completed, skipped, failed, and cancelled conversions will
                appear here.
            </p>
        </div>

        <div v-else class="space-y-4">
            <div
                class="overflow-x-auto rounded-[4px] bg-card shadow-[0_0_10px_1px_rgba(0,0,0,0.1)]"
            >
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border/60 text-left text-xs text-muted-foreground"
                        >
                            <th class="px-3 py-2.5 font-medium">Status</th>
                            <th class="px-3 py-2.5 font-medium">Source</th>
                            <th class="w-full px-3 py-2.5 font-medium">File</th>
                            <th
                                class="px-3 py-2.5 font-medium whitespace-nowrap"
                            >
                                Time
                            </th>
                            <th
                                class="px-3 py-2.5 font-medium whitespace-nowrap"
                            >
                                Finished
                            </th>
                            <th class="w-20 px-3 py-2.5" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="conversion in conversions.data"
                            :key="conversion.id"
                            class="border-b border-border/40 last:border-b-0 hover:bg-accent/50"
                            :data-test="`history-row-${conversion.id}`"
                        >
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <Badge
                                    v-if="conversion.status === 'done'"
                                    variant="outline"
                                    class="border-success/50 text-success"
                                >
                                    <FontAwesomeIcon :icon="faCircleCheck" />
                                    Done
                                </Badge>
                                <Badge
                                    v-else-if="conversion.status === 'skipped'"
                                    variant="secondary"
                                    :title="conversion.statusLabel"
                                >
                                    <FontAwesomeIcon :icon="faForwardStep" />
                                    Skipped
                                </Badge>
                                <Badge
                                    v-else-if="conversion.status === 'failed'"
                                    variant="outline"
                                    class="border-destructive/60 text-destructive"
                                >
                                    <FontAwesomeIcon :icon="faCircleXmark" />
                                    Failed
                                </Badge>
                                <Badge v-else variant="secondary">
                                    <FontAwesomeIcon :icon="faBan" />
                                    Cancelled
                                </Badge>
                            </td>
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <Badge
                                    v-if="conversion.source"
                                    variant="outline"
                                >
                                    <FontAwesomeIcon
                                        :icon="
                                            conversion.source.type === 'sonarr'
                                                ? faTv
                                                : faFilm
                                        "
                                    />
                                    {{ conversion.source.name }}
                                </Badge>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    Manual
                                </span>
                            </td>
                            <td class="max-w-0 px-3 py-2.5">
                                <div
                                    class="truncate"
                                    :title="conversion.fileName"
                                >
                                    {{ conversion.fileName }}
                                </div>
                                <div
                                    v-if="conversion.error"
                                    class="truncate text-xs text-destructive"
                                    :title="conversion.error"
                                >
                                    {{ conversion.error }}
                                </div>
                                <div
                                    v-else
                                    class="truncate text-xs text-muted-foreground"
                                    :title="
                                        conversion.outputPath ?? conversion.path
                                    "
                                >
                                    {{ conversion.directory }}
                                </div>
                            </td>
                            <td
                                class="px-3 py-2.5 text-xs whitespace-nowrap text-muted-foreground tabular-nums"
                            >
                                {{ clock(conversion.elapsedSeconds) }}
                            </td>
                            <td
                                class="px-3 py-2.5 text-xs whitespace-nowrap text-muted-foreground"
                                :title="formatDateTime(conversion.finishedAt)"
                            >
                                {{ formatDateCell(conversion.finishedAt) }}
                            </td>
                            <td
                                class="px-3 py-2.5 text-right whitespace-nowrap"
                            >
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        v-if="conversion.canRestore"
                                        type="button"
                                        class="text-muted-foreground hover:text-primary disabled:opacity-50"
                                        :disabled="
                                            restoringIds.includes(conversion.id)
                                        "
                                        :aria-label="`Restore original ${conversion.fileName}`"
                                        title="Restore original"
                                        :data-test="`restore-conversion-${conversion.id}`"
                                        @click="restore(conversion)"
                                    >
                                        <FontAwesomeIcon :icon="faRotateLeft" />
                                    </button>
                                    <button
                                        v-if="conversion.canRetry"
                                        type="button"
                                        class="text-muted-foreground hover:text-primary disabled:opacity-50"
                                        :disabled="
                                            retryingIds.includes(conversion.id)
                                        "
                                        :aria-label="`Retry ${conversion.fileName}`"
                                        title="Retry conversion"
                                        :data-test="`retry-conversion-${conversion.id}`"
                                        @click="retry(conversion)"
                                    >
                                        <FontAwesomeIcon
                                            :icon="faRotateRight"
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        class="text-muted-foreground hover:text-foreground"
                                        :aria-label="`Inspect ${conversion.fileName}`"
                                        title="Details"
                                        :data-test="`inspect-history-${conversion.id}`"
                                        @click="inspecting = conversion"
                                    >
                                        <FontAwesomeIcon :icon="faCircleInfo" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="conversions.lastPage > 1"
                class="flex items-center justify-between text-xs text-muted-foreground"
            >
                <span>
                    Showing {{ conversions.from }}–{{ conversions.to }} of
                    {{ conversions.total }}
                </span>
                <div class="flex gap-2">
                    <Button
                        v-if="conversions.prevPageUrl"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="conversions.prevPageUrl" preserve-scroll>
                            Previous
                        </Link>
                    </Button>
                    <Button
                        v-if="conversions.nextPageUrl"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="conversions.nextPageUrl" preserve-scroll>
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
            class="max-h-[90vh] overflow-x-hidden overflow-y-auto sm:max-w-[650px]"
        >
            <DialogHeader>
                <DialogTitle class="truncate pr-6" :title="inspecting.fileName">
                    {{ inspecting.fileName }}
                </DialogTitle>
                <DialogDescription class="font-mono text-xs break-all">
                    {{ inspecting.path }}
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-4 text-sm">
                <Alert v-if="inspecting.error" variant="destructive">
                    <AlertDescription>{{ inspecting.error }}</AlertDescription>
                </Alert>

                <div
                    class="grid grid-cols-2 gap-3 rounded-[4px] bg-muted/50 p-3 sm:grid-cols-4"
                >
                    <div>
                        <div class="text-xs text-muted-foreground">Status</div>
                        <div class="font-medium">
                            {{ inspecting.statusLabel }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Source</div>
                        <div class="font-medium">
                            {{ inspecting.source?.name ?? 'Manual' }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">
                            Conversion time
                        </div>
                        <div class="font-medium tabular-nums">
                            {{ clock(inspecting.elapsedSeconds) }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">
                            Finished
                        </div>
                        <div
                            class="font-medium"
                            :title="formatDateTime(inspecting.finishedAt)"
                        >
                            {{ formatDateCell(inspecting.finishedAt) }}
                        </div>
                    </div>
                </div>

                <div
                    v-if="
                        inspecting.outputPath &&
                        inspecting.outputPath !== inspecting.path
                    "
                    class="text-xs"
                >
                    <div class="text-muted-foreground">Output file</div>
                    <div class="font-mono break-all">
                        {{ inspecting.outputPath }}
                    </div>
                </div>

                <div v-if="inspecting.recycledPath" class="text-xs">
                    <div class="text-muted-foreground">Original backup</div>
                    <div class="font-mono break-all">
                        {{ inspecting.recycledPath }}
                    </div>
                </div>

                <div v-if="inspecting.checks.length > 0">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <h3
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Profile checks
                        </h3>
                        <span class="text-xs text-muted-foreground">
                            <span
                                v-if="inspectingFailedChecks.length > 0"
                                class="text-destructive"
                            >
                                {{ inspectingFailedChecks.length }} failed
                            </span>
                            <template
                                v-if="
                                    inspectingFailedChecks.length > 0 &&
                                    inspectingPassedChecks.length > 0
                                "
                            >
                                ·
                            </template>
                            <span
                                v-if="inspectingPassedChecks.length > 0"
                                class="text-success"
                            >
                                {{ inspectingPassedChecks.length }} passed
                            </span>
                        </span>
                    </div>

                    <ul
                        class="divide-y divide-border/40 rounded-[4px] border border-border/50"
                    >
                        <li
                            v-for="(check, index) in [
                                ...inspectingFailedChecks,
                                ...inspectingPassedChecks,
                            ]"
                            :key="index"
                            class="flex items-start gap-2.5 px-3 py-2 text-xs"
                        >
                            <FontAwesomeIcon
                                :icon="
                                    check.passed ? faCircleCheck : faCircleXmark
                                "
                                class="mt-0.5 shrink-0"
                                :class="
                                    check.passed
                                        ? 'text-success'
                                        : 'text-destructive'
                                "
                            />
                            <span class="w-28 shrink-0 font-medium">
                                {{ check.label }}
                            </span>
                            <span
                                class="min-w-0 flex-1"
                                :class="
                                    check.passed
                                        ? 'text-muted-foreground'
                                        : 'text-foreground'
                                "
                            >
                                {{ check.detail }}
                            </span>
                        </li>
                    </ul>
                </div>

                <div v-if="inspecting.steps.length > 0">
                    <h3
                        class="mb-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Conversion plan
                    </h3>
                    <ul class="space-y-1.5 text-sm">
                        <li
                            v-for="(step, index) in inspecting.steps"
                            :key="index"
                            class="flex gap-2"
                        >
                            <span class="text-muted-foreground">•</span>
                            <span>{{ step }}</span>
                        </li>
                    </ul>
                </div>

                <details v-if="inspecting.command" class="text-xs">
                    <summary
                        class="cursor-pointer font-medium text-muted-foreground hover:text-foreground"
                    >
                        ffmpeg command
                    </summary>
                    <pre
                        class="mt-2 overflow-x-auto rounded-[4px] bg-muted p-3 font-mono text-xs break-all whitespace-pre-wrap"
                        >{{ inspecting.command }}</pre>
                </details>

                <details
                    v-if="inspecting.ffmpegOutput"
                    :open="inspecting.status === 'failed'"
                    class="text-xs"
                    data-test="ffmpeg-output"
                >
                    <summary
                        class="cursor-pointer font-medium text-muted-foreground hover:text-foreground"
                    >
                        ffmpeg output
                    </summary>
                    <pre
                        class="mt-2 max-h-64 overflow-auto rounded-[4px] bg-muted p-3 font-mono text-xs break-words whitespace-pre-wrap"
                        >{{ inspecting.ffmpegOutput }}</pre>
                </details>
            </div>

            <DialogFooter v-if="inspecting.canRetry || inspecting.canRestore">
                <Button
                    v-if="inspecting.canRestore"
                    type="button"
                    variant="outline"
                    :disabled="restoringIds.includes(inspecting.id)"
                    data-test="restore-original-button"
                    @click="restore(inspecting)"
                >
                    <FontAwesomeIcon :icon="faRotateLeft" />
                    Restore Original
                </Button>
                <Button
                    v-if="inspecting.canRetry"
                    type="button"
                    variant="outline"
                    :disabled="retryingIds.includes(inspecting.id)"
                    @click="retry(inspecting)"
                >
                    <FontAwesomeIcon :icon="faRotateRight" />
                    Retry conversion
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <TableOptionsModal
        v-model:open="isOptionsOpen"
        :page-size="pageSize"
        @save="applyPageSize"
    />
</template>
