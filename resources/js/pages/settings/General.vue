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
import AdvancedSettingsButton from '@/components/AdvancedSettingsButton.vue';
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
import { useAdvancedSettings } from '@/composables/useAdvancedSettings';
import type { SelectOption } from '@/types';

const props = defineProps<{
    instanceName: string;
    applicationUrl: string;
    authenticationRequired: string;
    authenticationRequiredOptions: SelectOption[];
    username: string | null;
    passwordRules: string;
    apiKey: string;
    certificateValidation: string;
    certificateValidationOptions: SelectOption[];
    trustedNetworks: string;
    logLevel: string;
    logLevelOptions: SelectOption[];
    logRetentionDays: number;
    backupIntervalDays: number;
    backupRetentionDays: number;
}>();

const authenticationRequired = ref(props.authenticationRequired);
const certificateValidation = ref(props.certificateValidation);
const logLevel = ref(props.logLevel);
const regeneratingApiKey = ref(false);
const applicationUrlPlaceholder = 'https://cdarr.example.com';

const { copy, copied } = useClipboard({ legacy: true });
const { showAdvancedSettings } = useAdvancedSettings();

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
    <Head title="General Settings" />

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
            <AdvancedSettingsButton />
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
            <div v-show="showAdvancedSettings">
                <FieldSet legend="Host">
                    <FormGroup
                        label="Instance Name"
                        for="instance_name"
                        help-text="Shown in the browser tab title to help tell multiple Cdarr instances apart."
                        :error="errors.instance_name"
                        is-advanced
                    >
                        <Input
                            id="instance_name"
                            name="instance_name"
                            :default-value="instanceName"
                            required
                            :aria-invalid="Boolean(errors.instance_name)"
                            data-test="instance-name-input"
                        />
                    </FormGroup>

                    <FormGroup
                        label="Application URL"
                        for="application_url"
                        help-text="Optional URL used to reach Cdarr (e.g. from Sonarr or Radarr). Prefilled as the default Cdarr URL when adding connections."
                        :error="errors.application_url"
                        is-advanced
                    >
                        <Input
                            id="application_url"
                            name="application_url"
                            type="url"
                            :default-value="applicationUrl"
                            :placeholder="applicationUrlPlaceholder"
                            :aria-invalid="Boolean(errors.application_url)"
                            data-test="application-url-input"
                        />
                    </FormGroup>
                </FieldSet>
            </div>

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

                <div v-show="showAdvancedSettings">
                    <FormGroup
                        label="Certificate Validation"
                        for="certificate_validation"
                        help-text="Change how strict HTTPS certificate validation is when connecting to Sonarr and Radarr."
                        :error="errors.certificate_validation"
                        is-advanced
                    >
                        <Select
                            v-model="certificateValidation"
                            name="certificate_validation"
                        >
                            <SelectTrigger
                                id="certificate_validation"
                                :aria-invalid="
                                    Boolean(errors.certificate_validation)
                                "
                                data-test="certificate-validation-select"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in certificateValidationOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </FormGroup>

                    <FormGroup
                        label="Trusted Networks"
                        for="trusted_networks"
                        help-text="Comma-separated list of reverse proxy IP addresses or CIDR ranges (e.g. 172.17.0.1, 10.0.0.0/8) whose X-Forwarded headers Cdarr should trust."
                        :error="errors.trusted_networks"
                        is-advanced
                    >
                        <Input
                            id="trusted_networks"
                            name="trusted_networks"
                            :default-value="trustedNetworks"
                            placeholder="172.17.0.1, 10.0.0.0/8"
                            :aria-invalid="Boolean(errors.trusted_networks)"
                            data-test="trusted-networks-input"
                        />
                    </FormGroup>
                </div>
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

                <div v-show="showAdvancedSettings">
                    <FormGroup
                        label="Log Retention"
                        for="log_retention_days"
                        help-text="Number of daily log files kept in /config/log before older files are rotated out."
                        :error="errors.log_retention_days"
                        is-advanced
                    >
                        <div class="flex items-center gap-2">
                            <Input
                                id="log_retention_days"
                                name="log_retention_days"
                                type="number"
                                min="1"
                                max="365"
                                :default-value="logRetentionDays"
                                class="w-32"
                                :aria-invalid="
                                    Boolean(errors.log_retention_days)
                                "
                                data-test="log-retention-days-input"
                            />
                            <span class="text-sm text-muted-foreground"
                                >days</span
                            >
                        </div>
                    </FormGroup>
                </div>
            </FieldSet>

            <div v-show="showAdvancedSettings">
                <FieldSet legend="Backups">
                    <FormGroup
                        label="Interval"
                        for="backup_interval_days"
                        help-text="How often Cdarr creates an automatic backup in /config/backups/scheduled."
                        :error="errors.backup_interval_days"
                        is-advanced
                    >
                        <div class="flex items-center gap-2">
                            <Input
                                id="backup_interval_days"
                                name="backup_interval_days"
                                type="number"
                                min="1"
                                max="7"
                                :default-value="backupIntervalDays"
                                class="w-32"
                                :aria-invalid="
                                    Boolean(errors.backup_interval_days)
                                "
                                data-test="backup-interval-days-input"
                            />
                            <span class="text-sm text-muted-foreground"
                                >days</span
                            >
                        </div>
                    </FormGroup>

                    <FormGroup
                        label="Retention"
                        for="backup_retention_days"
                        help-text="Scheduled backups older than this are deleted automatically. Manual backups are kept until you delete them."
                        :error="errors.backup_retention_days"
                        is-advanced
                    >
                        <div class="flex items-center gap-2">
                            <Input
                                id="backup_retention_days"
                                name="backup_retention_days"
                                type="number"
                                min="1"
                                max="90"
                                :default-value="backupRetentionDays"
                                class="w-32"
                                :aria-invalid="
                                    Boolean(errors.backup_retention_days)
                                "
                                data-test="backup-retention-days-input"
                            />
                            <span class="text-sm text-muted-foreground"
                                >days</span
                            >
                        </div>
                    </FormGroup>
                </FieldSet>
            </div>
        </PageContentBody>
    </Form>
</template>
