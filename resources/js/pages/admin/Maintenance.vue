<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Copy, Power, RefreshCw, TriangleAlert, Wand2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminSection from '@/components/admin/AdminSection.vue';
import AdminSelect from '@/components/admin/catalog/AdminSelect.vue';
import FieldHelp from '@/components/admin/FieldHelp.vue';
import ReasonButton from '@/components/admin/ReasonButton.vue';
import SnapshotMisses from '@/components/admin/seo/SnapshotMisses.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useConfirm } from '@/composables/useConfirm';
import { formatDateTime } from '@/lib/admin-format';
import { notify } from '@/lib/toast';
import { caches } from '@/routes/admin/maintenance';
import { disable, enable } from '@/routes/admin/maintenance/mode';
import { index as settingsIndex } from '@/routes/admin/settings';
import { index as snapshotsIndex } from '@/routes/admin/snapshots';
import type {
    CacheTaskItem,
    InfoRow,
    LaterTask,
    MaintenanceMode,
} from '@/types';
import type { SnapshotStatus } from '@/types/admin-snapshots';

// ADM-SCR-18 Maintenance (CMS-CACHE-005): cache jobs for Admin and up; the switch and the
// application info are Super Admin only (`mode` / `application` / `data` are null otherwise).
const props = defineProps<{
    canManage: boolean;
    tasks: CacheTaskItem[];
    later: LaterTask[];
    application: InfoRow[] | null;
    data: InfoRow[] | null;
    mode: MaintenanceMode | null;
    snapshots: SnapshotStatus;
    canManageSeo: boolean;
}>();

// SEO-REN-09: the in-screen alert when fewer pages than the target have a current snapshot.
const coverageLow = computed(() => {
    const health = props.snapshots.health;

    return (
        props.snapshots.mode === 'snapshots' &&
        health !== null &&
        health.total > 0 &&
        health.coverage < health.threshold
    );
});

const confirm = useConfirm();

// --- caches ---------------------------------------------------------------------------------------
const running = ref<string | null>(null);

function runTask(task: CacheTaskItem): void {
    running.value = task.value;
    router.post(
        caches.url(),
        { task: task.value },
        {
            preserveScroll: true,
            onFinish: () => (running.value = null),
        },
    );
}

// --- maintenance mode ---------------------------------------------------------------------------------
const form = useForm({
    message: props.mode?.message ?? '',
    retry_minutes: props.mode?.retry_minutes ?? 60,
    secret: props.mode?.suggested_secret ?? '',
});

const retryOptions = computed(() => props.mode?.retry_choices ?? []);

function generateSecret(): void {
    const bytes = new Uint8Array(6);
    window.crypto.getRandomValues(bytes);
    const word = Array.from(bytes, (b) => (b % 36).toString(36)).join('');

    // A letter and a digit are required, so the secret can never match a page address.
    form.secret = `${word}a${Math.floor(10 + Math.random() * 90)}`;
}

async function switchOn(): Promise<void> {
    const answer = await confirm({
        title: 'Switch maintenance mode on?',
        description:
            'Visitors will see the maintenance page (HTTP 503) until you switch it off. This browser keeps access for 12 hours. Scheduled tasks, publishing and the queue pause while it is on.',
        confirmLabel: 'Switch on',
        destructive: true,
    });

    if (answer) {
        form.post(enable.url(), { preserveScroll: true });
    }
}

async function switchOff(): Promise<void> {
    const answer = await confirm({
        title: 'Switch maintenance mode off?',
        description: 'The site opens to visitors again straight away.',
        confirmLabel: 'Switch off',
    });

    if (answer) {
        router.delete(disable.url(), { preserveScroll: true });
    }
}

async function copyBypass(): Promise<void> {
    if (!props.mode?.bypass_url) {
        return;
    }

    try {
        await navigator.clipboard.writeText(props.mode.bypass_url);
        notify.success('Bypass link copied');
    } catch {
        notify.error('Could not copy', {
            description: 'Select the link and copy it by hand.',
        });
    }
}

const dot = (status: InfoRow['status']): string =>
    ({
        ok: 'bg-success-400',
        warning: 'bg-warning-400',
        muted: 'bg-stone-400',
    })[status];

const statusText = (status: InfoRow['status']): string =>
    ({ ok: 'OK', warning: 'Needs attention', muted: 'Info' })[status];
</script>

<template>
    <Head title="Maintenance" />

    <AdminPageHeader
        title="Maintenance"
        description="Caches, application health and the switch that closes the site to visitors."
    />

    <div class="grid gap-6 xl:gap-8">
        <!-- Maintenance mode (Super Admin) -->
        <AdminSection
            v-if="mode"
            title="Maintenance mode"
            description="Closes the public site with a branded 503 page and a Retry-After header, so search engines know it is temporary."
        >
            <div v-if="mode.active" class="grid max-w-2xl gap-5">
                <div
                    role="status"
                    class="rounded-lg border border-warning-200 bg-warning-50 p-4 text-sm text-warning-700"
                >
                    <p class="font-medium">The site is closed to visitors.</p>
                    <p v-if="mode.started_at" class="mt-1">
                        Switched on {{ formatDateTime(mode.started_at)
                        }}<template v-if="mode.started_by">
                            by {{ mode.started_by }}</template
                        >.
                    </p>
                </div>

                <dl class="grid gap-3 text-sm sm:grid-cols-[10rem_1fr]">
                    <dt class="text-muted-foreground">Message</dt>
                    <dd>{{ mode.message }}</dd>
                    <dt class="text-muted-foreground">Expected back in</dt>
                    <dd>
                        {{
                            retryOptions.find(
                                (o) => o.value === mode!.retry_minutes,
                            )?.label ?? `${mode.retry_minutes} minutes`
                        }}
                    </dd>
                    <dt class="text-muted-foreground">Bypass link</dt>
                    <dd class="flex flex-wrap items-center gap-2">
                        <code
                            class="rounded bg-muted px-2 py-1 font-mono text-[13px] break-all"
                            >{{ mode.bypass_url }}</code
                        >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="copyBypass"
                        >
                            <Copy aria-hidden="true" />
                            Copy
                        </Button>
                    </dd>
                    <dt class="text-muted-foreground">Still allowed in</dt>
                    <dd>
                        <template v-if="mode.allowed_ips.length">{{
                            mode.allowed_ips.join(', ')
                        }}</template>
                        <template v-else>No IP addresses</template>
                    </dd>
                </dl>

                <p class="text-sm text-muted-foreground">
                    Open the bypass link in any browser to see the real site for
                    12 hours. Keep it private. If you lose access to this
                    screen, open it from the same link first.
                </p>

                <div>
                    <Button type="button" @click="switchOff">
                        <Power aria-hidden="true" />
                        Switch maintenance mode off
                    </Button>
                </div>
            </div>

            <form
                v-else
                class="grid max-w-2xl gap-5"
                @submit.prevent="switchOn"
            >
                <div class="grid gap-1.5">
                    <Label for="maintenance-message" required
                        >Message for visitors</Label
                    >
                    <Textarea
                        id="maintenance-message"
                        v-model="form.message"
                        rows="3"
                        maxlength="300"
                        aria-describedby="maintenance-message-help"
                        :aria-invalid="!!form.errors.message"
                    />
                    <FieldHelp id="maintenance-message"
                        >Shown under the heading on the 503 page.
                        {{ form.message.length }}/300. Saved as the message on
                        Settings → Maintenance too.</FieldHelp
                    >
                    <InputError :message="form.errors.message" />
                </div>

                <div class="grid gap-1.5 sm:max-w-xs">
                    <Label for="maintenance-retry" required
                        >Expected back in</Label
                    >
                    <AdminSelect
                        id="maintenance-retry"
                        v-model="form.retry_minutes"
                        :options="retryOptions"
                        describedby="maintenance-retry-help"
                    />
                    <FieldHelp id="maintenance-retry"
                        >Sent as Retry-After and shown to visitors as "We expect
                        to be back within…".</FieldHelp
                    >
                    <InputError :message="form.errors.retry_minutes" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="maintenance-secret" required
                        >Bypass secret</Label
                    >
                    <div class="flex flex-wrap gap-2">
                        <Input
                            id="maintenance-secret"
                            v-model="form.secret"
                            class="max-w-sm font-mono"
                            autocomplete="off"
                            spellcheck="false"
                            aria-describedby="maintenance-secret-help"
                            :aria-invalid="!!form.errors.secret"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            @click="generateSecret"
                        >
                            <Wand2 aria-hidden="true" />
                            Generate
                        </Button>
                    </div>
                    <FieldHelp id="maintenance-secret"
                        >Whoever opens /{{ form.secret || 'secret' }} sees the
                        real site for 12 hours. 10–60 letters, digits or dashes,
                        with at least one of each.</FieldHelp
                    >
                    <InputError :message="form.errors.secret" />
                </div>

                <p class="text-sm text-muted-foreground">
                    Addresses allowed in without the secret are kept on
                    <Link
                        :href="settingsIndex.url('maintenance')"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                        >Settings → Maintenance</Link
                    >
                    (currently
                    {{
                        mode.allowed_ips.length
                            ? mode.allowed_ips.join(', ')
                            : 'none'
                    }}).
                </p>

                <div>
                    <Button
                        type="submit"
                        variant="destructive"
                        :loading="form.processing"
                    >
                        <template #icon><Power aria-hidden="true" /></template>
                        Switch maintenance mode on
                    </Button>
                </div>
            </form>
        </AdminSection>

        <!-- Caches -->
        <AdminSection
            title="Caches and rebuilds"
            description="Run these after a deploy, or when a change does not show on the site."
        >
            <ul class="grid gap-4">
                <li
                    v-for="task in tasks"
                    :key="task.value"
                    class="flex flex-wrap items-center justify-between gap-3 border-b pb-4 last:border-b-0 last:pb-0"
                >
                    <div class="max-w-xl">
                        <p class="text-sm font-medium">{{ task.label }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ task.description }}
                        </p>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        :loading="running === task.value"
                        :disabled="running !== null && running !== task.value"
                        @click="runTask(task)"
                    >
                        <template #icon
                            ><RefreshCw aria-hidden="true"
                        /></template>
                        Run
                    </Button>
                </li>
                <li
                    v-for="item in later"
                    :key="item.key"
                    class="flex flex-wrap items-center justify-between gap-3 border-b pb-4 last:border-b-0 last:pb-0"
                >
                    <div class="max-w-xl">
                        <p class="text-sm font-medium">{{ item.label }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ item.description }}
                        </p>
                    </div>
                    <ReasonButton
                        type="button"
                        variant="outline"
                        :reason="item.reason"
                    >
                        Run
                    </ReasonButton>
                </li>
            </ul>
        </AdminSection>

        <!-- Page snapshots (SEO-REN-06, SEO-REN-09) -->
        <AdminSection
            v-if="snapshots.mode === 'snapshots'"
            title="Page snapshots"
            description="Pages served without their pre-rendered copy in the last 24 hours. Render a page to give crawlers its full content."
        >
            <div
                v-if="coverageLow && snapshots.health"
                role="alert"
                class="mb-5 flex gap-3 rounded-lg border border-warning-200 bg-warning-50 p-4 text-sm text-warning-700"
            >
                <TriangleAlert
                    class="mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />
                <p>
                    Snapshot coverage is
                    {{ snapshots.health.coverage.toLocaleString('en-GB') }} %,
                    below the {{ snapshots.health.threshold }} % target.
                    <Link
                        :href="snapshotsIndex.url()"
                        class="font-medium underline underline-offset-4"
                        >See which pages</Link
                    >.
                </p>
            </div>
            <SnapshotMisses
                :misses="snapshots.misses"
                :total="snapshots.misses_total"
                :can-manage="canManageSeo && snapshots.github_set"
            />
            <p class="mt-4 text-sm text-muted-foreground">
                <Link
                    :href="snapshotsIndex.url()"
                    class="font-medium text-primary underline-offset-4 hover:underline"
                    >Open the Snapshots screen</Link
                >
                for coverage and stored copies.
            </p>
        </AdminSection>

        <!-- Application and data (CMP-ADM-INFO) -->
        <div
            v-if="application && data"
            class="grid gap-6 xl:grid-cols-2 xl:gap-8"
        >
            <AdminSection title="Application">
                <dl class="grid gap-3">
                    <div
                        v-for="row in application"
                        :key="row.label"
                        class="grid gap-x-4 sm:grid-cols-[11rem_1fr]"
                    >
                        <dt class="text-sm text-muted-foreground">
                            {{ row.label }}
                        </dt>
                        <dd class="text-sm font-semibold">
                            <span
                                class="mr-2 inline-block size-2 rounded-full align-middle"
                                :class="dot(row.status)"
                                aria-hidden="true"
                            />{{ row.value
                            }}<span class="sr-only">
                                ({{ statusText(row.status) }})</span
                            >
                            <span
                                v-if="row.hint"
                                class="block text-xs font-normal text-muted-foreground"
                                >{{ row.hint }}</span
                            >
                        </dd>
                    </div>
                </dl>
            </AdminSection>

            <AdminSection title="Data and jobs">
                <dl class="grid gap-3">
                    <div
                        v-for="row in data"
                        :key="row.label"
                        class="grid gap-x-4 sm:grid-cols-[11rem_1fr]"
                    >
                        <dt class="text-sm text-muted-foreground">
                            {{ row.label }}
                        </dt>
                        <dd class="text-sm font-semibold">
                            <span
                                class="mr-2 inline-block size-2 rounded-full align-middle"
                                :class="dot(row.status)"
                                aria-hidden="true"
                            />{{ row.value
                            }}<span class="sr-only">
                                ({{ statusText(row.status) }})</span
                            >
                            <span
                                v-if="row.hint"
                                class="block text-xs font-normal text-muted-foreground"
                                >{{ row.hint }}</span
                            >
                        </dd>
                    </div>
                </dl>
            </AdminSection>
        </div>
    </div>
</template>
