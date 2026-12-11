<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
    stay: [];
    discard: [];
}>();

function handleOpenChange(value: boolean): void {
    open.value = value;

    if (!value) {
        emit('stay');
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md" data-test="pending-changes-modal">
            <DialogHeader>
                <DialogTitle>Unsaved Changes</DialogTitle>
                <DialogDescription>
                    You have unsaved changes, are you sure you want to leave
                    this page?
                </DialogDescription>
            </DialogHeader>

            <DialogFooter>
                <Button
                    type="button"
                    variant="outline"
                    data-test="pending-changes-stay"
                    @click="emit('stay')"
                >
                    Stay and review changes
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    data-test="pending-changes-discard"
                    @click="emit('discard')"
                >
                    Discard changes and leave
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
