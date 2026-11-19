<script setup lang="ts">
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { formatDateTime } from '@/lib/admin-format';
import type { ErrorRow } from '@/types';

// ADM-SCR-19: everything known about one error group. The trace is plain text, never HTML.
defineProps<{ error: ErrorRow | null }>();

const open = defineModel<boolean>('open', { required: true });
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent class="w-full gap-0 overflow-y-auto sm:max-w-xl">
            <SheetHeader class="border-b pb-4">
                <SheetTitle class="font-display text-lg font-medium">
                    {{
                        error?.channel === 'server'
                            ? 'Server error'
                            : 'Browser error'
                    }}
                </SheetTitle>
                <SheetDescription>
                    Seen {{ error?.occurrences.toLocaleString('en-GB') }}
                    {{ error?.occurrences === 1 ? 'time' : 'times' }}. Digits in
                    the message are ignored when errors are grouped.
                </SheetDescription>
            </SheetHeader>

            <div v-if="error" class="grid gap-5 p-4 text-sm">
                <section>
                    <h3 class="mb-1 text-xs font-medium text-muted-foreground">
                        Message
                    </h3>
                    <p class="font-mono text-[13px] break-words">
                        {{ error.message }}
                    </p>
                </section>

                <dl class="grid gap-x-4 gap-y-3 sm:grid-cols-[9rem_1fr]">
                    <template v-if="error.exception">
                        <dt class="text-muted-foreground">Exception</dt>
                        <dd class="font-mono text-[13px] break-all">
                            {{ error.exception }}
                        </dd>
                    </template>
                    <template v-if="error.location">
                        <dt class="text-muted-foreground">Raised at</dt>
                        <dd class="font-mono text-[13px] break-all">
                            {{ error.location }}
                        </dd>
                    </template>
                    <dt class="text-muted-foreground">Source</dt>
                    <dd>{{ error.source }}</dd>
                    <template v-if="error.url">
                        <dt class="text-muted-foreground">Last address</dt>
                        <dd class="break-all">{{ error.url }}</dd>
                    </template>
                    <dt class="text-muted-foreground">First seen</dt>
                    <dd class="tabular-nums">
                        {{ formatDateTime(error.first_seen_at) }}
                    </dd>
                    <dt class="text-muted-foreground">Last seen</dt>
                    <dd class="tabular-nums">
                        {{ formatDateTime(error.last_seen_at) }}
                    </dd>
                    <template v-if="error.user_agent">
                        <dt class="text-muted-foreground">Last browser</dt>
                        <dd class="break-words">{{ error.user_agent }}</dd>
                    </template>
                </dl>

                <section v-if="error.trace">
                    <h3 class="mb-1 text-xs font-medium text-muted-foreground">
                        Where it came from (first 10 steps)
                    </h3>
                    <pre
                        class="max-h-80 overflow-auto rounded-lg border bg-muted p-3 font-mono text-xs/5 whitespace-pre-wrap"
                        tabindex="0"
                        >{{ error.trace }}</pre>
                </section>
            </div>
        </SheetContent>
    </Sheet>
</template>
