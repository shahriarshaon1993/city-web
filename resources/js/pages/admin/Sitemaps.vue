<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ExternalLink, Info, RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminSection from '@/components/admin/AdminSection.vue';
import SeoTabs from '@/components/admin/seo/SeoTabs.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime, timeAgo } from '@/lib/admin-format';
import { regenerate } from '@/routes/admin/sitemaps';

// ADM-SCR-14 Sitemaps tab (SEO-TEC-011): what each file holds and when it was last written. The
// files rebuild by themselves (two minutes after a publish, at once when something leaves the site,
// and every night at 02:00); "Regenerate now" is for when you cannot wait.
type SitemapRow = {
    value: string;
    label: string;
    description: string;
    url: string;
    urls: number | null;
    generated_at: string | null;
};

const props = defineProps<{
    generated_at: string | null;
    index_url: string;
    sections: SitemapRow[];
    canManage: boolean;
    siteNoindex: boolean;
    environment: string;
}>();

const running = ref(false);

function run(): void {
    router.post(
        regenerate.url(),
        {},
        {
            preserveScroll: true,
            onStart: () => (running.value = true),
            onFinish: () => (running.value = false),
        },
    );
}

const total = (): number =>
    props.sections.reduce((sum, section) => sum + (section.urls ?? 0), 0);
</script>

<template>
    <Head title="Sitemaps" />

    <AdminPageHeader
        title="Sitemaps"
        description="The address lists search engines read to find your pages. Served at /sitemap.xml."
    >
        <template #actions>
            <Button as-child variant="outline">
                <a :href="index_url" target="_blank" rel="noopener">
                    <ExternalLink aria-hidden="true" />
                    Open /sitemap.xml
                </a>
            </Button>
            <Button
                v-if="canManage"
                type="button"
                :loading="running"
                @click="run"
            >
                <template #icon><RefreshCw aria-hidden="true" /></template>
                Regenerate now
            </Button>
        </template>
        <template #tabs>
            <SeoTabs current="sitemaps" />
        </template>
    </AdminPageHeader>

    <div class="grid gap-6 xl:gap-8">
        <div
            v-if="siteNoindex"
            role="note"
            class="flex gap-3 rounded-lg border border-info-200 bg-info-50 p-4 text-sm text-info-700"
        >
            <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <p>
                Settings → SEO has
                <strong>noindex whole site</strong> switched on, so every file
                below is empty: only pages search engines may index are listed.
            </p>
        </div>
        <div
            v-else-if="environment !== 'production'"
            role="note"
            class="flex gap-3 rounded-lg border border-info-200 bg-info-50 p-4 text-sm text-info-700"
        >
            <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <p>
                This copy of the site runs as
                <strong>{{ environment }}</strong
                >. The files are built as on the live site, but /robots.txt
                blocks every crawler here.
            </p>
        </div>

        <AdminSection
            title="Files"
            description="Only published pages that search engines may index are listed. Drafts, archived items, closed jobs and areas without enough content are left out."
        >
            <p v-if="generated_at" class="mb-4 text-sm text-muted-foreground">
                Last written {{ timeAgo(generated_at) }} ({{
                    formatDateTime(generated_at)
                }}) · {{ total().toLocaleString('en-GB') }} addresses in total
            </p>
            <p
                v-else
                role="status"
                class="mb-4 rounded-lg border border-warning-200 bg-warning-50 p-3 text-sm text-warning-700"
            >
                No sitemap has been written yet. They are built at 02:00, after
                the next publish, or when you press Regenerate now.
            </p>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <caption class="sr-only">
                        Sitemap files with address counts and last written time
                    </caption>
                    <thead>
                        <tr class="border-b text-muted-foreground">
                            <th scope="col" class="py-2 pr-4 font-medium">
                                File
                            </th>
                            <th scope="col" class="py-2 pr-4 font-medium">
                                What it lists
                            </th>
                            <th
                                scope="col"
                                class="py-2 pr-4 text-right font-medium"
                            >
                                Addresses
                            </th>
                            <th scope="col" class="py-2 font-medium">
                                Last written
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in sections"
                            :key="row.value"
                            class="border-b last:border-b-0"
                        >
                            <td class="py-3 pr-4 align-top">
                                <a
                                    :href="row.url"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-mono text-[13px] font-medium text-primary underline-offset-4 hover:underline"
                                    >{{ row.value }}.xml</a
                                >
                            </td>
                            <td
                                class="py-3 pr-4 align-top text-muted-foreground"
                            >
                                {{ row.description }}
                            </td>
                            <td
                                class="py-3 pr-4 text-right align-top tabular-nums"
                            >
                                {{
                                    row.urls === null
                                        ? '—'
                                        : row.urls.toLocaleString('en-GB')
                                }}
                            </td>
                            <td class="py-3 align-top text-muted-foreground">
                                {{
                                    row.generated_at
                                        ? timeAgo(row.generated_at)
                                        : 'Not written yet'
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AdminSection>

        <AdminSection
            title="When they are rebuilt"
            description="You do not need to press anything for these."
        >
            <ul class="grid max-w-2xl gap-2 text-sm text-muted-foreground">
                <li>
                    <strong class="font-medium text-foreground"
                        >After a publish:</strong
                    >
                    about two minutes later, so several changes cost one
                    rebuild.
                </li>
                <li>
                    <strong class="font-medium text-foreground"
                        >When something leaves the site:</strong
                    >
                    unpublished, archived, deleted or a closed job — at once.
                </li>
                <li>
                    <strong class="font-medium text-foreground"
                        >Every night at 02:00.</strong
                    >
                </li>
            </ul>
        </AdminSection>
    </div>
</template>
