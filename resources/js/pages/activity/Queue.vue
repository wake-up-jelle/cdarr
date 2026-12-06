<script setup lang="ts">
import { faXmark } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, router, usePoll } from '@inertiajs/vue3';
import { ref } from 'vue';
import QueueController from '@/actions/App/Http/Controllers/Activity/QueueController';
import PageContentBody from '@/components/PageContentBody.vue';

type QueuedConversion = {
    id: number;
    fileName: string;
    path: string;
    status: string;
    statusLabel: string;
    percent: number | null;
    speed: number | null;
    secondsLeft: number | null;
    cancelRequested: boolean;
};

defineProps<{
    conversions: QueuedConversion[];
}>();

usePoll(2000, { only: ['conversions'] });

const cancellingIds = ref<number[]>([]);

function clock(seconds: number | null): string {
    if (seconds === null) {
        return '';
    }

    const total = Math.round(seconds);
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const rest = total % 60;

    return [hours, minutes, rest]
        .map((part) => String(part).padStart(2, '0'))
        .join(':');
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

    <PageContentBody>
        <p
            v-if="conversions.length === 0"
            class="py-10 text-center text-muted-foreground"
            data-test="queue-empty"
        >
            Queue is empty
        </p>

        <table v-else class="w-full text-sm">
            <thead>
                <tr class="border-b text-left">
                    <th class="px-2 py-2 font-normal">Status</th>
                    <th class="w-full px-2 py-2 font-normal">File</th>
                    <th class="w-[200px] px-2 py-2 font-normal">Progress</th>
                    <th class="px-2 py-2 font-normal">Speed</th>
                    <th class="px-2 py-2 font-normal">Time Left</th>
                    <th class="w-10" />
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="conversion in conversions"
                    :key="conversion.id"
                    class="border-b hover:bg-accent/50"
                    :data-test="`queue-row-${conversion.id}`"
                >
                    <td class="px-2 py-2 whitespace-nowrap">
                        {{
                            conversion.cancelRequested
                                ? 'Cancelling'
                                : conversion.statusLabel
                        }}
                    </td>
                    <td
                        class="max-w-0 truncate px-2 py-2"
                        :title="conversion.path"
                    >
                        {{ conversion.fileName }}
                    </td>
                    <td class="px-2 py-2">
                        <div
                            v-if="conversion.percent !== null"
                            class="relative h-4 overflow-hidden rounded-[4px] bg-muted"
                            role="progressbar"
                            :aria-valuenow="conversion.percent"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        >
                            <span
                                class="absolute inset-0 text-center text-[11px] leading-4 text-foreground"
                            >
                                {{ conversion.percent.toFixed(1) }}%
                            </span>
                            <div
                                class="h-full bg-primary transition-[width] duration-500"
                                :style="{ width: `${conversion.percent}%` }"
                            />
                            <span
                                aria-hidden="true"
                                class="absolute inset-0 text-center text-[11px] leading-4 text-primary-foreground transition-[clip-path] duration-500"
                                :style="{
                                    clipPath: `inset(0 ${100 - conversion.percent}% 0 0)`,
                                }"
                            >
                                {{ conversion.percent.toFixed(1) }}%
                            </span>
                        </div>
                    </td>
                    <td class="px-2 py-2 whitespace-nowrap">
                        {{
                            conversion.speed === null
                                ? ''
                                : `${conversion.speed.toFixed(1)}×`
                        }}
                    </td>
                    <td class="px-2 py-2 whitespace-nowrap">
                        {{ clock(conversion.secondsLeft) }}
                    </td>
                    <td class="px-2 py-2 text-right">
                        <button
                            v-if="
                                ['queued', 'converting'].includes(
                                    conversion.status,
                                ) && !conversion.cancelRequested
                            "
                            type="button"
                            class="text-muted-foreground hover:text-destructive disabled:opacity-50"
                            :disabled="cancellingIds.includes(conversion.id)"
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
    </PageContentBody>
</template>
