<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { timeAgo } from '@/lib/admin-format';
import { render } from '@/routes/admin/snapshots';
import type { SnapshotMiss } from '@/types/admin-snapshots';

// SEO-REN-06: addresses that were asked for in the last 24 hours without a matching snapshot (the visitor got
// the client-rendered page), with a "Render now" that asks GitHub for just that page.
defineProps<{
    misses: SnapshotMiss[];
    total: number;
    canManage: boolean;
}>();

const running = ref<string | null>(null);

function renderNow(url: string): void {
    router.post(
        render.url(),
        { paths: [url] },
        {
            preserveScroll: true,
            onStart: () => (running.value = url),
            onFinish: () => (running.value = null),
        },
    );
}
</script>

<template>
    <div>
        <p
            v-if="misses.length === 0"
            class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
        >
            No page was served without its pre-rendered copy in the last 24
            hours.
        </p>

        <template v-else>
            <p
                v-if="total > misses.length"
                class="mb-3 text-sm text-muted-foreground"
            >
                Showing the {{ misses.length }} busiest of
                {{ total.toLocaleString('en-GB') }} addresses.
            </p>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[34rem] text-left text-sm">
                    <caption class="sr-only">
                        Addresses served without a snapshot in the last 24 hours
                    </caption>
                    <thead>
                        <tr class="border-b text-muted-foreground">
                            <th scope="col" class="py-2 pr-4 font-medium">
                                Address
                            </th>
                            <th
                                scope="col"
                                class="py-2 pr-4 text-right font-medium"
                            >
                                Requests
                            </th>
                            <th scope="col" class="py-2 pr-4 font-medium">
                                Last asked
                            </th>
                            <th scope="col" class="py-2 text-right font-medium">
                                <span class="sr-only">Action</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="miss in misses"
                            :key="miss.id"
                            class="border-b last:border-b-0"
                        >
                            <td class="py-3 pr-4 align-middle">
                                <a
                                    :href="miss.url"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-mono text-[13px] font-medium break-all text-primary underline-offset-4 hover:underline"
                                    >{{ miss.url }}</a
                                >
                            </td>
                            <td
                                class="py-3 pr-4 text-right align-middle tabular-nums"
                            >
                                {{ miss.misses.toLocaleString('en-GB') }}
                            </td>
                            <td
                                class="py-3 pr-4 align-middle text-muted-foreground"
                            >
                                {{ timeAgo(miss.last_missed_at) }}
                            </td>
                            <td class="py-2 text-right align-middle">
                                <Button
                                    v-if="canManage"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :loading="running === miss.url"
                                    :disabled="
                                        running !== null && running !== miss.url
                                    "
                                    @click="renderNow(miss.url)"
                                >
                                    <template #icon
                                        ><RefreshCw aria-hidden="true"
                                    /></template>
                                    Render now
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>
