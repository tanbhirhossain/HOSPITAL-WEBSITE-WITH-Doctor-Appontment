<script setup lang="ts">
import { cn } from '../../Utils/cn';
import type { SelectOption } from '../../Types';
import { ChevronDown, Search } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * Searchable single-select used across the admin panel.
 *
 * Typing filters the option list. The emitted value stays a string so existing
 * v-model bindings keep working the same way the native <select> did.
 */
const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        options: SelectOption[];
        placeholder?: string;
        invalid?: boolean;
        disabled?: boolean;
        searchable?: boolean;
        searchPlaceholder?: string;
    }>(),
    {
        modelValue: '',
        placeholder: 'Select…',
        invalid: false,
        disabled: false,
        searchable: true,
        searchPlaceholder: 'Search…',
    },
);

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const open = ref(false);
const query = ref('');
const root = ref<HTMLElement | null>(null);
const searchEl = ref<HTMLInputElement | null>(null);
const highlight = ref(0);

const selected = computed(
    () => props.options.find((option) => String(option.value) === String(props.modelValue ?? '')) ?? null,
);

const filtered = computed(() => {
    const needle = query.value.trim().toLowerCase();
    if (!needle) {
        return props.options;
    }

    return props.options.filter((option) => String(option.label).toLowerCase().includes(needle));
});

watch(filtered, (rows) => {
    highlight.value = rows.length === 0 ? 0 : Math.min(highlight.value, rows.length - 1);
});

function close(): void {
    open.value = false;
    query.value = '';
}

function toggle(): void {
    if (props.disabled) {
        return;
    }
    open.value = !open.value;
    if (open.value) {
        query.value = '';
        highlight.value = Math.max(
            0,
            filtered.value.findIndex((option) => String(option.value) === String(props.modelValue ?? '')),
        );
        void nextTick(() => searchEl.value?.focus());
    }
}

function choose(option: SelectOption): void {
    if (option.disabled) {
        return;
    }
    emit('update:modelValue', String(option.value));
    close();
}

function onDocumentPointer(event: MouseEvent): void {
    if (root.value && !root.value.contains(event.target as Node)) {
        close();
    }
}

function onKey(event: KeyboardEvent): void {
    if (props.disabled) {
        return;
    }

    if (!open.value) {
        if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            toggle();
        }
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        close();
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        highlight.value = Math.min(highlight.value + 1, Math.max(filtered.value.length - 1, 0));
        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        highlight.value = Math.max(highlight.value - 1, 0);
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        const option = filtered.value[highlight.value];
        if (option) {
            choose(option);
        }
    }
}

onMounted(() => document.addEventListener('mousedown', onDocumentPointer));
onBeforeUnmount(() => document.removeEventListener('mousedown', onDocumentPointer));
</script>

<template>
    <div ref="root" class="relative" @keydown="onKey">
        <button
            type="button"
            :disabled="disabled"
            :class="
                cn(
                    'flex h-9 w-full items-center justify-between gap-2 rounded-lg border bg-background px-3 text-left text-sm shadow-sm transition',
                    'focus:outline-none focus:ring-2 focus:ring-offset-0',
                    invalid
                        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/25'
                        : 'border-input focus:border-brand-500 focus:ring-brand-500/25',
                    disabled ? 'cursor-not-allowed bg-muted opacity-60' : 'cursor-pointer',
                )
            "
            :aria-expanded="open"
            aria-haspopup="listbox"
            @click="toggle"
        >
            <span :class="selected ? 'truncate text-foreground' : 'truncate text-muted-foreground'">
                {{ selected?.label || placeholder }}
            </span>
            <ChevronDown class="size-4 shrink-0 text-muted-foreground" :class="open ? 'rotate-180' : ''" />
        </button>

        <div
            v-if="open"
            class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-input bg-popover text-popover-foreground shadow-lg"
            role="listbox"
        >
            <div v-if="searchable" class="flex items-center gap-2 border-b px-2 py-1.5">
                <Search class="size-3.5 shrink-0 text-muted-foreground" />
                <input
                    ref="searchEl"
                    v-model="query"
                    type="search"
                    :placeholder="searchPlaceholder"
                    class="h-7 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    autocomplete="off"
                />
            </div>
            <ul class="max-h-56 overflow-y-auto py-1">
                <li v-if="filtered.length === 0" class="px-3 py-2 text-sm text-muted-foreground">No matches</li>
                <li
                    v-for="(option, index) in filtered"
                    :key="String(option.value) + '-' + index"
                    :class="
                        cn(
                            'cursor-pointer px-3 py-1.5 text-sm',
                            option.disabled ? 'cursor-not-allowed opacity-50' : 'hover:bg-muted',
                            index === highlight ? 'bg-muted' : '',
                            String(option.value) === String(modelValue ?? '') ? 'font-medium' : '',
                        )
                    "
                    role="option"
                    :aria-selected="String(option.value) === String(modelValue ?? '')"
                    @mousedown.prevent="choose(option)"
                    @mouseenter="highlight = index"
                >
                    {{ option.label }}
                </li>
            </ul>
        </div>
    </div>
</template>
