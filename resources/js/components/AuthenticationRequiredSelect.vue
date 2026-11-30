<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { SelectOption } from '@/types';

defineProps<{
    options: SelectOption[];
    error?: string;
}>();

const value = defineModel<string>({ required: true });
</script>

<template>
    <div class="grid gap-2">
        <Label for="authentication_required">Authentication required</Label>
        <Select v-model="value" name="authentication_required">
            <SelectTrigger id="authentication_required" class="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </SelectItem>
            </SelectContent>
        </Select>
        <p
            v-if="value === 'disabled_for_local_addresses'"
            class="text-sm text-amber-600 dark:text-amber-400"
            data-test="local-addresses-notice"
        >
            Devices on your own network (such as 192.168.x.x or 10.x.x.x) get in
            without logging in. Everyone else still has to log in, including
            anyone coming through a reverse proxy, so a username and password
            are still needed.
        </p>
        <p
            v-else-if="value === 'external'"
            class="text-sm text-destructive"
            data-test="external-authentication-warning"
        >
            cdarr will not ask anyone to log in. Only use this when a reverse
            proxy in front of cdarr handles authentication, and make sure cdarr
            can't be reached any other way.
        </p>
        <InputError :message="error" />
    </div>
</template>
