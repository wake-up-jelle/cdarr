<script setup lang="ts">
import {
    faArrowsRotate,
    faCheck,
    faCopy,
    faFloppyDisk,
} from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { Form, Head, router } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { computed, ref } from 'vue';
import GeneralController from '@/actions/App/Http/Controllers/Settings/GeneralController';
import RegenerateApiKeyController from '@/actions/App/Http/Controllers/Settings/RegenerateApiKeyController';
import AuthenticationRequiredSelect from '@/components/AuthenticationRequiredSelect.vue';
import FieldSet from '@/components/FieldSet.vue';
import FormGroup from '@/components/FormGroup.vue';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAppearance } from '@/composables/useAppearance';
import type { Appearance, SelectOption } from '@/types';

const props = defineProps<{
    authenticationRequired: string;
    authenticationRequiredOptions: SelectOption[];
    username: string | null;
    passwordRules: string;
    apiKey: string;
    logLevel: string;
    logLevelOptions: SelectOption[];
}>();

const authenticationRequired = ref(props.authenticationRequired);
const logLevel = ref(props.logLevel);
const regeneratingApiKey = ref(false);

const { copy, copied } = useClipboard({ legacy: true });
const { appearance, updateAppearance } = useAppearance();

const themeOptions: { value: Appearance; label: string }[] = [
    { value: 'system', label: 'Auto' },
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
];

const selectedTheme = computed<Appearance>({
    get: () => appearance.value,
    set: (value) => updateAppearance(value),
});

const usesCredentials = computed(
    () => authenticationRequired.value !== 'external',
);

function selectAll(event: FocusEvent): void {
    (event.target as HTMLInputElement).select();
}

function regenerateApiKey(): void {
    if (
        regeneratingApiKey.value ||
        !window.confirm(
            'Generate a new API key? Existing Sonarr and Radarr webhooks will need the new key.',
        )
    ) {
        return;
    }

    regeneratingApiKey.value = true;

    router.post(
        RegenerateApiKeyController.url(),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                regeneratingApiKey.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="General settings" />

    <Form
        v-bind="GeneralController.update.form()"
        :options="{ preserveScroll: true }"
        :reset-on-success="['password', 'password_confirmation']"
        :reset-on-error="['password', 'password_confirmation']"
        set-defaults-on-success
        class="flex min-h-0 flex-1 flex-col"
        v-slot="{ errors, processing, isDirty }"
    >
        <PageToolbar>
            <PageToolbarButton
                type="submit"
                :label="isDirty ? 'Save Changes' : 'No Changes'"
                :icon="faFloppyDisk"
                :is-spinning="processing"
                :is-disabled="!isDirty"
                data-test="save-settings-button"
            />
        </PageToolbar>

        <PageContentBody>
            <FieldSet legend="Security">
                <FormGroup
                    label="Authentication Required"
                    for="authentication_required"
                    help-text="When Cdarr asks people to log in"
                    :error="errors.authentication_required"
                >
                    <AuthenticationRequiredSelect
                        v-model="authenticationRequired"
                        :options="authenticationRequiredOptions"
                        :invalid="Boolean(errors.authentication_required)"
                    />
                </FormGroup>

                <div v-show="usesCredentials">
                    <FormGroup
                        label="Username"
                        for="username"
                        :error="errors.username"
                    >
                        <Input
                            id="username"
                            name="username"
                            :default-value="username ?? ''"
                            :required="usesCredentials"
                            autocomplete="username"
                            :aria-invalid="Boolean(errors.username)"
                        />
                    </FormGroup>

                    <FormGroup
                        label="Password"
                        for="password"
                        :help-text="
                            username === null
                                ? undefined
                                : 'Leave empty to keep the current password'
                        "
                        :error="errors.password"
                    >
                        <PasswordInput
                            id="password"
                            name="password"
                            :required="usesCredentials && username === null"
                            autocomplete="new-password"
                            :passwordrules="passwordRules"
                            :aria-invalid="Boolean(errors.password)"
                        />
                    </FormGroup>

                    <FormGroup
                        label="Password Confirmation"
                        for="password_confirmation"
                        :error="errors.password_confirmation"
                    >
                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            :required="usesCredentials && username === null"
                            autocomplete="new-password"
                            :passwordrules="passwordRules"
                            :aria-invalid="
                                Boolean(errors.password_confirmation)
                            "
                        />
                    </FormGroup>
                </div>

                <FormGroup
                    label="API Key"
                    for="api_key"
                    help-text="Used for webhooks and the API. Send it in the X-Api-Key header or as ?apikey=."
                >
                    <div class="flex gap-2">
                        <Input
                            id="api_key"
                            :model-value="apiKey"
                            readonly
                            class="font-mono"
                            data-test="api-key-input"
                            @focus="selectAll"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            aria-label="Copy API key"
                            data-test="copy-api-key"
                            @click="copy(apiKey)"
                        >
                            <FontAwesomeIcon
                                :icon="copied ? faCheck : faCopy"
                            />
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            aria-label="Regenerate API key"
                            :disabled="regeneratingApiKey"
                            data-test="regenerate-api-key"
                            @click="regenerateApiKey"
                        >
                            <FontAwesomeIcon
                                :icon="faArrowsRotate"
                                :spin="regeneratingApiKey"
                            />
                        </Button>
                    </div>
                </FormGroup>
            </FieldSet>

            <FieldSet legend="Logging">
                <FormGroup
                    label="Log Level"
                    for="log_level"
                    help-text="Controls how much detail Cdarr writes to /config/log and container output."
                    :error="errors.log_level"
                >
                    <Select v-model="logLevel" name="log_level">
                        <SelectTrigger
                            id="log_level"
                            :aria-invalid="Boolean(errors.log_level)"
                            data-test="log-level-select"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in logLevelOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </FormGroup>
            </FieldSet>

            <FieldSet legend="Style">
                <FormGroup
                    label="Theme"
                    for="theme"
                    help-text="Saved in this browser. Auto follows your system appearance."
                >
                    <Select v-model="selectedTheme">
                        <SelectTrigger id="theme" data-test="theme-select">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in themeOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </FormGroup>
            </FieldSet>
        </PageContentBody>
    </Form>
</template>
