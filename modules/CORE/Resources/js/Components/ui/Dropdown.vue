<script setup lang="ts">
import { cn } from '../../Utils/cn';
import { onClickOutside, onKeyStroke } from '@vueuse/core';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

/**
 * Anchored menu teleported to <body> so table overflow (and any other
 * clipping ancestor) cannot crop it. Positions with `fixed` against the
 * trigger and flips above when there is not enough room below.
 */
const props = withDefaults(
    defineProps<{
        align?: 'left' | 'right';
        width?: string;
    }>(),
    { align: 'right', width: 'w-44' },
);

const open = ref(false);
const openUp = ref(false);
const root = ref<HTMLElement | null>(null);
const menu = ref<HTMLElement | null>(null);
const menuStyle = ref<Record<string, string>>({});

onClickOutside(root, () => (open.value = false), { ignore: [menu] });
onKeyStroke('Escape', () => (open.value = false));

function toggle(): void {
    open.value = !open.value;
}

function place(): void {
    const trigger = root.value;

    if (!trigger) {
        return;
    }

    const rect = trigger.getBoundingClientRect();
    const pad = 8;
    const gap = 4;
    const estimated = menu.value?.offsetHeight || 280;
    const spaceBelow = window.innerHeight - rect.bottom - pad;
    const spaceAbove = rect.top - pad;

    openUp.value = spaceBelow < estimated && spaceAbove > spaceBelow;

    const style: Record<string, string> = {
        position: 'fixed',
        zIndex: '80',
    };

    if (openUp.value) {
        style.bottom = `${window.innerHeight - rect.top + gap}px`;
        style.top = 'auto';
        style.maxHeight = `${Math.max(120, spaceAbove)}px`;
    } else {
        style.top = `${rect.bottom + gap}px`;
        style.bottom = 'auto';
        style.maxHeight = `${Math.max(120, spaceBelow)}px`;
    }

    if (props.align === 'right') {
        style.right = `${Math.max(pad, window.innerWidth - rect.right)}px`;
        style.left = 'auto';
    } else {
        style.left = `${Math.max(pad, rect.left)}px`;
        style.right = 'auto';
    }

    menuStyle.value = style;
}

watch(open, async (isOpen) => {
    if (!isOpen) {
        return;
    }

    await nextTick();
    place();
    await nextTick();
    place();
});

function onViewportChange(): void {
    if (open.value) {
        place();
    }
}

onMounted(() => {
    window.addEventListener('resize', onViewportChange);
    window.addEventListener('scroll', onViewportChange, true);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', onViewportChange);
    window.removeEventListener('scroll', onViewportChange, true);
});

defineExpose({ close: () => (open.value = false) });
</script>

<template>
    <div ref="root" class="relative inline-flex">
        <slot name="trigger" :open="open" :toggle="toggle" />

        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="scale-95 opacity-0"
                leave-active-class="transition duration-100 ease-in"
                leave-to-class="scale-95 opacity-0"
            >
                <div
                    v-if="open"
                    ref="menu"
                    :class="
                        cn(
                            'overflow-x-hidden overflow-y-auto rounded-xl border border-border bg-popover p-1 shadow-xl',
                            width,
                            openUp
                                ? align === 'right'
                                    ? 'origin-bottom-right'
                                    : 'origin-bottom-left'
                                : align === 'right'
                                  ? 'origin-top-right'
                                  : 'origin-top-left',
                        )
                    "
                    :style="menuStyle"
                    role="menu"
                    @click="open = false"
                >
                    <slot />
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
