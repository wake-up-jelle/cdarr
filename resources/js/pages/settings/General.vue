<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import GeneralController from '@/actions/App/Http/Controllers/Settings/GeneralController';
import AuthenticationRequiredSelect from '@/components/AuthenticationRequiredSelect.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SelectOption } from '@/types';

const props = defineProps<{
    authenticationRequired: string;
    authenticationRequiredOptions: SelectOption[];
    username: string | null;
    requiresCurrentPassword: boolean;
    passwordRules: string;
}>();

const authenticationRequired = ref(props.authenticationRequired);
</script>

<template>
    <Head title="General settings" />

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Security"
            description="Authentication for the web interface"
        />

        <Form
            v-bind="GeneralController.update.form()"
            :options="{ preserveScroll: true }"
            :reset-on-success="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <AuthenticationRequiredSelect
                v-model="authenticationRequired"
                :options="authenticationRequiredOptions"
                :error="errors.authentication_required"
            />

            <template v-if="authenticationRequired !== 'external'">
                <div class="grid gap-2">
                    <Label for="username">Username</Label>
                    <Input
                        id="username"
                        name="username"
                        :default-value="username ?? ''"
                        required
                        autocomplete="username"
                    />
                    <InputError :message="errors.username" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">New password</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        :required="username === null"
                        autocomplete="new-password"
                        :placeholder="
                            username === null
                                ? undefined
                                : 'Leave empty to keep the current password'
                        "
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">
                        Confirm new password
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        :required="username === null"
                        autocomplete="new-password"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
            </template>

            <div v-if="requiresCurrentPassword" class="grid gap-2">
                <Label for="current_password">Current password</Label>
                <PasswordInput
                    id="current_password"
                    name="current_password"
                    required
                    autocomplete="current-password"
                />
                <InputError :message="errors.current_password" />
            </div>

            <Button :disabled="processing" data-test="save-settings-button">
                Save
            </Button>
        </Form>
    </div>
</template>
