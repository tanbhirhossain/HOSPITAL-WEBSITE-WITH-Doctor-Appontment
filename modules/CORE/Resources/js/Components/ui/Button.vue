<script setup lang="ts">
import { cn } from '../../Utils/cn';
import { Link } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed, useAttrs } from 'vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'outline' | 'ghost' | 'destructive' | 'link';
        size?: 'sm' | 'md' | 'lg' | 'icon' | 'icon-sm';
        type?: 'button' | 'submit' | 'reset';
        href?: string;
        loading?: boolean;
        disabled?: boolean;
    }>(),
    { variant: 'primary', size: 'md', type: 'button', loading: false, disabled: false },
);

const attrs = useAttrs();

const VARIANTS: Record<string, string> = {
    primary: 'bg-brand-600 text-white hover:bg-brand-700 shadow-sm',
    secondary: 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
    outline: 'border border-input bg-background hover:bg-muted',
    ghost: 'hover:bg-muted',
    destructive: 'bg-red-600 text-white hover:bg-red-700 shadow-sm',
    link: 'text-brand-700 underline-offset-4 hover:underline',
};

const SIZES: Record<string, string> = {
    sm: 'h-8 px-3 text-xs gap-1.5',
    md: 'h-9 px-4 text-sm gap-2',
    lg: 'h-10 px-5 text-sm gap-2',
    icon: 'h-9 w-9',
    'icon-sm': 'h-8 w-8',
};

const classes = computed(() =>
    cn(
        'inline-flex items-center justify-center rounded-lg font-medium transition-colors',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500/40',
        'disabled:pointer-events-none disabled:opacity-50',
        VARIANTS[props.variant],
        SIZES[props.size],
        attrs.class as string,
    ),
);

const restAttrs = computed(() => {
    const { class: _class, ...rest } = attrs as Record<string, unknown>;
    return rest;
});

const isDisabled = computed(() => props.disabled || props.loading);
</script>

<template>
    <Link v-if="href && !isDisabled" :href="href" :class="classes" v-bind="restAttrs">
        <slot />
    </Link>
    <button v-else :type="type" :class="classes" :disabled="isDisabled" v-bind="restAttrs">
        <Loader2 v-if="loading" class="size-4 animate-spin" />
        <slot />
    </button>
</template>
