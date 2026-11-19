<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpRight, Minus } from '@lucide/vue';
import { computed } from 'vue';
import { adminIcon } from '@/lib/admin-icons';
import { cn } from '@/lib/utils';
import type { DashboardKpi } from '@/types/admin-dashboard';

// CMP-ADM-KPI: icon tile, corner arrow, light-weight value, overline label, delta line. The whole
// card is the link to the filtered list; a zero is "—" with a helper line instead of a bare 0.
// `featured` paints the one lead KPI on the dusk gradient so the row has a clear first read.
const props = defineProps<{ kpi: DashboardKpi; featured?: boolean }>();

const icon = computed(() => adminIcon(props.kpi.icon));
const direction = computed(() => props.kpi.delta?.direction ?? 'flat');
const deltaTone = computed(() => {
    if (props.featured) {
        return {
            up: 'text-success-200',
            down: 'text-error-200',
            flat: 'text-white/70',
        }[direction.value];
    }

    return {
        up: 'text-success',
        down: 'text-destructive',
        flat: 'text-muted-foreground',
    }[direction.value];
});
const deltaIcon = computed(
    () => ({ up: ArrowUp, down: ArrowDown, flat: Minus })[direction.value],
);
</script>

<template>
    <component
        :is="kpi.href ? Link : 'div'"
        :href="kpi.href ?? undefined"
        :class="
            cn(
                'group relative flex min-h-44 flex-col overflow-hidden rounded-2xl p-5',
                featured
                    ? 'bg-teal-950 text-white'
                    : 'border bg-card text-card-foreground admin-elevation',
                kpi.href &&
                    'admin-elevation-hover focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
            )
        "
        :style="
            featured ? { backgroundImage: 'var(--gradient-dusk)' } : undefined
        "
    >
        <span
            v-if="featured"
            class="pointer-events-none absolute -top-16 -right-16 size-48 rounded-full bg-teal-400/15 blur-2xl"
            aria-hidden="true"
        />

        <div class="relative flex items-start justify-between">
            <span
                :class="
                    cn(
                        'flex size-10 items-center justify-center rounded-xl',
                        featured
                            ? 'bg-white/10 text-white ring-1 ring-white/15'
                            : 'bg-secondary text-primary',
                    )
                "
            >
                <component :is="icon" class="size-5" aria-hidden="true" />
            </span>
            <ArrowUpRight
                v-if="kpi.href"
                :class="
                    cn(
                        'size-4 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5',
                        featured
                            ? 'text-white/60 group-hover:text-white'
                            : 'text-muted-foreground group-hover:text-foreground',
                    )
                "
                aria-hidden="true"
            />
        </div>

        <p
            :class="
                cn(
                    'relative mt-5 font-display text-[2.5rem]/none font-light tracking-tight tabular-nums',
                    kpi.value === null &&
                        (featured
                            ? 'text-white/40'
                            : 'text-muted-foreground/50'),
                )
            "
        >
            {{ kpi.value ?? '—' }}
            <span v-if="kpi.value === null" class="sr-only">
                (nothing to show yet)
            </span>
        </p>
        <p
            :class="
                cn(
                    'relative mt-2 text-overline tracking-[0.16em] uppercase',
                    featured ? 'text-teal-200' : 'text-muted-foreground',
                )
            "
        >
            {{ kpi.label }}
        </p>

        <div class="relative mt-auto flex items-center gap-x-2 pt-4 text-xs">
            <span
                v-if="kpi.delta"
                :class="
                    cn('inline-flex items-center gap-1 font-medium', deltaTone)
                "
            >
                <component
                    :is="deltaIcon"
                    class="size-3.5"
                    aria-hidden="true"
                />
                {{ kpi.delta.text }}
            </span>
            <span
                v-else-if="kpi.helper"
                :class="featured ? 'text-white/70' : 'text-muted-foreground'"
            >
                {{ kpi.helper }}
            </span>
        </div>
    </component>
</template>
