<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Info, Layers, RefreshCw, TriangleAlert } from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminSection from '@/components/admin/AdminSection.vue';
import SeoTabs from '@/components/admin/seo/SeoTabs.vue';
import SnapshotMisses from '@/components/admin/seo/SnapshotMisses.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime, timeAgo } from '@/lib/admin-format';
import { check, rebuild, render } from '@/routes/admin/snapshots';
import type { SnapshotStatus } from '@/types/admin-snapshots';

// ADM-SCR-14 Snapshots tab (SEO-REN-02…09): shared hosting cannot run the Vue server renderer, so a GitHub
// workflow renders the public pages and uploads their HTML. A page is served from its snapshot only while the
// page data still matches, so it can never be stale; otherwise visitors get the normal page and the miss is
// counted here.
const props = defineProps<
    SnapshotStatus & {
        canManage: boolean;
        environment: string;
    }
>();

const busy = ref<'check' | 'rebuild' | 'problems' | null>(null);

function post(
    key: 'check' | 'rebuild' | 'problems',
    url: string,
    data: { paths?: string[] } = {},
): void {
    router.post(url, data, {
        preserveScroll: true,
        onStart: () => (busy.value = key),
        onFinish: () => (busy.value = null),
    });
}

const health = computed(() => props.health);
const belowThreshold = computed(
    () =>
        health.value !== null &&
        health.value.total > 0 &&
        health.value.coverage < health.value.threshold,
);

const coverageText = computed(() =>
    health.value === null
        ? '—'
        : `${health.value.coverage.toLocaleString('en-GB', { maximumFractionDigits: 1 })} %`,
);

const problemPaths = computed(
    () => health.value?.problems.map((problem) => problem.path) ?? [],
);

const stateLabel = (state: 'missing' | 'stale'): string =>
    state === 'missing' ? 'Not rendered yet' : 'Out of date';

const setup = computed(() => [
    {
        label: 'SNAPSHOT_HMAC_SECRET',
        done: props.secret_set,
        text: 'Signs every upload, so only the workflow can add snapshots. Also a GitHub secret of the same name.',
    },
    {
        label: 'SNAPSHOT_TOKEN',
        done: props.token_set,
        text: 'Lets the workflow fetch pages without being counted as a visitor. Also a GitHub secret.',
    },
    {
        label: 'GITHUB_REPOSITORY and GITHUB_DISPATCH_TOKEN',
        done: props.github_set,
        text: 'Let the site start the workflow after a publish and for "Render now".',
    },
]);
</script>

<template>
    <Head title="Snapshots" />

    <AdminPageHeader
        title="Snapshots"
        description="Pre-rendered copies of the public pages, for search engines and social previews that do not run JavaScript."
    >
        <template #actions>
            <Button
                v-if="canManage && mode === 'snapshots'"
                type="button"
                variant="outline"
                :loading="busy === 'check'"
                :disabled="busy !== null && busy !== 'check'"
                @click="post('check', check.url())"
            >
                <template #icon><Layers aria-hidden="true" /></template>
                Check coverage now
            </Button>
            <Button
                v-if="canManage && mode === 'snapshots'"
                type="button"
                :loading="busy === 'rebuild'"
                :disabled="(busy !== null && busy !== 'rebuild') || !github_set"
                @click="post('rebuild', rebuild.url())"
            >
                <template #icon><RefreshCw aria-hidden="true" /></template>
                Rebuild all
            </Button>
        </template>
        <template #tabs>
            <SeoTabs current="snapshots" />
        </template>
    </AdminPageHeader>

    <div class="grid gap-6 xl:gap-8">
        <div
            v-if="mode === 'live'"
            role="note"
            class="flex gap-3 rounded-lg border border-info-200 bg-info-50 p-4 text-sm text-info-700"
        >
            <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <p>
                Live server-side rendering is on
                (<code>INERTIA_SSR_ENABLED=true</code>), so every page is
                rendered on request and snapshots are not used.
            </p>
        </div>

        <AdminSection
            v-else-if="mode === 'off'"
            title="Not set up yet"
            description="Until the pipeline is set up the site serves its normal page with a complete head (title, description, structured data). Google renders those pages; only crawlers that skip JavaScript see less."
        >
            <ul class="grid max-w-2xl gap-3 text-sm">
                <li v-for="item in setup" :key="item.label" class="flex gap-3">
                    <span
                        class="mt-1.5 inline-block size-2 shrink-0 rounded-full"
                        :class="item.done ? 'bg-success-400' : 'bg-stone-400'"
                        aria-hidden="true"
                    />
                    <span>
                        <code class="font-mono text-[13px] font-medium">{{
                            item.label
                        }}</code>
                        <span class="sr-only">{{
                            item.done ? ' (set)' : ' (not set)'
                        }}</span>
                        <span class="block text-muted-foreground">{{
                            item.text
                        }}</span>
                    </span>
                </li>
            </ul>
            <p class="mt-4 max-w-2xl text-sm text-muted-foreground">
                Add them to the <code>.env</code> file of the site, then add
                <code>SNAPSHOT_HMAC_SECRET</code>,
                <code>SNAPSHOT_TOKEN</code> and <code>SITE_URL</code> as secrets
                in GitHub (Settings → Secrets and variables → Actions) and keep
                <code>INERTIA_SSR_ENABLED=false</code> on the shared host.
            </p>
        </AdminSection>

        <template v-if="mode === 'snapshots'">
            <div
                v-if="!github_set"
                role="note"
                class="flex gap-3 rounded-lg border border-warning-200 bg-warning-50 p-4 text-sm text-warning-700"
            >
                <TriangleAlert
                    class="mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />
                <p>
                    The site cannot start the workflow yet:
                    <code>GITHUB_REPOSITORY</code> and
                    <code>GITHUB_DISPATCH_TOKEN</code> are not set. Pages are
                    still rendered every night by GitHub, but a publish, "Render
                    now" and "Rebuild all" cannot ask for it.
                </p>
            </div>

            <AdminSection
                title="Coverage"
                description="Published pages whose snapshot matches the page as it is now, divided by all published pages. It is measured every night at 03:00 and when you press Check coverage now."
            >
                <div
                    v-if="belowThreshold"
                    role="alert"
                    class="mb-5 flex gap-3 rounded-lg border border-warning-200 bg-warning-50 p-4 text-sm text-warning-700"
                >
                    <TriangleAlert
                        class="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <p>
                        Coverage is below {{ health?.threshold }} %. Pages
                        without a current snapshot load as client-rendered
                        pages: search engines still read their head, but
                        crawlers that skip JavaScript do not see the content.
                        Use Rebuild all, or Render now for single pages.
                    </p>
                </div>

                <p
                    v-if="health === null"
                    role="status"
                    class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                >
                    Coverage has not been measured yet. It is checked at 03:00
                    every night{{
                        canManage ? ', or press Check coverage now' : ''
                    }}.
                </p>

                <template v-else>
                    <div class="flex flex-wrap items-end gap-x-8 gap-y-3">
                        <p
                            class="font-display text-[2.5rem] leading-none font-light tabular-nums"
                        >
                            {{ coverageText }}
                        </p>
                        <p class="pb-1 text-sm text-muted-foreground">
                            {{ health.current.toLocaleString('en-GB') }} of
                            {{ health.total.toLocaleString('en-GB') }} pages are
                            up to date · {{ health.stale }} out of date ·
                            {{ health.missing }} not rendered yet<template
                                v-if="health.unavailable > 0"
                            >
                                · {{ health.unavailable }} did not
                                answer</template
                            >
                        </p>
                    </div>
                    <div
                        class="mt-4 h-2 max-w-xl overflow-hidden rounded-full bg-muted"
                        role="img"
                        :aria-label="`Coverage ${coverageText}`"
                    >
                        <div
                            class="h-full rounded-full"
                            :class="
                                belowThreshold ? 'bg-warning-400' : 'bg-primary'
                            "
                            :style="{ width: `${health.coverage}%` }"
                        />
                    </div>
                    <p class="mt-3 text-sm text-muted-foreground">
                        Measured {{ timeAgo(health.checked_at) }} ({{
                            formatDateTime(health.checked_at)
                        }}).
                    </p>

                    <div v-if="health.problems.length > 0" class="mt-6">
                        <div
                            class="mb-3 flex flex-wrap items-center justify-between gap-3"
                        >
                            <h3 class="text-sm font-medium">
                                Pages without a current snapshot
                                <span class="font-normal text-muted-foreground"
                                    >({{ health.problems.length }}
                                    {{
                                        health.problems.length <
                                        health.stale + health.missing
                                            ? 'of ' +
                                              (health.stale + health.missing)
                                            : ''
                                    }})</span
                                >
                            </h3>
                            <Button
                                v-if="canManage && github_set"
                                type="button"
                                variant="outline"
                                size="sm"
                                :loading="busy === 'problems'"
                                :disabled="busy !== null && busy !== 'problems'"
                                @click="
                                    post('problems', render.url(), {
                                        paths: problemPaths,
                                    })
                                "
                            >
                                <template #icon
                                    ><RefreshCw aria-hidden="true"
                                /></template>
                                Render these pages
                            </Button>
                        </div>
                        <div class="overflow-x-auto">
                            <table
                                class="w-full min-w-[28rem] text-left text-sm"
                            >
                                <caption class="sr-only">
                                    Pages without a current snapshot
                                </caption>
                                <thead>
                                    <tr class="border-b text-muted-foreground">
                                        <th
                                            scope="col"
                                            class="py-2 pr-4 font-medium"
                                        >
                                            Address
                                        </th>
                                        <th
                                            scope="col"
                                            class="py-2 font-medium"
                                        >
                                            State
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="problem in health.problems"
                                        :key="problem.path"
                                        class="border-b last:border-b-0"
                                    >
                                        <td class="py-2.5 pr-4">
                                            <a
                                                :href="problem.path"
                                                target="_blank"
                                                rel="noopener"
                                                class="font-mono text-[13px] font-medium break-all text-primary underline-offset-4 hover:underline"
                                                >{{ problem.path }}</a
                                            >
                                        </td>
                                        <td
                                            class="py-2.5 text-muted-foreground"
                                        >
                                            {{ stateLabel(problem.state) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
            </AdminSection>

            <AdminSection
                title="Served without a snapshot (last 24 hours)"
                description="Pages a visitor or crawler asked for while no matching snapshot existed. They got the normal page, so nothing broke; render them to give crawlers the full content."
            >
                <SnapshotMisses
                    :misses="misses"
                    :total="misses_total"
                    :can-manage="canManage && github_set"
                />
            </AdminSection>

            <AdminSection
                title="Stored snapshots"
                description="Replaced on every render; copies of old builds and pages that left the site are removed every night."
            >
                <dl
                    class="grid max-w-xl gap-x-6 gap-y-3 text-sm sm:grid-cols-2"
                >
                    <div>
                        <dt class="text-muted-foreground">Stored</dt>
                        <dd class="font-semibold tabular-nums">
                            {{ stored.toLocaleString('en-GB') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">
                            Rendered for the current build
                        </dt>
                        <dd class="font-semibold tabular-nums">
                            {{ current.toLocaleString('en-GB') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Last rendered</dt>
                        <dd class="font-semibold">
                            {{
                                last_rendered_at
                                    ? timeAgo(last_rendered_at)
                                    : 'Never'
                            }}
                        </dd>
                    </div>
                    <div v-if="repository">
                        <dt class="text-muted-foreground">Renderer</dt>
                        <dd class="font-semibold break-all">
                            GitHub Actions · {{ repository }}
                        </dd>
                    </div>
                </dl>
            </AdminSection>

            <AdminSection
                title="When pages are rendered"
                description="You do not need to press anything for these."
            >
                <ul class="grid max-w-2xl gap-2 text-sm text-muted-foreground">
                    <li>
                        <strong class="font-medium text-foreground"
                            >After a publish:</strong
                        >
                        about two minutes later: the page, the lists it appears
                        in and the home page.
                    </li>
                    <li>
                        <strong class="font-medium text-foreground"
                            >Every night at 02:30 (Dhaka):</strong
                        >
                        every page in the sitemaps.
                    </li>
                    <li>
                        <strong class="font-medium text-foreground"
                            >After a deploy:</strong
                        >
                        every page, because a new build invalidates all copies.
                    </li>
                </ul>
            </AdminSection>
        </template>
    </div>
</template>
