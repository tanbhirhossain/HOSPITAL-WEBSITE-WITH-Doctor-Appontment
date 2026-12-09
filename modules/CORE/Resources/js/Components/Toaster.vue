<script setup lang="ts">
import { pauseToast, resumeToast, toast, useToasts } from '../Composables/useToast';
import { CheckCircle2, Info, TriangleAlert, X, XCircle } from 'lucide-vue-next';

const toasts = useToasts();

const VARIANTS = {
    success: {
        icon: CheckCircle2,
        ring: 'ring-emerald-500/30',
        bar: 'bg-emerald-500',
        iconClass: 'text-emerald-600',
        panel: 'border-emerald-200 bg-white',
    },
    error: {
        icon: XCircle,
        ring: 'ring-red-500/30',
        bar: 'bg-red-500',
        iconClass: 'text-red-600',
        panel: 'border-red-200 bg-white',
    },
    warning: {
        icon: TriangleAlert,
        ring: 'ring-amber-500/30',
        bar: 'bg-amber-500',
        iconClass: 'text-amber-600',
        panel: 'border-amber-200 bg-white',
    },
    info: {
        icon: Info,
        ring: 'ring-sky-500/30',
        bar: 'bg-sky-500',
        iconClass: 'text-sky-600',
        panel: 'border-sky-200 bg-white',
    },
    default: {
        icon: Info,
        ring: 'ring-neutral-300',
        bar: 'bg-neutral-700',
        iconClass: 'text-neutral-600',
        panel: 'border-neutral-200 bg-white',
    },
} as const;

function styleOf(variant: keyof typeof VARIANTS) {
    return VARIANTS[variant] ?? VARIANTS.default;
}
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-0 top-0 z-[200] flex flex-col items-center gap-2 p-4 sm:inset-x-auto sm:right-0 sm:items-end sm:p-6 print:hidden"
        role="region"
        aria-live="polite"
        aria-label="Notifications"
    >
        <TransitionGroup
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-3 opacity-0 sm:translate-x-6"
            leave-active-class="transition duration-200 ease-in absolute"
            leave-to-class="scale-95 opacity-0"
            move-class="transition duration-200"
        >
            <div
                v-for="item in toasts.items"
                :key="item.id"
                class="pointer-events-auto relative w-full max-w-sm overflow-hidden rounded-xl border shadow-xl ring-1"
                :class="[styleOf(item.variant).ring, styleOf(item.variant).panel]"
                role="status"
                @mouseenter="pauseToast(item.id)"
                @mouseleave="resumeToast(item.id, item.duration)"
            >
                <div class="flex items-start gap-3 p-4">
                    <component
                        :is="styleOf(item.variant).icon"
                        class="mt-0.5 size-5 shrink-0"
                        :class="styleOf(item.variant).iconClass"
                    />

                    <div class="min-w-0 flex-1">
                        <p class="text-sm leading-snug font-semibold text-neutral-950">{{ item.title }}</p>
                        <p v-if="item.description" class="mt-1 text-sm leading-snug text-neutral-600">
                            {{ item.description }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="-m-1 shrink-0 rounded-md p-1 text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-950"
                        aria-label="Dismiss notification"
                        @click="toast.dismiss(item.id)"
                    >
                        <X class="size-4" />
                    </button>
                </div>

                <div
                    class="h-1 origin-left"
                    :class="styleOf(item.variant).bar"
                    :style="{
                        animation: `toast-progress ${item.duration}ms linear forwards`,
                    }"
                />
            </div>
        </TransitionGroup>
    </div>
</template>
