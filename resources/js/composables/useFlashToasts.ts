import { usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { useToast } from '@headless/composables/useToast';

/**
 * Shows the messages the server flashed; a layout calls it once.
 */
export function useFlashToasts(): void {
    const page = usePage();
    const toast = useToast();

    watch(
        () => page.props.flash,
        (flash) => {
            if (flash?.success) {
                toast.success(flash.success);
            }

            if (flash?.error) {
                toast.error(flash.error);
            }
        },
        { immediate: true },
    );
}
