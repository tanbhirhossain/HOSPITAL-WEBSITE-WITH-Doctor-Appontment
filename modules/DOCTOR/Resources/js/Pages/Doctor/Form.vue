<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { ArrowLeft, CalendarClock, Plus, ShieldCheck, Trash2 } from 'lucide-vue-next';

import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue';
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue';
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue';
import Input from '../../../../../CORE/Resources/js/Components/ui/Input.vue';
import Textarea from '../../../../../CORE/Resources/js/Components/ui/Textarea.vue';
import Select from '../../../../../CORE/Resources/js/Components/ui/Select.vue';
import Switch from '../../../../../CORE/Resources/js/Components/ui/Switch.vue';
import FormField from '../../../../../CORE/Resources/js/Components/ui/FormField.vue';
import MediaUploader from '../../../../../CORE/Resources/js/Components/ui/MediaUploader.vue';
import CollapsibleSection from '../../../../../CORE/Resources/js/Components/ui/CollapsibleSection.vue';
import EmptyState from '../../../../../CORE/Resources/js/Components/ui/EmptyState.vue';
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast';
import type { SelectOption } from '../../../../../CORE/Resources/js/Types';

interface ScheduleRow {
    day_of_week: string;
    start_time: string;
    end_time: string;
    consultation_type: string;
    availability_status: string;
    max_patients: number;
    is_active: boolean;
}

interface ExpertiseRow {
    title: string;
    description: string;
    icon: string;
    sort_order: number;
}

interface SeoPayload {
    id?: number | null;
    meta_title: string;
    meta_description: string;
    meta_keywords: string;
    canonical_url: string;
    robots: string;
    og_title: string;
    og_description: string;
    og_image: string;
    og_type: string;
    twitter_card: string;
    twitter_title: string;
    twitter_description: string;
    twitter_image: string;
    schema_json: string;
}

interface DoctorPayload {
    id: number | null;
    department_id: number | null;
    name: string;
    slug: string;
    designation: string;
    bmdc_reg_no: string | null;
    gender: string;
    specialty: string;
    qualification: string;
    experience: string;
    experience_years: number;
    hospital_name: string;
    location: string;
    consultation_fee: number | null;
    visiting_fee: number | null;
    reporting_fee: number | null;
    profile_photo: string;
    bio: string;
    rating: number;
    reviews_count: number;
    social_links: Record<string, string>;
    is_featured: boolean;
    sort_order: number | null;
    is_active: boolean;
    expertises: ExpertiseRow[];
    schedules: ScheduleRow[];
    seo: SeoPayload;
}

const props = defineProps<{
    doctor: DoctorPayload | null;
    departmentOptions: Record<number, string>;
    dayOptions: SelectOption[];
    consultationTypeOptions: SelectOption[];
    availabilityOptions: SelectOption[];
}>();

const isEditing = computed(() => props.doctor !== null);

/**
 * A create form has no record id yet, so an uploaded file cannot be
 * attached. It parks under this token and moves onto the record when the
 * form is saved; editing attaches directly instead.
 */
const draftToken = isEditing.value
    ? ''
    : (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2));

const emptySeo = (): SeoPayload => ({
    id: null,
    meta_title: '',
    meta_description: '',
    meta_keywords: '',
    canonical_url: '',
    robots: 'index, follow',
    og_title: '',
    og_description: '',
    og_image: '',
    og_type: 'website',
    twitter_card: 'summary_large_image',
    twitter_title: '',
    twitter_description: '',
    twitter_image: '',
    schema_json: '',
});

/** HTML time inputs and Laravel `date_format:H:i` need HH:MM, not HH:MM:SS or 06:00 PM. */
function toClockHi(value: unknown): string {
    if (value == null) {
        return '';
    }
    const raw = String(value).trim();
    if (!raw) {
        return '';
    }

    const twelve = raw.match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*(AM|PM)$/i);
    if (twelve) {
        let hour = Number(twelve[1]);
        const minute = twelve[2];
        const meridiem = twelve[3].toUpperCase();
        if (meridiem === 'PM' && hour < 12) {
            hour += 12;
        }
        if (meridiem === 'AM' && hour === 12) {
            hour = 0;
        }

        return `${String(hour).padStart(2, '0')}:${minute}`;
    }

    const twentyFour = raw.match(/^(\d{1,2}):(\d{2})/);
    if (twentyFour) {
        return `${twentyFour[1].padStart(2, '0')}:${twentyFour[2]}`;
    }

    return raw;
}

const emptySchedule = (): ScheduleRow => ({
    day_of_week: props.dayOptions[0] ? String(props.dayOptions[0].value) : 'Sat',
    start_time: '09:00',
    end_time: '17:00',
    consultation_type: 'in_person',
    availability_status: 'available',
    max_patients: 20,
    is_active: true,
});

const emptyExpertise = (): ExpertiseRow => ({ title: '', description: '', icon: '', sort_order: 0 });

const form = useForm({
    draft_token: draftToken,
    department_id: props.doctor?.department_id ?? null,
    name: props.doctor?.name ?? '',
    slug: props.doctor?.slug ?? '',
    designation: props.doctor?.designation ?? '',
    bmdc_reg_no: props.doctor?.bmdc_reg_no ?? '',
    gender: props.doctor?.gender ?? '',
    specialty: props.doctor?.specialty ?? '',
    qualification: props.doctor?.qualification ?? '',
    experience: props.doctor?.experience ?? '',
    experience_years: props.doctor?.experience_years ?? 0,
    hospital_name: props.doctor?.hospital_name ?? '',
    location: props.doctor?.location ?? '',
    visiting_fee: props.doctor?.visiting_fee ?? props.doctor?.consultation_fee ?? null,
    reporting_fee: props.doctor?.reporting_fee ?? null,
    profile_photo: props.doctor?.profile_photo ?? '',
    bio: props.doctor?.bio ?? '',
    rating: props.doctor?.rating ?? 5,
    reviews_count: props.doctor?.reviews_count ?? 0,
    social_links: { ...(props.doctor?.social_links ?? {}) },
    is_featured: props.doctor?.is_featured ?? false,
    sort_order: props.doctor?.sort_order ?? null,
    is_active: props.doctor?.is_active ?? true,
    expertises: (props.doctor?.expertises ?? []).map((row) => ({ ...emptyExpertise(), ...row })),
    schedules: (props.doctor?.schedules ?? []).map((row) => ({
        ...emptySchedule(),
        ...row,
        start_time: toClockHi(row.start_time) || '09:00',
        end_time: toClockHi(row.end_time) || '17:00',
    })),
    seo: { ...emptySeo(), ...(props.doctor?.seo ?? {}) },
});

/* ------------------------------ options ------------------------------- */

const departments: SelectOption[] = Object.entries(props.departmentOptions ?? {}).map(([id, name]) => ({
    value: Number(id),
    label: name,
}));

const robotsOptions: SelectOption[] = [
    { value: 'index, follow', label: 'index, follow' },
    { value: 'noindex, follow', label: 'noindex, follow' },
    { value: 'index, nofollow', label: 'index, nofollow' },
    { value: 'noindex, nofollow', label: 'noindex, nofollow' },
];

const ogTypeOptions: SelectOption[] = ['website', 'article', 'product', 'profile'].map((value) => ({
    value,
    label: value.charAt(0).toUpperCase() + value.slice(1),
}));

const genderOptions: SelectOption[] = [
    { value: '', label: 'Not recorded' },
    { value: 'female', label: 'Female' },
    { value: 'male', label: 'Male' },
    { value: 'other', label: 'Other' },
];

const twitterCardOptions: SelectOption[] = ['summary', 'summary_large_image', 'app', 'player'].map((value) => ({
    value,
    label: value.replace(/_/g, ' '),
}));

/* ---------------------------- timetable ------------------------------- */

const formErrors = computed(() => form.errors as Record<string, string | undefined>);

/** Inertia types `form.errors` to top-level keys only; nested errors need a cast. */
const seoError = (field: string): string | undefined => formErrors.value[`seo.${field}`];

const scheduleError = (index: number, field: string): string | undefined => formErrors.value[`schedules.${index}.${field}`];

const expertiseError = (index: number, field: string): string | undefined =>
    formErrors.value[`expertises.${index}.${field}`];

function hasErrorsWith(prefix: string): boolean {
    return Object.keys(form.errors).some((key) => key.startsWith(prefix));
}

function addSchedule(): void {
    const last = form.schedules[form.schedules.length - 1];

    form.schedules.push(last ? { ...last } : emptySchedule());
}

function removeSchedule(index: number): void {
    form.schedules.splice(index, 1);
}

function addExpertise(): void {
    form.expertises.push({ ...emptyExpertise(), sort_order: form.expertises.length });
}

function removeExpertise(index: number): void {
    form.expertises.splice(index, 1);
}

/** True only when two slots on the same day actually cross. Adjacent end==start is not an overlap. */
function isOverlapping(index: number): boolean {
    const current = form.schedules[index];
    if (!current?.day_of_week || !current.start_time || !current.end_time) {
        return false;
    }

    return form.schedules.some((other, otherIndex) => {
        if (otherIndex === index) {
            return false;
        }
        if (other.day_of_week !== current.day_of_week || !other.start_time || !other.end_time) {
            return false;
        }

        return current.start_time < other.end_time && other.start_time < current.end_time;
    });
}

/* -------------------------------- submit ------------------------------ */

function submit(): void {
    form.schedules.forEach((row) => {
        row.start_time = toClockHi(row.start_time);
        row.end_time = toClockHi(row.end_time);
    });

    const options = {
        preserveScroll: true,
        onSuccess: () => toast.success({ title: isEditing.value ? 'Doctor updated' : 'Doctor created' }),
        onError: () => toast.error({ title: 'Please review the highlighted fields.' }),
    };

    if (isEditing.value && props.doctor?.id) {
        form.put(`/admin/doctors/${props.doctor.id}`, options);

        return;
    }

    form.post('/admin/doctors', options);
}

const breadcrumbs = [
    { title: 'Admin' },
    { title: 'Doctors' },
    { title: isEditing.value ? 'Edit' : 'New' },
];

const activeScheduleCount = computed(() => form.schedules.filter((row) => row.is_active).length);
</script>

<template>
    <AdminLayout>
        <Head :title="isEditing ? `Edit ${doctor?.name ?? ''}` : 'New doctor'" />

        <div class="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
            <PageHeader
                :title="isEditing ? 'Edit doctor' : 'New doctor'"
                :description="
                    isEditing
                        ? 'Update the profile, the weekly timetable and this doctor’s SEO metadata.'
                        : 'Create a doctor profile, add the weekly timetable and publish.'
                "
                :breadcrumbs="breadcrumbs"
            >
                <template #actions>
                    <Button variant="outline" href="/admin/doctors">
                        <ArrowLeft class="size-4" />
                        Back to doctors
                    </Button>

                    <Button :loading="form.processing" @click="submit">
                        {{ isEditing ? 'Save changes' : 'Create doctor' }}
                    </Button>
                </template>
            </PageHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <!-- 1. Doctor info -->
                <CollapsibleSection
                    title="Doctor info"
                    description="Profile details shown on the doctor's public page and in search results."
                    icon="1"
                    default-open
                    :invalid="hasErrorsWith('expertises.') || Boolean(form.errors.name || form.errors.slug || form.errors.department_id || form.errors.specialty || form.errors.designation || form.errors.qualification || form.errors.experience || form.errors.experience_years || form.errors.hospital_name || form.errors.location || form.errors.profile_photo || form.errors.bio || form.errors.rating || form.errors.reviews_count)"
                >
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField label="Full name" required :error="form.errors.name" class="sm:col-span-2">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.name" :invalid="invalid" :aria-describedby="describedBy" placeholder="Dr. Jane Doe" />
                            </template>
                        </FormField>

                        <FormField label="Department" required :error="form.errors.department_id">
                            <template #default="{ id, describedBy, invalid }">
                                <Select :id="id" v-model="form.department_id" :options="departments" :invalid="invalid" :aria-describedby="describedBy" placeholder="Select a department" />
                            </template>
                        </FormField>

                        <FormField label="Specialty" required :error="form.errors.specialty">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.specialty" :invalid="invalid" :aria-describedby="describedBy" placeholder="Interventional cardiology" />
                            </template>
                        </FormField>

                        <FormField label="Designation" :error="form.errors.designation">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.designation" :invalid="invalid" :aria-describedby="describedBy" placeholder="Senior Consultant" />
                            </template>
                        </FormField>

                        <FormField label="BMDC Reg. No" :error="form.errors.bmdc_reg_no" hint="Bangladesh Medical &amp; Dental Council registration number. Shown on the public profile so patients can verify the consultant.">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.bmdc_reg_no" :invalid="invalid" :aria-describedby="describedBy" placeholder="A 24182" />
                            </template>
                        </FormField>

                        <FormField label="Gender" :error="form.errors.gender" hint="Optional. Drives the gender filter on the public find-a-doctor page.">
                            <template #default="{ id, describedBy, invalid }">
                                <Select :id="id" v-model="form.gender" :options="genderOptions" :invalid="invalid" :aria-describedby="describedBy" placeholder="Not recorded" />
                            </template>
                        </FormField>

                        <FormField label="Qualification" :error="form.errors.qualification">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.qualification" :invalid="invalid" :aria-describedby="describedBy" placeholder="MBBS, MD, FACC" />
                            </template>
                        </FormField>

                        <FormField label="Slug" :error="form.errors.slug" hint="Leave empty to generate it from the name.">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.slug" :invalid="invalid" :aria-describedby="describedBy" placeholder="dr-jane-doe" />
                            </template>
                        </FormField>

                        <FormField label="Profile photo" :error="form.errors.profile_photo" hint="Upload a photograph. A preview appears after the file is chosen.">
                            <MediaUploader
                                subject-type="doctor"
                                :subject-id="doctor?.id ?? null"
                                :draft-token="draftToken || null"
                                collection="photo"
                                label="Uploaded photograph"
                                @update:url="form.profile_photo = $event"
                            />
                            <input type="hidden" v-model="form.profile_photo" />
                        </FormField>

                        <FormField label="Experience (label)" :error="form.errors.experience">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.experience" :invalid="invalid" :aria-describedby="describedBy" placeholder="15 years" />
                            </template>
                        </FormField>

                        <FormField label="Experience (years)" :error="form.errors.experience_years">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.experience_years" type="number" min="0" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Hospital" :error="form.errors.hospital_name">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.hospital_name" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Location" :error="form.errors.location">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.location" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField
                            label="Visiting fee (BDT)"
                            :error="form.errors.visiting_fee"
                            hint="New-patient consultation. Prefills the desk when collecting a visiting fee."
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.visiting_fee" type="number" min="0" step="1" :invalid="invalid" :aria-describedby="describedBy" placeholder="1500" />
                            </template>
                        </FormField>

                        <FormField
                            label="Reporting fee (BDT)"
                            :error="form.errors.reporting_fee"
                            hint="Follow-up or report visit. Leave empty if it is the same as visiting."
                        >
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.reporting_fee" type="number" min="0" step="1" :invalid="invalid" :aria-describedby="describedBy" placeholder="800" />
                            </template>
                        </FormField>

                        <FormField label="Rating" :error="form.errors.rating">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.rating" type="number" step="0.1" min="0" max="5" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Reviews count" :error="form.errors.reviews_count">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.reviews_count" type="number" min="0" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Biography" :error="form.errors.bio" class="sm:col-span-2">
                            <template #default="{ id, describedBy, invalid }">
                                <Textarea :id="id" v-model="form.bio" :rows="4" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>
                    </div>

                    <div class="mt-5 space-y-4 border-t border-border pt-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">Social links</p>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <FormField
                                v-for="network in ['facebook', 'linkedin', 'twitter', 'youtube']"
                                :key="network"
                                :label="network.charAt(0).toUpperCase() + network.slice(1)"
                            >
                                <template #default="{ id }">
                                    <Input :id="id" v-model="form.social_links[network]" :placeholder="`https://${network}.com/…`" />
                                </template>
                            </FormField>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 border-t border-border pt-4 sm:grid-cols-2">
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-border px-3 py-2.5">
                            <div>
                                <p class="text-sm font-medium text-foreground">Active</p>
                                <p class="text-xs text-muted-foreground">Accepting appointments.</p>
                            </div>
                            <Switch v-model="form.is_active" />
                        </div>

                        <div class="flex items-center justify-between gap-3 rounded-lg border border-border px-3 py-2.5">
                            <div>
                                <p class="text-sm font-medium text-foreground">Featured</p>
                                <p class="text-xs text-muted-foreground">Highlighted on the homepage.</p>
                            </div>
                            <Switch v-model="form.is_featured" />
                        </div>

                        <FormField
                            label="Position in department"
                            hint="Lower numbers come first. Leave blank to list after the numbered doctors."
                            :error="form.errors.sort_order"
                            class="sm:col-span-2"
                        >
                            <Input
                                id="doctor-sort-order"
                                v-model="form.sort_order"
                                type="number"
                                min="0"
                                max="9999"
                                placeholder="e.g. 10"
                            />
                        </FormField>
                    </div>
                </CollapsibleSection>

                <!-- 1b. Expertises (part of the profile) -->
                <CollapsibleSection
                    title="Areas of expertise"
                    description="Short highlight cards shown under the doctor's biography."
                    icon="★"
                    :count="form.expertises.length"
                    :invalid="hasErrorsWith('expertises.')"
                >
                    <div v-if="form.expertises.length === 0" class="mb-4">
                        <EmptyState title="No expertise entries" description="Add the procedures or focus areas this doctor is known for." compact>
                            <template #action>
                                <Button size="sm" @click="addExpertise">
                                    <Plus class="size-4" />
                                    Add expertise
                                </Button>
                            </template>
                        </EmptyState>
                    </div>

                    <div v-else class="space-y-2">
                        <div
                            v-for="(expertise, index) in form.expertises"
                            :key="index"
                            class="grid gap-3 rounded-lg border border-border bg-muted/20 p-3 sm:grid-cols-[1fr_1fr_auto_auto]"
                        >
                            <FormField label="Title" :error="expertiseError(index, 'title')">
                                <template #default="{ id, describedBy, invalid }">
                                    <Input :id="id" v-model="expertise.title" :invalid="invalid" :aria-describedby="describedBy" size="sm" />
                                </template>
                            </FormField>

                            <FormField label="Description" :error="expertiseError(index, 'description')">
                                <template #default="{ id, describedBy, invalid }">
                                    <Input :id="id" v-model="expertise.description" :invalid="invalid" :aria-describedby="describedBy" size="sm" />
                                </template>
                            </FormField>

                            <FormField label="Icon" hint="heart, stethoscope, brain, bone, baby, sparkles, shield, bolt" :error="expertiseError(index, 'icon')">
                                <template #default="{ id, describedBy, invalid }">
                                    <Input :id="id" v-model="expertise.icon" :invalid="invalid" :aria-describedby="describedBy" size="sm" class="w-40" placeholder="heart" list="expertise-icon-names" />
                                </template>
                            </FormField>

                            <div class="flex items-end pb-1">
                                <Button variant="ghost" size="icon-sm" @click="removeExpertise(index)">
                                    <Trash2 class="size-4 text-red-500" />
                                </Button>
                            </div>
                        </div>
                    </div>

                    <div v-if="form.expertises.length > 0" class="mt-3">
                        <Button variant="outline" size="sm" @click="addExpertise">
                            <Plus class="size-4" />
                            Add expertise
                        </Button>
                    </div>
                </CollapsibleSection>

                <!-- 2. Timetable -->
                <CollapsibleSection
                    title="Timetable"
                    description="The doctor's weekly schedule. Add one row per time slot — rows can be removed at any time."
                    icon="2"
                    :count="activeScheduleCount"
                    :invalid="hasErrorsWith('schedules.')"
                >
                    <div v-if="form.schedules.length === 0" class="mb-4">
                        <EmptyState title="No timetable yet" description="Add the days and hours this doctor is available for appointments." compact>
                            <template #action>
                                <Button size="sm" @click="addSchedule">
                                    <CalendarClock class="size-4" />
                                    Add first slot
                                </Button>
                            </template>
                        </EmptyState>
                    </div>

                    <div v-else class="space-y-2">
                        <!-- header row -->
                        <div class="hidden grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.1fr)_minmax(0,1fr)_auto_auto] gap-3 px-1 pb-1 text-xs font-medium uppercase tracking-wide text-muted-foreground lg:grid">
                            <span>Day</span>
                            <span>Start</span>
                            <span>End</span>
                            <span>Consultation</span>
                            <span>Availability</span>
                            <span>Active</span>
                            <span />
                        </div>

                        <div
                            v-for="(schedule, index) in form.schedules"
                            :key="index"
                            class="grid gap-3 rounded-lg border p-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.1fr)_minmax(0,1fr)_auto_auto] lg:items-start"
                            :class="isOverlapping(index) ? 'border-amber-400 bg-amber-50/50 dark:bg-amber-950/20' : 'border-border bg-muted/20'"
                        >
                            <FormField label="Day" class="lg:hidden" :error="scheduleError(index, 'day_of_week')">
                                <template #default="{ id, describedBy, invalid }">
                                    <Select :id="id" v-model="schedule.day_of_week" :options="dayOptions" :invalid="invalid" :aria-describedby="describedBy" size="sm" />
                                </template>
                            </FormField>
                            <Select v-model="schedule.day_of_week" :options="dayOptions" size="sm" class="hidden lg:block" :aria-label="`Day for slot ${index + 1}`" />

                            <FormField label="Start" class="lg:hidden" :error="scheduleError(index, 'start_time')">
                                <template #default="{ id, describedBy, invalid }">
                                    <Input :id="id" v-model="schedule.start_time" type="time" step="60" :invalid="invalid" :aria-describedby="describedBy" size="sm" />
                                </template>
                            </FormField>
                            <Input v-model="schedule.start_time" type="time" step="60" size="sm" class="hidden lg:block" :aria-label="`Start time for slot ${index + 1}`" />

                            <FormField label="End" class="lg:hidden" :error="scheduleError(index, 'end_time')">
                                <template #default="{ id, describedBy, invalid }">
                                    <Input :id="id" v-model="schedule.end_time" type="time" step="60" :invalid="invalid" :aria-describedby="describedBy" size="sm" />
                                </template>
                            </FormField>
                            <Input v-model="schedule.end_time" type="time" step="60" size="sm" class="hidden lg:block" :aria-label="`End time for slot ${index + 1}`" />

                            <Select v-model="schedule.consultation_type" :options="consultationTypeOptions" size="sm" :aria-label="`Consultation type for slot ${index + 1}`" />

                            <Select v-model="schedule.availability_status" :options="availabilityOptions" size="sm" :aria-label="`Availability for slot ${index + 1}`" />

                            <div class="flex items-center gap-2 lg:pt-1.5">
                                <Switch v-model="schedule.is_active" size="sm" />
                            </div>

                            <div class="flex items-center gap-2 lg:pt-1">
                                <Button variant="ghost" size="icon-sm" @click="removeSchedule(index)">
                                    <Trash2 class="size-4 text-red-500" />
                                </Button>
                            </div>

                            <p
                                v-if="scheduleError(index, 'day_of_week') || scheduleError(index, 'start_time') || scheduleError(index, 'end_time') || scheduleError(index, 'consultation_type') || scheduleError(index, 'availability_status')"
                                class="text-xs text-red-600 lg:col-span-7 dark:text-red-400"
                            >
                                {{ scheduleError(index, 'day_of_week') ?? scheduleError(index, 'start_time') ?? scheduleError(index, 'end_time') ?? scheduleError(index, 'consultation_type') ?? scheduleError(index, 'availability_status') }}
                            </p>

                            <p v-else-if="isOverlapping(index)" class="text-xs text-amber-700 lg:col-span-7 dark:text-amber-400">
                                This slot overlaps another entry for the same day.
                            </p>
                        </div>
                    </div>

                    <div v-if="form.schedules.length > 0" class="mt-4 flex flex-wrap items-center gap-2">
                        <Button variant="outline" size="sm" @click="addSchedule">
                            <Plus class="size-4" />
                            Add slot
                        </Button>
                        <span class="text-xs text-muted-foreground">
                            {{ form.schedules.length }} row{{ form.schedules.length === 1 ? '' : 's' }} — {{ activeScheduleCount }} active
                        </span>
                    </div>
                </CollapsibleSection>

                <!-- 3. SEO metadata -->
                <CollapsibleSection
                    title="SEO metadata"
                    description="Search engine and social sharing metadata for the doctor's public profile."
                    icon="3"
                    :invalid="hasErrorsWith('seo.')"
                >
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormField label="Meta title" :error="seoError('meta_title')" hint="Recommended: under 60 characters." class="sm:col-span-2">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.seo.meta_title" :invalid="invalid" :aria-describedby="describedBy" placeholder="Dr. Jane Doe — Cardiologist | AMZ Hospital" />
                            </template>
                        </FormField>

                        <FormField label="Meta description" :error="seoError('meta_description')" class="sm:col-span-2">
                            <template #default="{ id, describedBy, invalid }">
                                <Textarea :id="id" v-model="form.seo.meta_description" :rows="2" :invalid="invalid" :aria-describedby="describedBy" placeholder="Book an appointment with Dr. Jane Doe, consultant cardiologist at AMZ Hospital, Chattogram." />
                            </template>
                        </FormField>

                        <FormField label="Meta keywords" :error="seoError('meta_keywords')" hint="Comma separated.">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.seo.meta_keywords" :invalid="invalid" :aria-describedby="describedBy" placeholder="cardiologist, heart specialist, AMZ Hospital" />
                            </template>
                        </FormField>

                        <FormField label="Canonical URL" :error="seoError('canonical_url')">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.seo.canonical_url" :invalid="invalid" :aria-describedby="describedBy" placeholder="https://amzhospital.com/doctors/dr-jane-doe" />
                            </template>
                        </FormField>

                        <FormField label="Robots" :error="seoError('robots')">
                            <template #default="{ id, describedBy, invalid }">
                                <Select :id="id" v-model="form.seo.robots" :options="robotsOptions" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Open Graph type" :error="seoError('og_type')">
                            <template #default="{ id, describedBy, invalid }">
                                <Select :id="id" v-model="form.seo.og_type" :options="ogTypeOptions" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="OG title" :error="seoError('og_title')">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.seo.og_title" :invalid="invalid" :aria-describedby="describedBy" placeholder="Dr. Jane Doe | AMZ Hospital" />
                            </template>
                        </FormField>

                        <FormField label="OG image" :error="seoError('og_image')">
                            <MediaUploader
                                subject-type="seo"
                                :subject-id="form.seo.id || null"
                                collection="og"
                                label="Open Graph image"
                                @update:url="form.seo.og_image = $event"
                            />
                            <input type="hidden" v-model="form.seo.og_image" />
                        </FormField>

                        <FormField label="OG description" :error="seoError('og_description')" class="sm:col-span-2">
                            <template #default="{ id, describedBy, invalid }">
                                <Textarea :id="id" v-model="form.seo.og_description" :rows="2" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Twitter card" :error="seoError('twitter_card')">
                            <template #default="{ id, describedBy, invalid }">
                                <Select :id="id" v-model="form.seo.twitter_card" :options="twitterCardOptions" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Twitter image" :error="seoError('twitter_image')">
                            <MediaUploader
                                subject-type="seo"
                                :subject-id="form.seo.id || null"
                                collection="twitter"
                                label="Twitter card image"
                                @update:url="form.seo.twitter_image = $event"
                            />
                            <input type="hidden" v-model="form.seo.twitter_image" />
                        </FormField>

                        <FormField label="Twitter title" :error="seoError('twitter_title')">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.seo.twitter_title" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Twitter description" :error="seoError('twitter_description')">
                            <template #default="{ id, describedBy, invalid }">
                                <Input :id="id" v-model="form.seo.twitter_description" :invalid="invalid" :aria-describedby="describedBy" />
                            </template>
                        </FormField>

                        <FormField label="Structured data (JSON-LD)" :error="seoError('schema_json')" hint="Must be valid JSON." class="sm:col-span-2">
                            <template #default="{ id, describedBy, invalid }">
                                <Textarea :id="id" v-model="form.seo.schema_json" :rows="4" :invalid="invalid" :aria-describedby="describedBy" class="font-mono text-xs" />
                            </template>
                        </FormField>
                    </div>
                </CollapsibleSection>

                <!-- Sticky action bar -->
                <div class="sticky bottom-0 -mx-4 border-t border-border bg-background/85 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
                    <div class="flex items-center justify-between gap-3">
                        <p v-if="form.isDirty" class="text-xs text-amber-600 dark:text-amber-400">You have unsaved changes.</p>
                        <p v-else class="text-xs text-muted-foreground">All changes saved.</p>

                        <div class="flex items-center gap-2">
                            <Button variant="ghost" href="/admin/doctors">Cancel</Button>
                            <Button :loading="form.processing" @click="submit">
                                <ShieldCheck class="size-4" />
                                {{ isEditing ? 'Save changes' : 'Create doctor' }}
                            </Button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
            <datalist id="expertise-icon-names">
            <option value="heart"></option>
            <option value="stethoscope"></option>
            <option value="brain"></option>
            <option value="bone"></option>
            <option value="baby"></option>
            <option value="sparkles"></option>
            <option value="shield"></option>
            <option value="bolt"></option>
            <option value="users"></option>
            <option value="activity"></option>
            <option value="heart-pulse"></option>
        </datalist>
    </AdminLayout>
</template>
