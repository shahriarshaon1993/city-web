<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { useId } from 'vue';
import { cn } from '@/lib/utils';

// 12.2: every widget is a card with a title (16 px Manrope 500), an optional filter and a "View all" link.
defineProps<{
    title: string;
    viewAllHref?: string;
    viewAllLabel?: string;
    class?: string;
}>();

const headingId = useId();
</script>

<template>
    <section
        :aria-labelledby="headingId"
        :class="
            cn(
                'flex min-w-0 flex-col rounded-2xl border bg-card p-5 admin-elevation md:p-6',
                $props.class,
            )
        "
    >
        <header
            class="mb-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2"
        >
            <h2
                :id="headingId"
                class="font-display text-base/7 font-medium tracking-tight"
            >
                {{ title }}
            </h2>
            <div class="flex items-center gap-3">
                <slot name="filter" />
                <Link
                    v-if="viewAllHref"
                    :href="viewAllHref"
                    class="inline-flex items-center gap-1 rounded-sm text-sm font-medium text-primary transition-colors hover:text-primary-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    {{ viewAllLabel ?? 'View all' }}
                    <ArrowRight class="size-3.5" aria-hidden="true" />
                </Link>
            </div>
        </header>
        <slot />
    </section>
</template>
