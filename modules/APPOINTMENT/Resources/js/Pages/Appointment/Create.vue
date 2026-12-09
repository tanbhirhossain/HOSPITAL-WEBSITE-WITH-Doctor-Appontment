<script setup lang="ts">
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CalendarCheck } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Option {
    id: number;
    name: string;
    specialty?: string | null;
    department_id?: number | null;
}

interface Slot {
    value: string;
    label: string;
    range: string;
    status: string;
    remaining?: number;
}

const props = defineProps<{
    doctors: Option[];
    departments: Option[];
    consultationTypes: string[];
    patientTypes: string[];
    today: string;
}>();

const slots = ref<Slot[]>([]);
const slotsLoading = ref(false);

const form = useForm({
    doctor_id: '' as number | '',
    department_id: '' as number | '',
    name: '',
    phone: '',
    email: '',
    consultation_type: 'in_person',
    patient_type: 'new',
    appointment_date: props.today,
    slot_start: '',
    notes: '',
});

// Pick up the doctor's department so the saved row is consistent with
// the doctor, unless the editor has chosen one deliberately.
watch(
    () => form.doctor_id,
    (id) => {
        const doctor = props.doctors.find((d) => d.id === Number(id));
        if (doctor?.department_id) {
            form.department_id = doctor.department_id;
        }
        form.slot_start = '';
        slots.value = [];
        if (id) loadSlots();
    },
);

watch(() => form.appointment_date, () => {
    form.slot_start = '';
    slots.value = [];
    if (form.doctor_id) loadSlots();
});

async function loadSlots() {
    if (!form.doctor_id || !form.appointment_date) return;

    slotsLoading.value = true;
    slots.value = [];

    try {
        const params = new URLSearchParams({
            doctor_id: String(form.doctor_id),
            date: form.appointment_date,
        });
        const res = await fetch(`/appointments/slots?${params}`, {
            headers: { Accept: 'application/json' },
        });
        const json = await res.json();

        slots.value = json.slots ?? [];
    } catch {
        slots.value = [];
    } finally {
        slotsLoading.value = false;
    }
}

const freeSlots = computed(() => slots.value.filter((s) => s.status === 'free'));

const doctorOptions = computed(() => [
    { value: '', label: 'Select a doctor' },
    ...props.doctors.map((d) => ({
        value: d.id,
        label: d.specialty ? `${d.name} — ${d.specialty}` : d.name,
    })),
]);

const departmentOptions = computed(() => [
    { value: '', label: 'None' },
    ...props.departments.map((d) => ({ value: d.id, label: d.name })),
]);

const slotOptions = computed(() => {
    const placeholder = !form.doctor_id
        ? 'Pick a doctor first'
        : slotsLoading.value
            ? 'Loading…'
            : freeSlots.value.length
                ? 'Select a time'
                : 'No free slots that day';
    return [
        { value: '', label: placeholder },
        ...freeSlots.value.map((s) => ({ value: s.value, label: s.label })),
    ];
});

const visitOptions = computed(() =>
    props.consultationTypes.map((t) => ({ value: t, label: t === 'in_person' ? 'In person' : 'Online' })),
);

const patientTypeOptions = computed(() =>
    props.patientTypes.map((t) => ({ value: t, label: t === 'new' ? 'New patient' : 'Returning patient' })),
);

function submit() {
    form.post('/admin/appointments', {
        onSuccess: () => toast.success({ title: 'Appointment created' }),
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    });
}
</script>

<template>
    <AdminLayout>
        <Head title="New Appointment" />

        <div class="mx-auto w-full max-w-3xl space-y-6 p-6">
            <PageHeader
                title="New Appointment"
                description="Book on behalf of a patient who called or came to the desk."
                :breadcrumbs="[{ title: 'Appointments' }, { title: 'New' }]"
            >
                <template #actions>
                    <Button variant="outline" href="/admin/appointments">
                        <ArrowLeft class="size-4" />
                        Back to list
                    </Button>
                </template>
            </PageHeader>

            <form class="space-y-5 rounded-xl border bg-card p-6" @submit.prevent="submit">
                <FormField label="Doctor" :error="form.errors.doctor_id" required>
                    <Select v-model="form.doctor_id" :options="doctorOptions" placeholder="Select a doctor" :invalid="Boolean(form.errors.doctor_id)" />
                </FormField>

                <FormField label="Department" :error="form.errors.department_id">
                    <Select v-model="form.department_id" :options="departmentOptions" placeholder="None" />
                </FormField>

                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField label="Date" :error="form.errors.appointment_date" required>
                        <Input v-model="form.appointment_date" type="date" />
                    </FormField>

                    <FormField
                        label="Time"
                        :error="form.errors.slot_start"
                        hint="Only times the doctor's schedule publishes are offered."
                        required
                    >
                        <Select
                            v-model="form.slot_start"
                            :options="slotOptions"
                            placeholder="Select a time"
                            :disabled="!form.doctor_id || slotsLoading"
                            :invalid="Boolean(form.errors.slot_start)"
                        />
                    </FormField>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField label="Visit type" :error="form.errors.consultation_type">
                        <Select v-model="form.consultation_type" :options="visitOptions" />
                    </FormField>

                    <FormField label="Patient type" :error="form.errors.patient_type">
                        <Select v-model="form.patient_type" :options="patientTypeOptions" />
                    </FormField>
                </div>

                <FormField label="Patient name" :error="form.errors.name" required>
                    <Input v-model="form.name" />
                </FormField>

                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField label="Phone" :error="form.errors.phone" required>
                        <Input v-model="form.phone" />
                    </FormField>

                    <FormField label="Email" :error="form.errors.email">
                        <Input v-model="form.email" type="email" />
                    </FormField>
                </div>

                <FormField label="Notes" hint="Not shown to the patient." :error="form.errors.notes">
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                    ></textarea>
                </FormField>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <Link
                        href="/admin/appointments"
                        class="inline-flex h-9 items-center rounded-md border border-input px-4 text-sm"
                    >Cancel</Link>
                    <Button type="submit" :loading="form.processing">
                        <CalendarCheck class="size-4" />
                        Create appointment
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
