<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { CornerDownLeft, LoaderCircle, Search } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { paletteOpen } from '@/composables/useCommandPalette';
import { adminIcon } from '@/lib/admin-icons';
import { sendJson } from '@/lib/http';
import { search } from '@/routes/admin';
import type { PaletteGroup, PaletteItem } from '@/types';

// ADM-SCR-22 / CMP-ADM-CMDK: grouped results (Actions, Go to, Settings, Projects, Leads, News,
// Pages), recent items, arrow-key navigation, Enter opens. The server cuts every group down to
// the user's permissions; this component only renders what it is given.
const RECENT_KEY = 'admin-palette-recent';
const RECENT_MAX = 5;

const mac =
    typeof navigator !== 'undefined' &&
    /Mac|iPhone|iPad/.test(navigator.platform);

const query = ref('');
const groups = ref<PaletteGroup[]>([]);
const recent = ref<PaletteItem[]>([]);
const loading = ref(false);
const failed = ref(false);
const active = ref(0);
const input = ref<HTMLInputElement | null>(null);

const shown = computed<PaletteGroup[]>(() => {
    if (query.value.trim() === '' && recent.value.length > 0) {
        return [
            { key: 'recent', label: 'Recent', items: recent.value },
            ...groups.value,
        ];
    }

    return groups.value;
});

const flat = computed(() => shown.value.flatMap((group) => group.items));
const optionId = (item: PaletteItem, group: string): string =>
    `palette-${group}-${item.id.replace(/[^a-z0-9]/gi, '-')}`;
const activeId = computed(() => {
    const item = flat.value[active.value];
    const group = shown.value.find((g) => g.items.includes(item));

    return item && group ? optionId(item, group.key) : undefined;
});

// Opens from anywhere except a text field (`/`) and from everywhere with Ctrl/⌘+K.
useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    const target = event.target as HTMLElement | null;
    const typing =
        target?.closest('input, textarea, select, [contenteditable="true"]') !==
        null;

    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        paletteOpen.value = !paletteOpen.value;
    } else if (
        event.key === '/' &&
        !typing &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.altKey
    ) {
        event.preventDefault();
        paletteOpen.value = true;
    }
});

function readRecent(): PaletteItem[] {
    try {
        const parsed = JSON.parse(
            window.localStorage.getItem(RECENT_KEY) ?? '[]',
        );

        return Array.isArray(parsed)
            ? (parsed as PaletteItem[]).slice(0, RECENT_MAX)
            : [];
    } catch {
        return [];
    }
}

function remember(item: PaletteItem): void {
    const next = [item, ...recent.value.filter((r) => r.id !== item.id)].slice(
        0,
        RECENT_MAX,
    );

    recent.value = next;

    try {
        window.localStorage.setItem(RECENT_KEY, JSON.stringify(next));
    } catch {
        // Private window or blocked storage: recents just do not persist.
    }
}

let timer: ReturnType<typeof setTimeout> | undefined;
let requestId = 0;

async function load(): Promise<void> {
    const id = ++requestId;

    loading.value = true;
    failed.value = false;

    try {
        const response = await sendJson<{ groups: PaletteGroup[] }>(
            'GET',
            search.url({ query: { q: query.value.trim() } }),
        );

        // A slower, older answer must not overwrite a newer one.
        if (id === requestId) {
            groups.value = response.groups;
            active.value = 0;
        }
    } catch {
        if (id === requestId) {
            failed.value = true;
        }
    } finally {
        if (id === requestId) {
            loading.value = false;
        }
    }
}

watch(query, () => {
    clearTimeout(timer);
    timer = setTimeout(() => void load(), 180);
});

watch(paletteOpen, async (open) => {
    if (open) {
        recent.value = readRecent();
        query.value = '';
        await load();
        await nextTick();
        input.value?.focus();
    } else {
        clearTimeout(timer);
        requestId++;
    }
});

function choose(item: PaletteItem): void {
    remember(item);
    paletteOpen.value = false;
    router.visit(item.href);
}

function onKeydown(event: KeyboardEvent): void {
    const count = flat.value.length;

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();

        if (count > 0) {
            active.value =
                (active.value + (event.key === 'ArrowDown' ? 1 : count - 1)) %
                count;
            void nextTick(() =>
                document
                    .getElementById(activeId.value ?? '')
                    ?.scrollIntoView({ block: 'nearest' }),
            );
        }
    } else if (event.key === 'Home' || event.key === 'End') {
        event.preventDefault();
        active.value = event.key === 'Home' ? 0 : Math.max(0, count - 1);
    } else if (event.key === 'Enter') {
        event.preventDefault();
        const item = flat.value[active.value];

        if (item) {
            choose(item);
        }
    }
}

const statusText = computed(() => {
    if (failed.value) {
        return 'Search is not available right now.';
    }

    if (loading.value) {
        return 'Searching…';
    }

    return flat.value.length === 0
        ? 'No results.'
        : `${flat.value.length} ${flat.value.length === 1 ? 'result' : 'results'}.`;
});
</script>

<template>
    <Dialog v-model:open="paletteOpen">
        <DialogContent
            :show-close-button="false"
            class="top-[15%] translate-y-0 gap-0 overflow-hidden p-0 sm:max-w-xl"
        >
            <DialogTitle class="sr-only">Search the dashboard</DialogTitle>
            <DialogDescription class="sr-only">
                Type to find projects, leads, news, pages, settings and actions.
                Use the arrow keys to move and Enter to open.
            </DialogDescription>

            <div class="flex items-center gap-3 border-b px-4">
                <Search
                    class="size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    ref="input"
                    v-model="query"
                    type="text"
                    role="combobox"
                    aria-label="Search the dashboard"
                    aria-autocomplete="list"
                    aria-expanded="true"
                    aria-controls="palette-list"
                    :aria-activedescendant="activeId"
                    autocomplete="off"
                    spellcheck="false"
                    maxlength="80"
                    placeholder="Search projects, leads by name or phone, news, pages, settings…"
                    class="h-14 min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    @keydown="onKeydown"
                />
                <LoaderCircle
                    v-if="loading"
                    class="size-4 shrink-0 animate-spin text-muted-foreground"
                    aria-hidden="true"
                />
                <kbd
                    class="hidden rounded border bg-muted px-1.5 py-0.5 text-xs text-muted-foreground sm:inline"
                    aria-hidden="true"
                    >Esc</kbd
                >
            </div>

            <div
                id="palette-list"
                role="listbox"
                aria-label="Results"
                class="max-h-[22rem] overflow-y-auto p-2"
            >
                <p
                    v-if="!loading && flat.length === 0"
                    class="px-3 py-8 text-center text-sm text-muted-foreground"
                >
                    {{
                        failed
                            ? 'Search is not available right now. Try again in a moment.'
                            : query.trim() === ''
                              ? 'Start typing to search.'
                              : `Nothing found for “${query.trim()}”. Try a name, a phone number or a word like “enquiries”.`
                    }}
                </p>

                <div
                    v-for="group in shown"
                    :key="group.key"
                    role="presentation"
                    class="mb-1 last:mb-0"
                >
                    <p
                        class="px-3 pt-2 pb-1 text-xs font-medium text-muted-foreground"
                        role="presentation"
                    >
                        {{ group.label }}
                    </p>
                    <div
                        v-for="item in group.items"
                        :id="optionId(item, group.key)"
                        :key="item.id"
                        role="option"
                        :aria-selected="flat[active] === item"
                        class="flex min-h-11 cursor-pointer items-center gap-3 rounded-md px-3 py-2 text-sm"
                        :class="flat[active] === item ? 'bg-muted' : ''"
                        @mousemove="active = flat.indexOf(item)"
                        @click="choose(item)"
                    >
                        <component
                            :is="adminIcon(item.icon)"
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1 truncate font-medium">{{
                            item.title
                        }}</span>
                        <span
                            v-if="item.hint"
                            class="max-w-[45%] truncate text-xs text-muted-foreground"
                            >{{ item.hint }}</span
                        >
                        <CornerDownLeft
                            v-if="flat[active] === item"
                            class="size-3.5 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </div>
                </div>
            </div>

            <div
                class="flex items-center justify-between gap-3 border-t px-4 py-2 text-xs text-muted-foreground"
            >
                <span>↑ ↓ to move · Enter to open</span>
                <span>{{ mac ? '⌘' : 'Ctrl' }} K or / opens this</span>
            </div>
            <p class="sr-only" role="status" aria-live="polite">
                {{ statusText }}
            </p>
        </DialogContent>
    </Dialog>
</template>
