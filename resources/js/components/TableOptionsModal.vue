<script setup lang="ts">
import { ref, watch } from 'vue';
import FormGroup from '@/components/FormGroup.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

const MIN_PAGE_SIZE = 5;
const MAX_PAGE_SIZE = 250;

const props = defineProps<{
    pageSize: number;
}>();

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
    save: [pageSize: number];
}>();

const draftPageSize = ref(props.pageSize);
const error = ref<string | undefined>(undefined);

watch(open, (isOpen) => {
    if (isOpen) {
        draftPageSize.value = props.pageSize;
        error.value = undefined;
    }
});

function submit(): void {
    const value = Number(draftPageSize.value);

    if (!Number.isInteger(value) || value < MIN_PAGE_SIZE) {
        error.value = `Page size must be at least ${MIN_PAGE_SIZE}`;

        return;
    }

    if (value > MAX_PAGE_SIZE) {
        error.value = `Page size must not exceed ${MAX_PAGE_SIZE}`;

        return;
    }

    error.value = undefined;
    open.value = false;
    emit('save', value);
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md" data-test="table-options-modal">
            <DialogHeader>
                <DialogTitle>Table Options</DialogTitle>
                <DialogDescription class="sr-only">
                    Configure table display options.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <FormGroup
                    label="Page Size"
                    for="table_page_size"
                    help-text="Number of items to show on each page."
                    :error="error"
                >
                    <Input
                        id="table_page_size"
                        v-model.number="draftPageSize"
                        type="number"
                        :min="MIN_PAGE_SIZE"
                        :max="MAX_PAGE_SIZE"
                        class="w-32"
                        :aria-invalid="Boolean(error)"
                        data-test="table-page-size-input"
                    />
                </FormGroup>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        Close
                    </Button>
                    <Button type="submit" data-test="table-options-save">
                        Save
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
