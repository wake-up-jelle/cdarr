import { router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';

export function usePendingChanges(isDirty: () => boolean) {
    const isModalOpen = ref(false);
    let pendingUrl: string | null = null;
    let bypass = false;
    let removeBeforeListener: (() => void) | null = null;

    function handleBeforeUnload(event: BeforeUnloadEvent): void {
        if (!isDirty() || bypass) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    }

    function stay(): void {
        pendingUrl = null;
        isModalOpen.value = false;
    }

    function discardAndLeave(): void {
        const target = pendingUrl;
        pendingUrl = null;
        isModalOpen.value = false;

        if (!target) {
            return;
        }

        bypass = true;

        router.visit(target, {
            onFinish: () => {
                bypass = false;
            },
        });
    }

    onMounted(() => {
        window.addEventListener('beforeunload', handleBeforeUnload);

        removeBeforeListener = router.on('before', (event) => {
            if (bypass || !isDirty()) {
                return;
            }

            const { visit } = event.detail;

            if (
                visit.method !== 'get' ||
                visit.prefetch ||
                visit.url.pathname === window.location.pathname
            ) {
                return;
            }

            pendingUrl = visit.url.href;
            isModalOpen.value = true;

            return false;
        });
    });

    onUnmounted(() => {
        window.removeEventListener('beforeunload', handleBeforeUnload);
        removeBeforeListener?.();
    });

    return {
        isModalOpen,
        stay,
        discardAndLeave,
    };
}
