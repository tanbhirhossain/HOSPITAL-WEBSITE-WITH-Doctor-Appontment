<script setup lang="ts">
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import { Head, useForm } from '@inertiajs/vue3';
import { Settings } from 'lucide-vue-next';

interface Field {
    key: string;
    label: string;
    type: string;
    hint: string;
}

const props = defineProps<{
    fields: Field[];
    values: Record<string, string | null>;
}>();

// Seeded from the server so an untouched field is still submitted: the
// service persists every declared key, and a missing one would silently
// blank a setting the editor never meant to clear.
const form = useForm<Record<string, string>>(
    Object.fromEntries(props.fields.map((field) => [field.key, props.values[field.key] ?? ''])),
);

function submit() {
    form.put('/admin/site/settings', {
        preserveScroll: true,
        onSuccess: () => toast.success({ title: 'Settings saved' }),
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    });
}

function inputType(type: string): string {
    return type === 'email' ? 'email' : type === 'url' ? 'url' : 'text';
}
</script>

<template>
    <AdminLayout>
        <Head title="Settings" />

        <div class="mx-auto w-full max-w-3xl space-y-6 p-6">
            <PageHeader
                title="Settings"
                description="Site-wide contact details shown in the header and footer."
            />

            <form class="space-y-5 rounded-xl border bg-card p-6" @submit.prevent="submit">
                <FormField
                    v-for="field in fields"
                    :key="field.key"
                    :label="field.label"
                    :hint="field.hint"
                    :error="form.errors[field.key]"
                >
                    <textarea
                        v-if="field.type === 'textarea'"
                        v-model="form[field.key]"
                        rows="3"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                    ></textarea>
                    <Input
                        v-else
                        v-model="form[field.key]"
                        :type="inputType(field.type)"
                    />
                </FormField>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <Button type="button" variant="outline" @click="form.reset()">Revert</Button>
                    <Button type="submit" :loading="form.processing">
                        <Settings class="size-4" />
                        Save settings
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
