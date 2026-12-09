<script setup>
function printNow() {
    window.print();
}
</script>

<template>
    <div class="min-h-screen bg-white p-8 text-neutral-950">
        <div class="mb-6 flex items-center justify-between print:hidden">
            <p class="text-sm font-semibold tracking-wide">AMZ Hospital Ltd.</p>
            <button
                type="button"
                class="rounded-md bg-neutral-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-neutral-800"
                @click="printNow"
            >
                Print / Save PDF
            </button>
        </div>
        <slot />
    </div>
</template>
