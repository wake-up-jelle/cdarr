<script setup lang="ts">
import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons';
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import GeneralController from '@/actions/App/Http/Controllers/Settings/GeneralController';
import AuthenticationRequiredSelect from '@/components/AuthenticationRequiredSelect.vue';
import FieldSet from '@/components/FieldSet.vue';
import FormGroup from '@/components/FormGroup.vue';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Input } from '@/components/ui/input';
import type { SelectOption } from '@/types';

const props = defineProps<{
    authenticationRequired: string;
    authenticationRequiredOptions: SelectOption[];
    username: string | null;
    passwordRules: string;
}>();

const authenticationRequired = ref(props.authenticationRequired);
</script>

<template>
    <Head title="General settings" />

    <Form
        v-bind="GeneralController.update.form()"
        :options="{ preserveScroll: true }"
        :reset-on-success="['password', 'password_confirmation']"
        :reset-on-error="['password', 'password_confirmation']"
        class="flex min-h-0 flex-1 flex-col"
        v-slot="{ errors, processing }"
    >
        <PageToolbar>
            <PageToolbarButton
                type="submit"
                label="Save Changes"
                :icon="faFloppyDisk"
                :is-spinning="processing"
                data-test="save-settings-button"
            />
        </PageToolbar>

        <PageContentBody>
            <FieldSet legend="Security">
                <FormGroup
                    label="Authentication Required"
                    for="authentication_required"
                    help-text="When cdarr asks people to log in"
                    :error="errors.authentication_required"
                >
                    <AuthenticationRequiredSelect
                        v-model="authenticationRequired"
                        :options="authenticationRequiredOptions"
                        :invalid="Boolean(errors.authentication_required)"
                    />
                </FormGroup>

                <template v-if="authenticationRequired !== 'external'">
                    <FormGroup
                        label="Username"
                        for="username"
                        :error="errors.username"
                    >
                        <Input
                            id="username"
                            name="username"
                            :default-value="username ?? ''"
                            required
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
                            :required="username === null"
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
                            :required="username === null"
                            autocomplete="new-password"
                            :passwordrules="passwordRules"
                            :aria-invalid="
                                Boolean(errors.password_confirmation)
                            "
                        />
                    </FormGroup>
                </template>
            </FieldSet>
        </PageContentBody>
    </Form>
</template>
