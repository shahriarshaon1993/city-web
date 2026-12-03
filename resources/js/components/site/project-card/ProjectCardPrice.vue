<script setup lang="ts">
import { ArrowUpRight } from '@lucide/vue';
import { computed } from 'vue';
import { formatBdtCompact } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { ProjectCard } from '@/types/site';

// CMP-CARD-01 footer (DEC-46): hairline, then price-from only when the server
// sent one (AC-PROJ-01), else the muted note. The arrow is decoration
// (aria-hidden, not focusable): the card's only link stays the stretched name.
// The `action` slot takes the arrow's place (the Compare checkbox, 8.3).
const props = withDefaults(
    defineProps<{
        project: ProjectCard;
        tone?: 'surface' | 'media';
        compact?: boolean;
    }>(),
    { tone: 'surface', compact: false },
);

const media = computed(() => props.tone === 'media');
const hasPrice = computed(() => props.project.price_from_bdt !== null);

// The label already says "Price", so "Price on request" reads "On request".
const note = computed(() => {
    const text = (props.project.price_note ?? 'On request')
        .replace(/^price\s+/i, '')
        .trim();

    return text.charAt(0).toUpperCase() + text.slice(1);
});
</script>

<template>
    <div
        :class="
            cn(
                'flex items-end justify-between gap-4 border-t',
                compact ? 'pt-3' : 'pt-4',
                media ? 'border-white/20' : 'border-border',
            )
        "
    >
        <!-- Both states are a label line + a value line on the same bottom edge,
             so the hairline and baseline match across a row of cards. The
             value keeps line-height headroom: the ৳ glyph rises above the cap height. -->
        <p class="flex min-h-16 min-w-0 flex-col justify-end gap-2">
            <span
                :class="
                    cn(
                        'text-xs leading-4',
                        media ? 'text-white/70' : 'text-muted-foreground',
                    )
                "
            >
                {{ hasPrice ? 'Starting from' : 'Price' }}
            </span>
            <span
                v-if="hasPrice"
                :class="
                    cn(
                        'tabular font-display leading-snug',
                        compact ? 'text-lg font-medium' : 'text-price',
                    )
                "
            >
                {{ formatBdtCompact(project.price_from_bdt ?? 0) }}
            </span>
            <span
                v-else
                :class="
                    cn(
                        'leading-snug',
                        compact ? 'text-base' : 'text-lg',
                        media ? 'text-white/90' : 'text-muted-foreground',
                    )
                "
            >
                {{ note }}
            </span>
        </p>

        <slot name="action">
            <ArrowUpRight
                :class="
                    cn(
                        'card-arrow-icon mb-1 size-5 shrink-0',
                        media
                            ? 'text-white'
                            : 'text-muted-foreground group-hover/card:text-primary',
                    )
                "
                aria-hidden="true"
            />
        </slot>
    </div>
</template>
