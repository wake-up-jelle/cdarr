<script setup lang="ts">
import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import UiSettingsController from '@/actions/App/Http/Controllers/Settings/UiSettingsController';
import FieldSet from '@/components/FieldSet.vue';
import FormGroup from '@/components/FormGroup.vue';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import PendingChangesModal from '@/components/PendingChangesModal.vue';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useAppearance } from '@/composables/useAppearance';
import { usePendingChanges } from '@/composables/usePendingChanges';
import type { Appearance, SelectOption } from '@/types';

const props = defineProps<{
    shortDateFormat: string;
    longDateFormat: string;
    timeFormat: string;
    showRelativeDates: boolean;
    shortDateFormatOptions: SelectOption[];
    longDateFormatOptions: SelectOption[];
    timeFormatOptions: SelectOption[];
}>();

const form = useForm({
    short_date_format: props.shortDateFormat,
    long_date_format: props.longDateFormat,
    time_format: props.timeFormat,
    show_relative_dates: props.showRelativeDates,
});

const { appearance, updateAppearance } = useAppearance();
const {
    isModalOpen: isPendingChangesOpen,
    stay: stayOnPage,
    discardAndLeave,
} = usePendingChanges(() => form.isDirty);

const themeOptions: { value: Appearance; label: string }[] = [
    { value: 'system', label: 'Auto' },
    { value: 'light', label: 'Light' },
    { value: 'dark', label: 'Dark' },
];

const selectedTheme = computed<Appearance>({
    get: () => appearance.value,
    set: (value) => updateAppearance(value),
});

function submit(): void {
    form.put(UiSettingsController.update.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults();
        },
    });
}
</script>

<template>
    <Head title="UI Settings" />

    <form class="flex min-h-0 flex-1 flex-col" @submit.prevent="submit">
        <PageToolbar>
            <PageToolbarButton
                type="submit"
                :label="form.isDirty ? 'Save Changes' : 'No Changes'"
                :icon="faFloppyDisk"
                :is-spinning="form.processing"
                :is-disabled="!form.isDirty"
                data-test="save-ui-settings-button"
            />
        </PageToolbar>

        <PageContentBody>
            <FieldSet legend="Dates">
                <FormGroup
                    label="Short Date Format"
                    for="short_date_format"
                    :error="form.errors.short_date_format"
                >
                    <Select v-model="form.short_date_format">
                        <SelectTrigger
                            id="short_date_format"
                            :aria-invalid="
                                Boolean(form.errors.short_date_format)
                            "
                            data-test="short-date-format-select"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in shortDateFormatOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </FormGroup>

                <FormGroup
                    label="Long Date Format"
                    for="long_date_format"
                    :error="form.errors.long_date_format"
                >
                    <Select v-model="form.long_date_format">
                        <SelectTrigger
                            id="long_date_format"
                            :aria-invalid="
                                Boolean(form.errors.long_date_format)
                            "
                            data-test="long-date-format-select"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in longDateFormatOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </FormGroup>

                <FormGroup
                    label="Time Format"
                    for="time_format"
                    :error="form.errors.time_format"
                >
                    <Select v-model="form.time_format">
                        <SelectTrigger
                            id="time_format"
                            :aria-invalid="Boolean(form.errors.time_format)"
                            data-test="time-format-select"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in timeFormatOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </FormGroup>

                <FormGroup
                    label="Show Relative Dates"
                    for="show_relative_dates"
                    help-text="Show relative dates (e.g. 2h ago, Today, Yesterday) instead of absolute dates."
                    :error="form.errors.show_relative_dates"
                >
                    <div class="pt-1.5">
                        <Checkbox
                            id="show_relative_dates"
                            v-model="form.show_relative_dates"
                            data-test="show-relative-dates-checkbox"
                        />
                    </div>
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

        <PendingChangesModal
            v-model:open="isPendingChangesOpen"
            @stay="stayOnPage"
            @discard="discardAndLeave"
        />
    </form>
</template>
