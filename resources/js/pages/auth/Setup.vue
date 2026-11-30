<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AuthenticationRequiredSelect from '@/components/AuthenticationRequiredSelect.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/setup';
import type { SelectOption } from '@/types';

defineOptions({
    layout: {
        title: 'Welcome to cdarr',
        description: 'Choose how cdarr should handle logging in',
    },
});

defineProps<{
    authenticationRequiredOptions: SelectOption[];
    passwordRules: string;
}>();

const authenticationRequired = ref('enabled');
</script>

<template>
    <Head title="Setup" />

    <Form
        v-bind="store.form()"
        :reset-on-error="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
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
                        type="text"
                        name="username"
                        required
                        v-focus
                        autocomplete="username"
                    />
                    <InputError :message="errors.username" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirm password</Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
            </template>

            <Button
                type="submit"
                class="mt-2 w-full"
                :disabled="processing"
                data-test="setup-button"
            >
                <Spinner v-if="processing" />
                Save
            </Button>
        </div>
    </Form>
</template>
