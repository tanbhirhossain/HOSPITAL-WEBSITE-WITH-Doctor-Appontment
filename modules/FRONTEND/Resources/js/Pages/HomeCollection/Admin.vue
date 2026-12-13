<script setup lang="ts">
import AdminLayout from '../../../../../CORE/Resources/js/Layouts/AdminLayout.vue'
import Badge from '../../../../../CORE/Resources/js/Components/ui/Badge.vue'
import Button from '../../../../../CORE/Resources/js/Components/ui/Button.vue'
import ConfirmDialog from '../../../../../CORE/Resources/js/Components/ui/ConfirmDialog.vue'
import Dropdown from '../../../../../CORE/Resources/js/Components/ui/Dropdown.vue'
import DropdownItem from '../../../../../CORE/Resources/js/Components/ui/DropdownItem.vue'
import Modal from '../../../../../CORE/Resources/js/Components/ui/Modal.vue'
import PageHeader from '../../../../../CORE/Resources/js/Components/ui/PageHeader.vue'
import { toast } from '../../../../../CORE/Resources/js/Composables/useToast'
import { usePermission } from '../../../../../CORE/Resources/js/Composables/usePermission'
import { Head, router } from '@inertiajs/vue3'
import {
    CheckCircle2,
    ClipboardList,
    Clock,
    MapPin,
    MoreHorizontal,
    Phone,
    RefreshCw,
    Search,
    Undo2,
    XCircle,
} from 'lucide-vue-next'
import { computed, ref } from 'vue'

type Status = 'pending' | 'confirmed' | 'completed' | 'cancelled' | 'rejected'

interface HomeCollectionRow {
    id: number
    reference: string
    name: string
    phone: string
    email: string | null
    age: number | null
    gender: string | null
    address: string
    area: string | null
    city: string
    date: string | null
    date_human: string | null
    slot: string
    slot_label: string
    test_type: string | null
    test_label: string | null
    notes: string | null
    status: Status
    admin_note: string | null
    rejection_reason: string | null
    created_at_human: string | null
    notified_at: string | null
    patient_notified: boolean
    can_confirm: boolean
    can_complete: boolean
    can_reject: boolean
}

const { can } = usePermission()

const props = defineProps<{
    requests: {
        data: HomeCollectionRow[]
        current_page: number
        last_page: number
        total: number
        per_page: number
        links: { url: string | null; label: string; active: boolean }[]
    }
    counts: { pending: number; confirmed: number; completed: number; today: number }
    filters: { search: string; status: string; from: string; to: string }
    statuses: { value: string; label: string }[]
}>()

const TONE: Record<Status, 'success' | 'info' | 'danger' | 'neutral' | 'warning'> = {
    pending: 'warning',
    confirmed: 'info',
    completed: 'success',
    cancelled: 'neutral',
    rejected: 'danger',
}

const acting = ref(false)
const search = ref(props.filters.search)
const status = ref(props.filters.status)

function applyFilters(): void {
    router.get(
        '/admin/home-collections',
        { search: search.value || undefined, status: status.value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    )
}

function setStatus(value: string): void {
    status.value = value
    applyFilters()
}

function move(row: HomeCollectionRow, url: string, message: string, payload: Record<string, unknown> = {}): void {
    if (acting.value) return
    acting.value = true

    router.patch(url, payload, {
        preserveScroll: true,
        onSuccess: () => toast.success({ title: message }),
        onError: (errors) => {
            const first = Object.values(errors)[0]
            toast.error({ title: typeof first === 'string' ? first : 'That change was not possible.' })
        },
        onFinish: () => (acting.value = false),
    })
}

/* ----------------------------- reject flow ----------------------------- */
const rejectOpen = ref(false)
const rejectRow = ref<HomeCollectionRow | null>(null)
const rejectReason = ref('')

function openReject(row: HomeCollectionRow): void {
    rejectRow.value = row
    rejectReason.value = ''
    rejectOpen.value = true
}

function submitReject(): void {
    const row = rejectRow.value
    if (!row) return

    acting.value = true

    router.patch(
        `/admin/home-collections/${row.id}/reject`,
        { reason: rejectReason.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                toast.success({ title: 'Request rejected' })
                rejectOpen.value = false
                rejectRow.value = null
            },
            onError: (errors) => {
                const first = Object.values(errors)[0]
                toast.error({ title: typeof first === 'string' ? first : 'Please give a reason.' })
            },
            onFinish: () => (acting.value = false),
        },
    )
}

/* ----------------------------- detail panel ---------------------------- */
const detail = ref<HomeCollectionRow | null>(null)

const filtered = computed(() => props.requests.data.length)

function resend(row: HomeCollectionRow): void {
    if (acting.value) return
    acting.value = true

    router.post(
        `/admin/home-collections/${row.id}/renotify`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success({ title: 'Notification re-sent' }),
            onFinish: () => (acting.value = false),
        },
    )
}
</script>

<template>
    <AdminLayout>
        <Head title="Home Sample Collections" />

        <PageHeader
            title="Home Sample Collections"
            description="Requests from the public form. Confirm one once a phlebotomist is assigned — the patient is told only after that."
            :breadcrumbs="[{ title: 'FRONTEND' }, { title: 'Home collections' }]"
        >
            <template #actions>
                <Button variant="outline" href="/blood/home-collections">View public page</Button>
            </template>
        </PageHeader>

        <!-- summary -->
        <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <button
                type="button"
                class="rounded-xl border border-border bg-card p-4 text-left transition hover:border-amber-300"
                :class="status === 'pending' ? 'border-amber-400 ring-1 ring-amber-200' : ''"
                @click="setStatus('pending')"
            >
                <div class="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <Clock class="size-3.5" /> Awaiting review
                </div>
                <div class="mt-1 text-2xl font-semibold text-foreground">{{ counts.pending }}</div>
            </button>

            <button
                type="button"
                class="rounded-xl border border-border bg-card p-4 text-left transition hover:border-sky-300"
                :class="status === 'confirmed' ? 'border-sky-400 ring-1 ring-sky-200' : ''"
                @click="setStatus('confirmed')"
            >
                <div class="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <ClipboardList class="size-3.5" /> Confirmed
                </div>
                <div class="mt-1 text-2xl font-semibold text-foreground">{{ counts.confirmed }}</div>
            </button>

            <button
                type="button"
                class="rounded-xl border border-border bg-card p-4 text-left transition hover:border-emerald-300"
                :class="status === 'completed' ? 'border-emerald-400 ring-1 ring-emerald-200' : ''"
                @click="setStatus('completed')"
            >
                <div class="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <CheckCircle2 class="size-3.5" /> Completed
                </div>
                <div class="mt-1 text-2xl font-semibold text-foreground">{{ counts.completed }}</div>
            </button>

            <div class="rounded-xl border border-border bg-card p-4">
                <div class="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                    <MapPin class="size-3.5" /> Visiting today
                </div>
                <div class="mt-1 text-2xl font-semibold text-foreground">{{ counts.today }}</div>
            </div>
        </div>

        <!-- toolbar -->
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <div class="relative flex-1 min-w-[220px]">
                <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search by name, phone, reference or address…"
                    class="h-9 w-full rounded-md border border-input bg-background pl-9 pr-3 text-sm text-foreground"
                    @keyup.enter="applyFilters"
                />
            </div>

            <select
                v-model="status"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground"
                @change="applyFilters"
            >
                <option value="">All statuses</option>
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>

            <Button variant="outline" @click="applyFilters">Filter</Button>
        </div>

        <!-- list -->
        <div v-if="filtered" class="overflow-hidden rounded-xl border border-border bg-card">
            <div
                v-for="row in requests.data"
                :key="row.id"
                class="flex flex-wrap items-start gap-4 border-b border-border p-4 last:border-b-0 transition hover:bg-accent/40"
            >
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="truncate text-sm font-semibold text-foreground hover:underline"
                            @click="detail = row"
                        >
                            {{ row.name }}
                        </button>
                        <Badge :tone="TONE[row.status]" dot>{{ row.status }}</Badge>
                        <span v-if="!row.patient_notified && row.status === 'confirmed'" class="text-[11px] text-amber-700">
                            patient not notified
                        </span>
                        <span v-if="!row.notified_at" class="text-[11px] text-red-600">front desk not alerted</span>
                    </div>

                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
                        <span class="font-mono">{{ row.reference }}</span>
                        <span class="inline-flex items-center gap-1"><Phone class="size-3" />{{ row.phone }}</span>
                        <span>{{ row.date_human ?? 'No date' }} · {{ row.slot_label }}</span>
                    </div>

                    <div class="mt-1 flex items-start gap-1.5 text-xs text-muted-foreground">
                        <MapPin class="mt-0.5 size-3 shrink-0" />
                        <span class="truncate">{{ row.address }}<template v-if="row.area">, {{ row.area }}</template></span>
                    </div>

                    <div v-if="row.test_label || row.notes" class="mt-1 truncate text-xs text-muted-foreground">
                        {{ row.test_label ?? 'Tests not specified' }}<template v-if="row.notes"> — {{ row.notes }}</template>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button
                        v-if="row.can_confirm && can('home-collection.confirm')"
                        size="sm"
                        :loading="acting"
                        @click="move(row, `/admin/home-collections/${row.id}/confirm`, `Confirmed ${row.reference}`)"
                    >
                        Confirm
                    </Button>

                    <Button
                        v-if="row.can_complete && can('home-collection.complete')"
                        size="sm"
                        variant="outline"
                        @click="move(row, `/admin/home-collections/${row.id}/complete`, `Completed ${row.reference}`)"
                    >
                        Mark completed
                    </Button>

                    <Dropdown align="right">
                        <template #trigger="{ toggle }">
                            <Button variant="ghost" size="icon-sm" aria-label="Row actions" @click="toggle">
                                <MoreHorizontal class="size-4" />
                            </Button>
                        </template>

                        <DropdownItem @click="detail = row">View details</DropdownItem>

                        <DropdownItem v-if="row.can_reject && can('home-collection.reject')" @click="openReject(row)">
                            <XCircle class="size-4 text-red-600" /> Reject request
                        </DropdownItem>

                        <DropdownItem
                            v-if="(row.status === 'pending' || row.status === 'confirmed') && can('home-collection.update')"
                            @click="move(row, `/admin/home-collections/${row.id}/cancel`, 'Request cancelled')"
                        >
                            <Undo2 class="size-4 text-muted-foreground" /> Cancel
                        </DropdownItem>

                        <DropdownItem v-if="can('home-collection.update')" @click="resend(row)">
                            <RefreshCw class="size-4 text-muted-foreground" /> Re-send alert
                        </DropdownItem>
                    </Dropdown>
                </div>
            </div>
        </div>

        <div v-else class="rounded-xl border border-dashed border-border bg-card p-12 text-center">
            <ClipboardList class="mx-auto size-8 text-muted-foreground/50" />
            <p class="mt-3 text-sm font-medium text-foreground">No requests yet</p>
            <p class="mt-1 text-sm text-muted-foreground">
                Requests sent from the public home collection form will appear here.
            </p>
        </div>

        <!-- pagination -->
        <div v-if="requests.last_page > 1" class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted-foreground">
                Showing page {{ requests.current_page }} of {{ requests.last_page }} · {{ requests.total }} requests
            </p>
            <div class="flex flex-wrap gap-1">
                <template v-for="link in requests.links" :key="link.label">
                    <a
                        v-if="link.url"
                        :href="link.url"
                        class="rounded-md border px-3 py-1.5 text-xs"
                        :class="link.active ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-border text-muted-foreground hover:bg-accent'"
                        v-html="link.label"
                    />
                    <span v-else class="rounded-md border border-border px-3 py-1.5 text-xs text-muted-foreground/40" v-html="link.label" />
                </template>
            </div>
        </div>

        <!-- detail modal -->
        <Modal :open="!!detail" title="Request details" @close="detail = null">
            <div v-if="detail" class="space-y-3 p-5 text-sm">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-sm text-foreground">{{ detail.reference }}</span>
                    <Badge :tone="TONE[detail.status]" dot>{{ detail.status }}</Badge>
                </div>

                <dl class="grid grid-cols-3 gap-x-3 gap-y-2">
                    <dt class="text-muted-foreground">Name</dt><dd class="col-span-2 font-medium">{{ detail.name }}</dd>
                    <dt class="text-muted-foreground">Phone</dt><dd class="col-span-2">{{ detail.phone }}</dd>
                    <dt class="text-muted-foreground">Email</dt><dd class="col-span-2">{{ detail.email || '—' }}</dd>
                    <dt class="text-muted-foreground">Age / sex</dt>
                    <dd class="col-span-2">{{ detail.age ?? '—' }} / {{ detail.gender || '—' }}</dd>
                    <dt class="text-muted-foreground">Address</dt>
                    <dd class="col-span-2">{{ detail.address }}<template v-if="detail.area">, {{ detail.area }}</template>, {{ detail.city }}</dd>
                    <dt class="text-muted-foreground">Preferred</dt>
                    <dd class="col-span-2">{{ detail.date_human }} · {{ detail.slot_label }}</dd>
                    <dt class="text-muted-foreground">Tests</dt><dd class="col-span-2">{{ detail.test_label || 'Not specified' }}</dd>
                    <dt class="text-muted-foreground">Notes</dt><dd class="col-span-2">{{ detail.notes || '—' }}</dd>
                    <dt class="text-muted-foreground">Requested</dt><dd class="col-span-2">{{ detail.created_at_human }}</dd>
                    <dt class="text-muted-foreground">Patient told</dt>
                    <dd class="col-span-2">{{ detail.patient_notified ? 'Yes' : 'Not yet' }}</dd>
                    <template v-if="detail.rejection_reason">
                        <dt class="text-muted-foreground">Rejected</dt>
                        <dd class="col-span-2 text-red-700">{{ detail.rejection_reason }}</dd>
                    </template>
                </dl>
            </div>

            <template #footer>
                <Button variant="ghost" @click="detail = null">Close</Button>
                <Button
                    v-if="detail?.can_confirm && can('home-collection.confirm')"
                    :loading="acting"
                    @click="move(detail!, `/admin/home-collections/${detail!.id}/confirm`, `Confirmed ${detail!.reference}`); detail = null"
                >
                    Confirm visit
                </Button>
            </template>
        </Modal>

        <!-- reject modal -->
        <Modal
            :open="rejectOpen"
            title="Reject this request?"
            :description="rejectRow ? `This cancels the visit for ${rejectRow.name}. The reason is kept on the record.` : ''"
            @close="rejectOpen = false"
        >
            <div class="space-y-3 p-5">
                <label class="text-sm font-medium text-foreground">Reason</label>
                <textarea
                    v-model="rejectReason"
                    rows="3"
                    placeholder="Outside our service area, patient asked to cancel…"
                    class="w-full rounded-md border border-input bg-background p-3 text-sm text-foreground"
                />
            </div>

            <template #footer>
                <Button variant="ghost" :disabled="acting" @click="rejectOpen = false">Keep it</Button>
                <Button variant="destructive" :loading="acting" @click="submitReject">Reject request</Button>
            </template>
        </Modal>
    </AdminLayout>
</template>
