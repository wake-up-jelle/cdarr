<script setup lang="ts">
import {
    faArrowsRotate,
    faCircleCheck,
    faCircleInfo,
    faCircleXmark,
    faClock,
    faFilm,
    faGear,
    faSpinner,
    faTv,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import QueueController from '@/actions/App/Http/Controllers/Activity/QueueController';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { index as arrIndex } from '@/routes/settings/arr';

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

type QueuedConversion = {
    id: number;
    fileName: string;
    directory: string;
    path: string;
    status: string;
    statusLabel: string;
    source: ConversionSource | null;
    percent: number | null;
    duration: number | null;
    secondsDone: number | null;
    speed: number | null;
    secondsLeft: number | null;
    steps: string[];
    checks: CompatibilityCheck[];
    command: string | null;
    createdAt: string | null;
    startedAt: string | null;
    cancelRequested: boolean;
};

const props = defineProps<{
    hasArrConnections: boolean;
    conversions: QueuedConversion[];
}>();

usePoll(2000, { only: ['conversions', 'queueCount'] });

const cancellingIds = ref<number[]>([]);
const isRefreshing = ref(false);
const inspectingId = ref<number | null>(null);
const now = ref(Date.now());
let clockTimer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    clockTimer = setInterval(() => {
        now.value = Date.now();
    }, 1000);
});

onUnmounted(() => {
    if (clockTimer !== null) {
        clearInterval(clockTimer);
    }
});

const activeConversions = computed(() =>
    props.conversions.filter((conversion) => conversion.status !== 'queued'),
);

const queuedConversions = computed(() =>
    props.conversions.filter((conversion) => conversion.status === 'queued'),
);

const inspecting = computed(
    () =>
        props.conversions.find(
            (conversion) => conversion.id === inspectingId.value,
        ) ?? null,
);

const inspectingFailedChecks = computed(
    () => inspecting.value?.checks.filter((check) => !check.passed) ?? [],
);

const inspectingPassedChecks = computed(
    () => inspecting.value?.checks.filter((check) => check.passed) ?? [],
);

const isInspectingOpen = computed({
    get: () => inspecting.value !== null,
    set: (open: boolean) => {
        if (!open) {
            inspectingId.value = null;
        }
    },
});

const toolbarSummary = computed(() => {
    const parts: string[] = [];

    if (activeConversions.value.length > 0) {
        parts.push(`${activeConversions.value.length} active`);
    }

    if (queuedConversions.value.length > 0) {
        parts.push(`${queuedConversions.value.length} queued`);
    }

    return parts.join(' · ');
});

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

function clock(seconds: number | null): string {
    if (seconds === null) {
        return '';
    }

    const total = Math.max(0, Math.round(seconds));
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const rest = total % 60;

    return [hours, minutes, rest]
        .map((part) => String(part).padStart(2, '0'))
        .join(':');
}

function elapsedSeconds(startedAt: string | null): number | null {
    if (!startedAt) {
        return null;
    }

    return Math.max(0, (now.value - new Date(startedAt).getTime()) / 1000);
}

function relativeTime(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const diffSeconds = Math.max(
        0,
        Math.round((now.value - new Date(iso).getTime()) / 1000),
    );

    if (diffSeconds < 60) {
        return 'just now';
    }

    const diffMinutes = Math.floor(diffSeconds / 60);

    if (diffMinutes < 60) {
        return `${diffMinutes}m ago`;
    }

    const diffHours = Math.floor(diffMinutes / 60);

    if (diffHours < 24) {
        return `${diffHours}h ago`;
    }

    return `${Math.floor(diffHours / 24)}d ago`;
}

function operationLabel(steps: string[]): string | null {
    if (steps.length === 0) {
        return null;
    }

    if (steps.some((step) => step.startsWith('Encode video'))) {
        return 'Full encode';
    }

    if (
        steps.some(
            (step) =>
                step.startsWith('Make an AAC') ||
                step.startsWith('Convert audio'),
        )
    ) {
        return 'Audio encode';
    }

    return 'Remux';
}

function canCancel(conversion: QueuedConversion): boolean {
    return (
        ['queued', 'converting'].includes(conversion.status) &&
        !conversion.cancelRequested
    );
}

function cancel(conversion: QueuedConversion): void {
    if (cancellingIds.value.includes(conversion.id)) {
        return;
    }

    if (
        conversion.status === 'converting' &&
        !window.confirm(`Stop converting ${conversion.fileName}?`)
    ) {
        return;
    }

    cancellingIds.value = [...cancellingIds.value, conversion.id];

    router.post(
        QueueController.cancel.url(conversion.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                cancellingIds.value = cancellingIds.value.filter(
                    (id) => id !== conversion.id,
                );
            },
        },
    );
}
</script>

<template>
    <Head title="Queue" />

    <PageToolbar>
        <PageToolbarButton
            label="Refresh"
            :icon="faArrowsRotate"
            :is-spinning="isRefreshing"
            @click="refresh"
        />

        <template #right>
            <span
                v-if="toolbarSummary"
                class="flex items-center text-xs text-toolbar-foreground/80"
            >
                {{ toolbarSummary }}
            </span>
        </template>
    </PageToolbar>

    <PageContentBody>
        <div
            v-if="conversions.length === 0"
            class="flex flex-col items-center justify-center rounded-[4px] bg-card px-6 py-12 text-center shadow-[0_0_10px_1px_rgba(0,0,0,0.1)]"
            data-test="queue-empty"
        >
            <FontAwesomeIcon
                :icon="hasArrConnections ? faCircleCheck : faFilm"
                class="mb-3 text-3xl text-muted-foreground"
            />
            <p class="text-lg font-light">Queue is empty</p>
            <p class="mt-1 max-w-md text-sm text-muted-foreground">
                <template v-if="hasArrConnections">
                    New imports and upgrades from Radarr and Sonarr will appear
                    here automatically.
                </template>
                <template v-else>
                    Connect Radarr or Sonarr in Settings so new imports and
                    upgrades convert automatically.
                </template>
            </p>
            <div v-if="!hasArrConnections" class="mt-4 flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <Link :href="arrIndex('radarr')">
                        <FontAwesomeIcon :icon="faFilm" />
                        Connect Radarr
                    </Link>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <Link :href="arrIndex('sonarr')">
                        <FontAwesomeIcon :icon="faTv" />
                        Connect Sonarr
                    </Link>
                </Button>
            </div>
        </div>

        <div v-else class="space-y-6">
            <section v-if="activeConversions.length > 0" class="space-y-3">
                <div
                    v-for="conversion in activeConversions"
                    :key="conversion.id"
                    class="rounded-[4px] bg-card p-4 shadow-[0_0_10px_1px_rgba(0,0,0,0.1)]"
                    :data-test="`queue-row-${conversion.id}`"
                >
                    <div
                        class="mb-2 flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Badge
                                v-if="conversion.cancelRequested"
                                variant="outline"
                                class="border-destructive/60 text-destructive"
                            >
                                <FontAwesomeIcon :icon="faSpinner" spin />
                                Cancelling
                            </Badge>
                            <Badge
                                v-else-if="conversion.status === 'converting'"
                                variant="default"
                            >
                                <FontAwesomeIcon :icon="faGear" spin />
                                {{ conversion.statusLabel }}
                            </Badge>
                            <Badge
                                v-else-if="conversion.status === 'verifying'"
                                variant="outline"
                                class="border-warning/60 text-warning"
                            >
                                <FontAwesomeIcon :icon="faSpinner" spin />
                                {{ conversion.statusLabel }}
                            </Badge>
                            <Badge
                                v-else
                                variant="outline"
                                class="border-success/50 text-success"
                            >
                                <FontAwesomeIcon :icon="faCircleCheck" />
                                {{ conversion.statusLabel }}
                            </Badge>

                            <Badge v-if="conversion.source" variant="outline">
                                <FontAwesomeIcon
                                    :icon="
                                        conversion.source.type === 'sonarr'
                                            ? faTv
                                            : faFilm
                                    "
                                />
                                {{ conversion.source.name }}
                            </Badge>

                            <Badge
                                v-if="operationLabel(conversion.steps)"
                                variant="secondary"
                            >
                                {{ operationLabel(conversion.steps) }}
                            </Badge>
                        </div>

                        <div class="flex items-center gap-1">
                            <Button
                                v-if="
                                    conversion.steps.length > 0 ||
                                    conversion.checks.length > 0 ||
                                    conversion.command
                                "
                                type="button"
                                variant="ghost"
                                size="sm"
                                :data-test="`inspect-conversion-${conversion.id}`"
                                @click="inspectingId = conversion.id"
                            >
                                <FontAwesomeIcon :icon="faCircleInfo" />
                                Details
                            </Button>
                            <Button
                                v-if="canCancel(conversion)"
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="text-muted-foreground hover:text-destructive"
                                :disabled="
                                    cancellingIds.includes(conversion.id)
                                "
                                :aria-label="`Remove ${conversion.fileName} from the queue`"
                                :data-test="`cancel-conversion-${conversion.id}`"
                                @click="cancel(conversion)"
                            >
                                <FontAwesomeIcon :icon="faXmark" />
                                Cancel
                            </Button>
                        </div>
                    </div>

                    <div class="mb-3 min-w-0">
                        <div
                            class="truncate text-lg font-normal"
                            :title="conversion.fileName"
                        >
                            {{ conversion.fileName }}
                        </div>
                        <div
                            class="truncate text-xs text-muted-foreground"
                            :title="conversion.path"
                        >
                            {{ conversion.directory }}
                        </div>
                    </div>

                    <div
                        v-if="conversion.percent !== null"
                        class="relative mb-2.5 h-5 overflow-hidden rounded-[4px] bg-muted"
                        role="progressbar"
                        :aria-valuenow="conversion.percent"
                        aria-valuemin="0"
                        aria-valuemax="100"
                    >
                        <span
                            class="absolute inset-0 text-center text-xs leading-5 font-medium text-foreground"
                        >
                            {{ conversion.percent.toFixed(1) }}%
                        </span>
                        <div
                            class="h-full transition-[width] duration-500"
                            :class="
                                conversion.status === 'replacing'
                                    ? 'bg-success'
                                    : 'bg-primary'
                            "
                            :style="{ width: `${conversion.percent}%` }"
                        />
                        <span
                            aria-hidden="true"
                            class="absolute inset-0 text-center text-xs leading-5 font-medium text-primary-foreground transition-[clip-path] duration-500"
                            :style="{
                                clipPath: `inset(0 ${100 - conversion.percent}% 0 0)`,
                            }"
                        >
                            {{ conversion.percent.toFixed(1) }}%
                        </span>
                    </div>

                    <div
                        class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-muted-foreground"
                    >
                        <span
                            v-if="
                                conversion.secondsDone !== null &&
                                conversion.duration !== null
                            "
                        >
                            Position:
                            <strong class="font-medium text-foreground">
                                {{ clock(conversion.secondsDone) }} /
                                {{ clock(conversion.duration) }}
                            </strong>
                        </span>
                        <span v-if="conversion.speed !== null">
                            Speed:
                            <strong class="font-medium text-foreground">
                                {{ conversion.speed.toFixed(1) }}×
                            </strong>
                        </span>
                        <span v-if="conversion.startedAt">
                            Time converting:
                            <strong
                                class="font-medium text-foreground tabular-nums"
                            >
                                {{
                                    clock(elapsedSeconds(conversion.startedAt))
                                }}
                            </strong>
                        </span>
                        <span v-if="conversion.secondsLeft !== null">
                            Time left:
                            <strong
                                class="font-medium text-foreground tabular-nums"
                            >
                                {{ clock(conversion.secondsLeft) }}
                            </strong>
                        </span>
                    </div>

                    <div
                        v-if="conversion.steps.length > 0"
                        class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-border/50 pt-2.5 text-xs text-muted-foreground"
                    >
                        <span class="truncate">
                            {{ conversion.steps.slice(0, 2).join(' · ') }}
                        </span>
                        <button
                            v-if="conversion.steps.length > 2"
                            type="button"
                            class="shrink-0 text-link hover:text-link-hover hover:underline"
                            @click="inspectingId = conversion.id"
                        >
                            +{{ conversion.steps.length - 2 }} more
                        </button>
                    </div>
                </div>
            </section>

            <section v-if="queuedConversions.length > 0">
                <h2
                    v-if="activeConversions.length > 0"
                    class="mb-2 text-sm font-medium text-muted-foreground"
                >
                    Up next ({{ queuedConversions.length }})
                </h2>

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
                                <th class="w-full px-3 py-2.5 font-medium">
                                    File
                                </th>
                                <th
                                    class="px-3 py-2.5 font-medium whitespace-nowrap"
                                >
                                    Queued
                                </th>
                                <th class="w-10 px-3 py-2.5" />
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="conversion in queuedConversions"
                                :key="conversion.id"
                                class="border-b border-border/40 last:border-b-0 hover:bg-accent/50"
                                :data-test="`queue-row-${conversion.id}`"
                            >
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <Badge variant="secondary">
                                        <FontAwesomeIcon :icon="faClock" />
                                        {{ conversion.statusLabel }}
                                    </Badge>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <Badge
                                        v-if="conversion.source"
                                        variant="outline"
                                    >
                                        <FontAwesomeIcon
                                            :icon="
                                                conversion.source.type ===
                                                'sonarr'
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
                                        class="truncate text-xs text-muted-foreground"
                                        :title="conversion.path"
                                    >
                                        {{ conversion.directory }}
                                    </div>
                                </td>
                                <td
                                    class="px-3 py-2.5 text-xs whitespace-nowrap text-muted-foreground"
                                >
                                    {{ relativeTime(conversion.createdAt) }}
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <button
                                        v-if="canCancel(conversion)"
                                        type="button"
                                        class="text-muted-foreground hover:text-destructive disabled:opacity-50"
                                        :disabled="
                                            cancellingIds.includes(
                                                conversion.id,
                                            )
                                        "
                                        :aria-label="`Remove ${conversion.fileName} from the queue`"
                                        :data-test="`cancel-conversion-${conversion.id}`"
                                        @click="cancel(conversion)"
                                    >
                                        <FontAwesomeIcon :icon="faXmark" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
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
                <div
                    class="grid grid-cols-2 gap-3 rounded-[4px] bg-muted/50 p-3 sm:grid-cols-4"
                >
                    <div>
                        <div class="text-xs text-muted-foreground">Status</div>
                        <div class="font-medium">
                            {{
                                inspecting.cancelRequested
                                    ? 'Cancelling'
                                    : inspecting.statusLabel
                            }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Source</div>
                        <div class="font-medium">
                            {{ inspecting.source?.name ?? 'Manual' }}
                        </div>
                    </div>
                    <div v-if="inspecting.startedAt">
                        <div class="text-xs text-muted-foreground">
                            Time converting
                        </div>
                        <div class="font-medium tabular-nums">
                            {{ clock(elapsedSeconds(inspecting.startedAt)) }}
                        </div>
                    </div>
                    <div v-else-if="inspecting.duration !== null">
                        <div class="text-xs text-muted-foreground">
                            Duration
                        </div>
                        <div class="font-medium tabular-nums">
                            {{ clock(inspecting.duration) }}
                        </div>
                    </div>
                    <div v-if="inspecting.speed !== null">
                        <div class="text-xs text-muted-foreground">Speed</div>
                        <div class="font-medium">
                            {{ inspecting.speed.toFixed(1) }}×
                        </div>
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
            </div>
        </DialogContent>
    </Dialog>
</template>
