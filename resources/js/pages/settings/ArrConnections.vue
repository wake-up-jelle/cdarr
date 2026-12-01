<script setup lang="ts">
import { faPlus } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Head, router, useForm, useHttp } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ArrConnectionController from '@/actions/App/Http/Controllers/Settings/ArrConnectionController';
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
};

type TestResult = {
    successful: boolean;
    message: string;
    instanceName?: string;
    rootFolders?: { path: string; accessible: boolean }[];
};

const props = defineProps<{
    type: string;
    label: string;
    defaultUrl: string;
    connections: ArrConnection[];
}>();

const isOpen = ref(false);
const editing = ref<ArrConnection | null>(null);
const testResult = ref<TestResult | null>(null);

const form = useForm({
    name: '',
    url: '',
    api_key: '',
    enabled: true,
});

const test = useHttp<
    { url: string; api_key: string; connection_id: number | null },
    TestResult
>({ url: '', api_key: '', connection_id: null });

const connectionError = computed(
    () => (form.errors as { connection?: string }).connection,
);

const title = computed(() =>
    editing.value
        ? `Edit ${props.label} - ${editing.value.name}`
        : `Add ${props.label}`,
);

function open(connection: ArrConnection | null): void {
    editing.value = connection;
    testResult.value = null;
    form.clearErrors();
    form.defaults({
        name: connection?.name ?? props.label,
        url: connection?.url ?? props.defaultUrl,
        api_key: '',
        enabled: connection?.enabled ?? true,
    });
    form.reset();
    isOpen.value = true;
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
            <div class="flex flex-wrap gap-2.5">
                <button
                    v-for="connection in connections"
                    :key="connection.id"
                    type="button"
                    class="w-[290px] rounded-[4px] bg-card p-2.5 text-left shadow-[0_0_10px_1px_rgba(0,0,0,0.1)] hover:shadow-[0_0_10px_1px_rgba(0,0,0,0.25)]"
                    :data-test="`arr-connection-${connection.id}`"
                    @click="open(connection)"
                >
                    <div class="mb-1 text-2xl font-light">
                        {{ connection.name }}
                    </div>
                    <div class="mb-2.5 truncate text-sm text-muted-foreground">
                        {{ connection.url }}
                    </div>
                    <div class="flex gap-1">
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
                    </div>
                </button>

                <button
                    type="button"
                    class="flex h-[106px] w-[290px] items-center justify-center rounded-[4px] border-2 border-dashed border-border bg-card text-4xl text-muted-foreground hover:text-brand"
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
                    :help-text="`Including the URL base if ${label} uses one, such as ${defaultUrl}/${type}`"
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
                    :help-text="
                        editing
                            ? 'Leave empty to keep the current key'
                            : `Found in ${label} under Settings → General → Security`
                    "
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
