<script setup lang="ts">
import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons';
import { Head, useForm } from '@inertiajs/vue3';
import MediaManagementController from '@/actions/App/Http/Controllers/Settings/MediaManagementController';
import FieldSet from '@/components/FieldSet.vue';
import FormGroup from '@/components/FormGroup.vue';
import PageContentBody from '@/components/PageContentBody.vue';
import PageToolbar from '@/components/PageToolbar.vue';
import PageToolbarButton from '@/components/PageToolbarButton.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    recycleBin: boolean;
    recycleBinCleanupDays: number;
    skipFreeSpaceCheck: boolean;
    minimumFreeSpaceMb: number;
}>();

const form = useForm({
    recycle_bin: props.recycleBin,
    recycle_bin_cleanup_days: props.recycleBinCleanupDays,
    skip_free_space_check: props.skipFreeSpaceCheck,
    minimum_free_space_mb: props.minimumFreeSpaceMb,
});

function submit(): void {
    form.put(MediaManagementController.update.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults();
        },
    });
}
</script>

<template>
    <Head title="Media Management" />

    <form class="flex min-h-0 flex-1 flex-col" @submit.prevent="submit">
        <PageToolbar>
            <PageToolbarButton
                type="submit"
                :label="form.isDirty ? 'Save Changes' : 'No Changes'"
                :icon="faFloppyDisk"
                :is-spinning="form.processing"
                :is-disabled="!form.isDirty"
                data-test="save-media-management-button"
            />
        </PageToolbar>

        <PageContentBody>
            <FieldSet legend="File Management">
                <FormGroup
                    label="Recycling Bin"
                    for="recycle_bin"
                    help-text="Move original files into a hidden .cdarr-recycle folder on the same volume instead of deleting them, so they stay out of your media library and can be restored from Activity → History."
                    :error="form.errors.recycle_bin"
                >
                    <div class="pt-1.5">
                        <Checkbox
                            id="recycle_bin"
                            v-model="form.recycle_bin"
                            data-test="recycle-bin-checkbox"
                        />
                    </div>
                </FormGroup>

                <FormGroup
                    v-if="form.recycle_bin"
                    label="Recycling Bin Cleanup"
                    for="recycle_bin_cleanup_days"
                    help-text="Files in the recycle bin older than the selected number of days will be cleaned up automatically. Set to 0 to disable automatic cleanup."
                    :error="form.errors.recycle_bin_cleanup_days"
                >
                    <div class="flex items-center gap-2">
                        <Input
                            id="recycle_bin_cleanup_days"
                            v-model.number="form.recycle_bin_cleanup_days"
                            type="number"
                            min="0"
                            max="3650"
                            class="w-32"
                            :aria-invalid="
                                Boolean(form.errors.recycle_bin_cleanup_days)
                            "
                            data-test="recycle-bin-cleanup-days-input"
                        />
                        <span class="text-sm text-muted-foreground">days</span>
                    </div>
                </FormGroup>
            </FieldSet>

            <FieldSet legend="Disk Space">
                <FormGroup
                    label="Skip Free Space Check"
                    for="skip_free_space_check"
                    help-text="Use when Cdarr is unable to detect free space from your media volumes."
                    :error="form.errors.skip_free_space_check"
                >
                    <div class="pt-1.5">
                        <Checkbox
                            id="skip_free_space_check"
                            v-model="form.skip_free_space_check"
                            data-test="skip-free-space-check-checkbox"
                        />
                    </div>
                </FormGroup>

                <FormGroup
                    label="Minimum Free Space"
                    for="minimum_free_space_mb"
                    help-text="Conversion will fail before starting ffmpeg if less than the source file size plus this buffer is available on disk."
                    :error="form.errors.minimum_free_space_mb"
                >
                    <div class="flex items-center gap-2">
                        <Input
                            id="minimum_free_space_mb"
                            v-model.number="form.minimum_free_space_mb"
                            type="number"
                            min="0"
                            max="1048576"
                            class="w-32"
                            :disabled="form.skip_free_space_check"
                            :aria-invalid="
                                Boolean(form.errors.minimum_free_space_mb)
                            "
                            data-test="minimum-free-space-input"
                        />
                        <span class="text-sm text-muted-foreground">MB</span>
                    </div>
                </FormGroup>
            </FieldSet>
        </PageContentBody>
    </form>
</template>
