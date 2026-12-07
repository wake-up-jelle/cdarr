<script setup lang="ts">
import {
    faArrowsRotate,
    faCheck,
    faCircleInfo,
    faCopy,
    faDownload,
    faEye,
    faTrashCan,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, Link, router } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { computed, nextTick, ref } from 'vue';
import LogFilesController from '@/actions/App/Http/Controllers/System/LogFilesController';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useDateFormat } from '@/composables/useDateFormat';
import { edit as editGeneral } from '@/routes/settings/general';

type LogFile = {
    filename: string;
    size: number;
    sizeFormatted: string;
    lastModified: string;
    lastModifiedHuman: string;
};

type LogFileTail = {
    filename: string;
    content: string;
    size: number;
    sizeFormatted: string;
    truncated: boolean;
    shownBytesFormatted: string;
};

const props = defineProps<{
    logDirectory: string;
    logLevel: string;
    files: LogFile[];
}>();

const isRefreshing = ref(false);
const isClearing = ref(false);

const viewingFilename = ref<string | null>(null);
const viewingLoading = ref(false);
const viewingError = ref<string | null>(null);
const viewingTail = ref<LogFileTail | null>(null);
const logContainer = ref<HTMLElement | null>(null);

const { copy, copied } = useClipboard({ legacy: true });

const isViewerOpen = computed({
    get: () => viewingFilename.value !== null,
    set: (open: boolean) => {
        if (!open) {
            viewingFilename.value = null;
            viewingTail.value = null;
            viewingError.value = null;
        }
    },
});

function refresh(): void {
    if (isRefreshing.value) {
        return;
    }

    isRefreshing.value = true;

    router.reload({
        only: ['files', 'logLevel'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
}

function clearLogs(): void {
    if (
        isClearing.value ||
        props.files.length === 0 ||
        !window.confirm('Delete all log files? This cannot be undone.')
    ) {
        return;
    }

    isClearing.value = true;

    router.delete(LogFilesController.destroy.url(), {
        preserveScroll: true,
        onFinish: () => {
            isClearing.value = false;
        },
    });
}

async function openViewer(filename: string): Promise<void> {
    viewingFilename.value = filename;
    viewingLoading.value = true;
    viewingError.value = null;
    viewingTail.value = null;

    try {
        const response = await fetch(LogFilesController.show.url(filename), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error(`Could not load log file (${response.status}).`);
        }

        const data = (await response.json()) as LogFileTail;

        if (viewingFilename.value !== filename) {
            return;
        }

        viewingTail.value = data;
        await nextTick();

        if (logContainer.value) {
            logContainer.value.scrollTop = logContainer.value.scrollHeight;
        }
    } catch (error) {
        if (viewingFilename.value === filename) {
            viewingError.value =
                error instanceof Error
                    ? error.message
                    : 'Could not load log file.';
        }
    } finally {
        if (viewingFilename.value === filename) {
            viewingLoading.value = false;
        }
    }
}

const { formatDateCell, formatDateTime } = useDateFormat();
</script>

<template>
    <Head title="Log Files" />

    <PageToolbar>
        <PageToolbarButton
            label="Refresh"
            :icon="faArrowsRotate"
            :is-spinning="isRefreshing"
            data-test="refresh-logs"
            @click="refresh"
        />
        <PageToolbarButton
            label="Clear"
            :icon="faTrashCan"
            :is-spinning="isClearing"
            :is-disabled="files.length === 0"
            data-test="clear-logs"
            @click="clearLogs"
        />
    </PageToolbar>

    <PageContentBody>
        <Alert class="mb-5 border-info/30 bg-info/10">
            <FontAwesomeIcon :icon="faCircleInfo" class="text-info" />
            <AlertDescription class="space-y-1">
                <div>
                    Log files are located in:
                    <code class="font-mono text-xs">{{ logDirectory }}</code>
                </div>
                <div>
                    The log level defaults to 'Debug' (currently
                    <span class="font-medium text-foreground">{{
                        logLevel
                    }}</span
                    >) and can be changed in
                    <Link
                        :href="editGeneral()"
                        class="text-link hover:text-link-hover hover:underline"
                    >
                        General Settings </Link
                    >.
                </div>
            </AlertDescription>
        </Alert>

        <Alert
            v-if="files.length === 0"
            class="border-info/30 bg-info/10"
            data-test="no-log-files"
        >
            <FontAwesomeIcon :icon="faCircleInfo" class="text-info" />
            <AlertDescription>No log files</AlertDescription>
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
                        <th class="px-3 py-2.5 font-medium">Filename</th>
                        <th class="w-32 px-3 py-2.5 font-medium">Size</th>
                        <th class="w-48 px-3 py-2.5 font-medium">
                            Last Write Time
                        </th>
                        <th class="w-40 px-3 py-2.5 text-right font-medium" />
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="file in files"
                        :key="file.filename"
                        class="border-b border-border/40 last:border-b-0 hover:bg-accent/50"
                        data-test="log-file-row"
                    >
                        <td class="px-3 py-2.5">
                            <button
                                type="button"
                                class="text-left text-link hover:text-link-hover hover:underline"
                                @click="openViewer(file.filename)"
                            >
                                {{ file.filename }}
                            </button>
                        </td>
                        <td class="px-3 py-2.5 whitespace-nowrap">
                            {{ file.sizeFormatted }}
                        </td>
                        <td
                            class="px-3 py-2.5 whitespace-nowrap"
                            :title="formatDateTime(file.lastModified)"
                        >
                            {{ formatDateCell(file.lastModified) }}
                        </td>
                        <td class="px-3 py-2.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-3">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 text-link hover:text-link-hover hover:underline"
                                    data-test="view-log-file"
                                    @click="openViewer(file.filename)"
                                >
                                    <FontAwesomeIcon
                                        :icon="faEye"
                                        class="text-xs"
                                    />
                                    View
                                </button>
                                <a
                                    :href="
                                        LogFilesController.download.url(
                                            file.filename,
                                        )
                                    "
                                    download
                                    class="inline-flex items-center gap-1.5 text-link hover:text-link-hover hover:underline"
                                    data-test="download-log-file"
                                >
                                    <FontAwesomeIcon
                                        :icon="faDownload"
                                        class="text-xs"
                                    />
                                    Download
                                </a>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </PageContentBody>

    <Dialog v-model:open="isViewerOpen">
        <DialogContent
            class="flex max-h-[90vh] flex-col overflow-hidden sm:max-w-[900px]"
            data-test="log-viewer-dialog"
        >
            <DialogHeader>
                <DialogTitle class="truncate pr-6">
                    {{ viewingFilename }}
                </DialogTitle>
                <DialogDescription v-if="viewingTail">
                    {{ viewingTail.sizeFormatted }}
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="viewingLoading"
                class="flex items-center justify-center py-12"
            >
                <Spinner class="size-6" />
            </div>

            <Alert v-else-if="viewingError" variant="destructive">
                <AlertDescription>{{ viewingError }}</AlertDescription>
            </Alert>

            <template v-else-if="viewingTail">
                <Alert
                    v-if="viewingTail.truncated"
                    class="border-info/30 bg-info/10"
                >
                    <FontAwesomeIcon :icon="faCircleInfo" class="text-info" />
                    <AlertDescription>
                        Showing the last
                        {{ viewingTail.shownBytesFormatted }} of
                        {{ viewingTail.sizeFormatted }}. Download the full file
                        to view earlier entries.
                    </AlertDescription>
                </Alert>

                <pre
                    ref="logContainer"
                    class="min-h-48 flex-1 overflow-auto rounded-[4px] bg-muted p-3 font-mono text-xs leading-relaxed break-all whitespace-pre-wrap"
                    data-test="log-viewer-content"
                    >{{ viewingTail.content || '(Empty log file)' }}</pre>
            </template>

            <DialogFooter v-if="viewingFilename">
                <Button
                    v-if="viewingTail"
                    type="button"
                    variant="outline"
                    @click="copy(viewingTail.content)"
                >
                    <FontAwesomeIcon :icon="copied ? faCheck : faCopy" />
                    {{ copied ? 'Copied' : 'Copy' }}
                </Button>
                <Button as-child>
                    <a
                        :href="LogFilesController.download.url(viewingFilename)"
                        download
                    >
                        <FontAwesomeIcon :icon="faDownload" />
                        Download
                    </a>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
