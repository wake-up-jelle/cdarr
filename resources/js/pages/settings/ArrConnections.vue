<script setup lang="ts">
import { faCheck, faCopy, faPlus } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, router, useForm, useHttp } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { computed, ref } from 'vue';
import ArrConnectionController from '@/actions/App/Http/Controllers/Settings/ArrConnectionController';
import SetupArrWebhookController from '@/actions/App/Http/Controllers/Settings/SetupArrWebhookController';
import TestArrConnectionController from '@/actions/App/Http/Controllers/Settings/TestArrConnectionController';
import FieldSet from '@/components/FieldSet.vue';
import FormGroup from '@/components/FormGroup.vue';
import PageContentBody from '@/components/PageContentBody.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

type ArrConnection = {
    id: number;
    name: string;
    url: string;
    enabled: boolean;
    apiVersion: string | null;
    cdarrUrl: string;
    webhookPath: string;
};

type WebhookStatus = {
    state:
        | 'configured'
        | 'outdated'
        | 'missing'
        | 'unauthorized'
        | 'unreachable';
    reason: string | null;
};

type TestResult = {
    successful: boolean;
    message: string;
    instanceName?: string;
    rootFolders?: { path: string; accessible: boolean }[];
};

type WebhookSetupResult = {
    successful: boolean;
    message: string;
};

const props = defineProps<{
    type: string;
    label: string;
    defaultUrl: string;
    defaultCdarrUrl: string;
    connections: ArrConnection[];
    webhookStatuses?: Record<number, WebhookStatus>;
}>();

const isOpen = ref(false);
const editing = ref<ArrConnection | null>(null);
const testResult = ref<TestResult | null>(null);
const webhookResult = ref<WebhookSetupResult | null>(null);

const { copy: copyWebhookUrl, copied: webhookCopied } = useClipboard({
    legacy: true,
});

const form = useForm({
    name: '',
    url: '',
    cdarr_url: '',
    api_key: '',
    enabled: true,
    setup_webhook: true,
});

const test = useHttp<
    { url: string; api_key: string; connection_id: number | null },
    TestResult
>({ url: '', api_key: '', connection_id: null });

const webhookSetup = useHttp<{ cdarr_url: string }, WebhookSetupResult>({
    cdarr_url: '',
});

const connectionError = computed(
    () => (form.errors as { connection?: string }).connection,
);

const title = computed(() =>
    editing.value
        ? `Edit ${props.label} - ${editing.value.name}`
        : `Add ${props.label}`,
);

const defaultCdarrPlaceholder = 'http://cdarr:5656';

const urlHelpText = computed(
    () =>
        `Including the URL base if ${props.label} uses one, such as ${props.defaultUrl}/${props.type}`,
);

const apiKeyHelpText = computed(() =>
    editing.value
        ? 'Leave empty to keep the current key'
        : `Found in ${props.label} under Settings → General → Security`,
);

const cdarrUrlHelpText = computed(
    () =>
        `How ${props.label} reaches cdarr (such as ${defaultCdarrPlaceholder} in Docker).`,
);

const addWebhookHelpText = computed(() =>
    form.enabled
        ? `Creates the cdarr webhook in ${props.label} with all required triggers right after saving.`
        : `Enable this connection first so cdarr can reach ${props.label}'s API to register the webhook.`,
);

const hasUnsavedConnectionChanges = computed(() => {
    if (!editing.value) {
        return false;
    }

    return (
        form.url !== editing.value.url ||
        form.api_key !== '' ||
        form.enabled !== editing.value.enabled
    );
});

const fullWebhookUrl = computed(() =>
    editing.value
        ? `${form.cdarr_url.replace(/\/+$/, '')}${editing.value.webhookPath}`
        : '',
);

const editingWebhookStatus = computed<WebhookStatus | null>(() => {
    if (!editing.value || !props.webhookStatuses) {
        return null;
    }

    return props.webhookStatuses[editing.value.id] ?? null;
});

const hasExistingWebhook = computed(
    () =>
        editingWebhookStatus.value?.state === 'configured' ||
        editingWebhookStatus.value?.state === 'outdated',
);

const isConnectionFailing = computed(
    () =>
        editingWebhookStatus.value?.state === 'unreachable' ||
        editingWebhookStatus.value?.state === 'unauthorized',
);

const liveConnectionFailure = computed(() => {
    if (
        !editing.value?.enabled ||
        hasUnsavedConnectionChanges.value ||
        !isConnectionFailing.value
    ) {
        return null;
    }

    return (
        editingWebhookStatus.value?.reason ?? `Could not reach ${props.label}.`
    );
});

const canSetupWebhook = computed(
    () =>
        editing.value !== null &&
        editing.value.enabled &&
        !hasUnsavedConnectionChanges.value &&
        form.cdarr_url.trim() !== '' &&
        !webhookSetup.processing,
);

const editWebhookHelpText = computed(() => {
    if (!editing.value) {
        return '';
    }

    if (!editing.value.enabled) {
        return `Enable and save this connection first so cdarr can reach ${props.label}'s API, or copy the URL to add it manually.`;
    }

    if (hasUnsavedConnectionChanges.value) {
        return 'Save your connection changes first before setting up the webhook.';
    }

    if (props.webhookStatuses === undefined) {
        return `Checking webhook status in ${props.label}…`;
    }

    const status = editingWebhookStatus.value;

    if (status?.state === 'configured') {
        return `Webhook is configured in ${props.label}. Update it if you changed cdarr's URL or regenerated the API key.`;
    }

    if (status?.state === 'outdated') {
        return `${status.reason ?? 'The webhook is out of date.'} Click Update in ${props.label} to fix it automatically.`;
    }

    if (status?.state === 'unreachable' || status?.state === 'unauthorized') {
        return `Fix the connection above so cdarr can check or set up the webhook, or copy the URL to add it manually.`;
    }

    return `Not set up yet. Click Set up in ${props.label} to register the webhook with all required triggers automatically.`;
});

function webhookStatusFor(connection: ArrConnection): WebhookStatus | null {
    if (!props.webhookStatuses) {
        return null;
    }

    return props.webhookStatuses[connection.id] ?? null;
}

function open(connection: ArrConnection | null): void {
    editing.value = connection;
    testResult.value = null;
    webhookResult.value = null;
    form.clearErrors();
    form.defaults({
        name: connection?.name ?? props.label,
        url: connection?.url ?? props.defaultUrl,
        cdarr_url: connection?.cdarrUrl ?? props.defaultCdarrUrl,
        api_key: '',
        enabled: connection?.enabled ?? true,
        setup_webhook: true,
    });
    form.reset();
    isOpen.value = true;

    if (connection?.enabled && props.webhookStatuses !== undefined) {
        router.reload({ only: ['webhookStatuses'] });
    }
}

function setupWebhook(): void {
    if (!editing.value) {
        return;
    }

    webhookResult.value = null;
    webhookSetup.cdarr_url = form.cdarr_url;
    webhookSetup
        .post(
            SetupArrWebhookController.url({
                type: props.type,
                arrConnection: editing.value.id,
            }),
            {
                onSuccess: (result: WebhookSetupResult) => {
                    webhookResult.value = result;

                    if (result.successful && editing.value) {
                        editing.value = {
                            ...editing.value,
                            cdarrUrl: form.cdarr_url.replace(/\/+$/, ''),
                        };
                        router.reload({
                            only: ['connections', 'webhookStatuses'],
                        });
                    }
                },
                onError: (errors: Record<string, string>) => {
                    webhookResult.value = {
                        successful: false,
                        message: Object.values(errors).join(' '),
                    };
                },
                onHttpException: (response: { status: number }) => {
                    webhookResult.value = {
                        successful: false,
                        message: `Could not set up webhook: cdarr answered with HTTP ${response.status}.`,
                    };
                },
                onNetworkError: (error: Error) => {
                    webhookResult.value = {
                        successful: false,
                        message: `Could not reach cdarr: ${error.message}`,
                    };
                },
            },
        )
        .catch(() => undefined);
}

function runTest(): void {
    testResult.value = null;
    test.url = form.url;
    test.api_key = form.api_key;
    test.connection_id = editing.value?.id ?? null;
    test.post(TestArrConnectionController.url(props.type), {
        onSuccess: (result: TestResult) => {
            testResult.value = result;
        },
        onError: (errors: Record<string, string>) => {
            testFailed(Object.values(errors).join(' '));
        },
        onHttpException: (response: { status: number }) => {
            testFailed(
                `The test could not run: cdarr answered with HTTP ${response.status}.`,
            );
        },
        onNetworkError: (error: Error) => {
            testFailed(`The test could not reach cdarr: ${error.message}`);
        },
    }).catch(() => undefined);
}

function testFailed(message: string): void {
    testResult.value = { successful: false, message };
}

function save(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            isOpen.value = false;
        },
    };

    if (editing.value) {
        form.put(
            ArrConnectionController.update.url({
                type: props.type,
                arrConnection: editing.value.id,
            }),
            options,
        );
    } else {
        form.post(ArrConnectionController.store.url(props.type), options);
    }
}

function destroy(): void {
    if (
        !editing.value ||
        !window.confirm(
            `Delete the ${props.label} connection "${editing.value.name}"?`,
        )
    ) {
        return;
    }

    router.delete(
        ArrConnectionController.destroy.url({
            type: props.type,
            arrConnection: editing.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                isOpen.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="`${label} settings`" />

    <PageContentBody>
        <FieldSet :legend="label">
            <p class="mb-4 text-sm text-muted-foreground">
                Connect {{ label }} so cdarr can automatically convert new
                imports and upgrades, trigger rescans after replacing files, and
                sync your library.
            </p>

            <div class="flex flex-wrap gap-2.5">
                <button
                    v-for="connection in connections"
                    :key="connection.id"
                    type="button"
                    class="min-h-[106px] w-[290px] rounded-[4px] bg-card p-2.5 text-left shadow-[0_0_10px_1px_rgba(0,0,0,0.1)] hover:shadow-[0_0_10px_1px_rgba(0,0,0,0.25)]"
                    :data-test="`arr-connection-${connection.id}`"
                    @click="open(connection)"
                >
                    <div class="mb-1 text-2xl font-light">
                        {{ connection.name }}
                    </div>
                    <div class="mb-2.5 truncate text-sm text-muted-foreground">
                        {{ connection.url }}
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <Badge
                            :variant="
                                connection.enabled ? 'default' : 'secondary'
                            "
                        >
                            {{ connection.enabled ? 'Enabled' : 'Disabled' }}
                        </Badge>
                        <Badge v-if="connection.apiVersion" variant="outline">
                            API {{ connection.apiVersion }}
                        </Badge>
                        <template v-if="connection.enabled">
                            <span
                                v-if="webhookStatuses === undefined"
                                class="inline-block h-[22px] w-20 animate-pulse rounded-full bg-muted"
                                aria-label="Checking webhook status"
                            />
                            <Badge
                                v-else-if="
                                    webhookStatusFor(connection)?.state ===
                                    'configured'
                                "
                                variant="outline"
                                class="border-success/50 text-success"
                            >
                                Webhook
                            </Badge>
                            <Badge
                                v-else-if="
                                    webhookStatusFor(connection)?.state ===
                                    'outdated'
                                "
                                variant="outline"
                                class="border-warning/60 text-warning"
                                :title="
                                    webhookStatusFor(connection)?.reason ??
                                    undefined
                                "
                            >
                                Webhook needs update
                            </Badge>
                            <Badge
                                v-else-if="
                                    webhookStatusFor(connection)?.state ===
                                    'unauthorized'
                                "
                                variant="outline"
                                class="border-destructive/60 text-destructive"
                                :title="
                                    webhookStatusFor(connection)?.reason ??
                                    undefined
                                "
                            >
                                Invalid API key
                            </Badge>
                            <Badge
                                v-else-if="
                                    webhookStatusFor(connection)?.state ===
                                    'unreachable'
                                "
                                variant="outline"
                                class="border-destructive/60 text-destructive"
                                :title="
                                    webhookStatusFor(connection)?.reason ??
                                    undefined
                                "
                            >
                                Unreachable
                            </Badge>
                            <Badge
                                v-else
                                variant="outline"
                                class="border-warning/60 text-warning"
                            >
                                Webhook not set up
                            </Badge>
                        </template>
                    </div>
                </button>

                <button
                    type="button"
                    class="flex min-h-[106px] w-[290px] items-center justify-center rounded-[4px] border-2 border-dashed border-border bg-card text-4xl text-muted-foreground hover:text-brand"
                    :aria-label="`Add ${label}`"
                    data-test="add-arr-connection"
                    @click="open(null)"
                >
                    <FontAwesomeIcon :icon="faPlus" />
                </button>
            </div>
        </FieldSet>
    </PageContentBody>

    <Dialog v-model:open="isOpen">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-[650px]">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription class="sr-only">
                    How cdarr connects to {{ label }}
                </DialogDescription>
            </DialogHeader>

            <form id="arr-connection-form" @submit.prevent="save">
                <div class="mb-4 border-b border-border/60 pb-2">
                    <h3 class="text-base font-normal">Connection</h3>
                    <p class="text-xs text-muted-foreground">
                        Lets cdarr trigger rescans in {{ label }} after
                        converting and sync your library.
                    </p>
                </div>

                <Alert
                    v-if="liveConnectionFailure"
                    variant="destructive"
                    class="mb-4"
                    data-test="arr-live-connection-error"
                >
                    <AlertDescription>{{
                        liveConnectionFailure
                    }}</AlertDescription>
                </Alert>

                <FormGroup label="Name" for="name" :error="form.errors.name">
                    <Input
                        id="name"
                        v-model="form.name"
                        required
                        :aria-invalid="Boolean(form.errors.name)"
                    />
                </FormGroup>

                <FormGroup
                    label="Enable"
                    for="enabled"
                    help-text="Disabled connections are kept but not used"
                    :error="form.errors.enabled"
                >
                    <Checkbox id="enabled" v-model="form.enabled" />
                </FormGroup>

                <FormGroup
                    label="URL"
                    for="url"
                    :help-text="urlHelpText"
                    :error="form.errors.url"
                >
                    <Input
                        id="url"
                        v-model="form.url"
                        type="url"
                        required
                        :placeholder="defaultUrl"
                        :aria-invalid="Boolean(form.errors.url)"
                    />
                </FormGroup>

                <FormGroup
                    label="API Key"
                    for="api_key"
                    :help-text="apiKeyHelpText"
                    :error="form.errors.api_key"
                >
                    <PasswordInput
                        id="api_key"
                        v-model="form.api_key"
                        :required="!editing"
                        autocomplete="off"
                        :aria-invalid="Boolean(form.errors.api_key)"
                    />
                </FormGroup>

                <div class="mt-6 mb-4 border-b border-border/60 pb-2">
                    <h3 class="text-base font-normal">Automatic conversions</h3>
                    <p class="text-xs text-muted-foreground">
                        Required so {{ label }} notifies cdarr when files are
                        imported, upgraded, renamed or deleted.
                    </p>
                </div>

                <FormGroup
                    label="cdarr URL"
                    for="cdarr_url"
                    :help-text="cdarrUrlHelpText"
                    :error="form.errors.cdarr_url"
                >
                    <Input
                        id="cdarr_url"
                        v-model="form.cdarr_url"
                        type="url"
                        :placeholder="defaultCdarrPlaceholder"
                        :aria-invalid="Boolean(form.errors.cdarr_url)"
                        data-test="arr-cdarr-url"
                    />
                </FormGroup>

                <FormGroup
                    v-if="!editing"
                    label="Webhook"
                    for="setup_webhook"
                    :help-text="addWebhookHelpText"
                >
                    <div class="flex items-start gap-2 pt-1.5">
                        <Checkbox
                            id="setup_webhook"
                            v-model="form.setup_webhook"
                            :disabled="!form.enabled"
                            class="mt-0.5"
                            data-test="setup-webhook-on-add"
                        />
                        <label
                            for="setup_webhook"
                            class="cursor-pointer text-sm leading-snug select-none"
                            :class="{
                                'cursor-not-allowed text-muted-foreground':
                                    !form.enabled,
                            }"
                        >
                            Set up the webhook in {{ label }} automatically when
                            saving
                        </label>
                    </div>
                </FormGroup>

                <FormGroup
                    v-else
                    label="Webhook"
                    :help-text="editWebhookHelpText"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="!canSetupWebhook"
                            data-test="setup-arr-webhook"
                            @click="setupWebhook"
                        >
                            <Spinner v-if="webhookSetup.processing" />
                            {{
                                hasExistingWebhook
                                    ? `Update in ${label}`
                                    : `Set up in ${label}`
                            }}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="form.cdarr_url.trim() === ''"
                            data-test="copy-arr-webhook-url"
                            @click="copyWebhookUrl(fullWebhookUrl)"
                        >
                            <FontAwesomeIcon
                                :icon="webhookCopied ? faCheck : faCopy"
                            />
                            {{ webhookCopied ? 'Copied' : 'Copy URL' }}
                        </Button>
                    </div>
                </FormGroup>

                <Alert
                    v-if="webhookResult"
                    :variant="
                        webhookResult.successful ? 'default' : 'destructive'
                    "
                    class="mb-4"
                    data-test="arr-webhook-result"
                >
                    <AlertDescription>
                        {{ webhookResult.message }}
                    </AlertDescription>
                </Alert>

                <Alert
                    v-if="connectionError"
                    variant="destructive"
                    data-test="arr-connection-error"
                >
                    <AlertDescription>{{ connectionError }}</AlertDescription>
                </Alert>

                <Alert
                    v-if="testResult"
                    :variant="testResult.successful ? 'default' : 'destructive'"
                    data-test="arr-test-result"
                >
                    <AlertDescription>
                        <p>{{ testResult.message }}</p>
                        <p v-if="testResult.rootFolders?.length">
                            Root folders:
                            {{
                                testResult.rootFolders
                                    .map((folder) => folder.path)
                                    .join(', ')
                            }}
                        </p>
                    </AlertDescription>
                </Alert>
            </form>

            <DialogFooter class="sm:justify-between">
                <Button
                    v-if="editing"
                    type="button"
                    variant="destructive"
                    data-test="delete-arr-connection"
                    @click="destroy"
                >
                    Delete
                </Button>
                <span v-else />

                <div class="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="test.processing"
                        data-test="test-arr-connection"
                        @click="runTest"
                    >
                        <Spinner v-if="test.processing" />
                        Test
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="isOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="submit"
                        form="arr-connection-form"
                        :disabled="form.processing"
                        data-test="save-arr-connection"
                    >
                        <Spinner v-if="form.processing" />
                        Save
                    </Button>
                </div>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
