<script setup lang="ts">
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import { Head, useForm } from '@inertiajs/vue3';
import { Settings } from 'lucide-vue-next';

const props = defineProps<{
    serial_mode: 'auto' | 'manual';
    serial_start: number;
    serial_modes: string[];
}>();

const form = useForm({
    serial_mode: props.serial_mode,
    serial_start: props.serial_start,
});

function submit(): void {
    form.put('/admin/appointments/settings', {
        preserveScroll: true,
        onSuccess: () => toast.success({ title: 'Desk settings saved' }),
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="Desk settings" />

        <div class="mx-auto w-full max-w-2xl space-y-6 p-6">
            <PageHeader
                title="Desk settings"
                description="How the front desk issues serials when a booking is approved. Each confirmation can still override this."
                :breadcrumbs="[{ title: 'APPOINTMENT' }, { title: 'Desk settings' }]"
            />

            <form class="space-y-5 rounded-xl border bg-card p-6" @submit.prevent="submit">
                <FormField label="Default serial mode" :error="form.errors.serial_mode">
                    <div class="flex gap-2">
                        <button
                            v-for="mode in serial_modes"
                            :key="mode"
                            type="button"
                            class="flex-1 rounded-lg border px-3 py-2 text-sm capitalize"
                            :class="form.serial_mode === mode ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-input'"
                            @click="form.serial_mode = mode as 'auto' | 'manual'"
                        >
                            {{ mode === 'auto' ? 'Automatic' : 'Manual' }}
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        Automatic takes the next unused number for that doctor on that day. Manual asks the clerk to type it.
                    </p>
                </FormField>

                <FormField
                    label="Serials start at"
                    hint="Usually 1. Some chambers start at 101."
                    :error="form.errors.serial_start"
                >
                    <Input v-model="form.serial_start" type="number" min="1" />
                </FormField>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <Button type="button" variant="outline" href="/admin/appointments">Cancel</Button>
                    <Button type="submit" :loading="form.processing">
                        <Settings class="size-4" />
                        Save settings
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
