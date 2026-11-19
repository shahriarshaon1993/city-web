<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Eye, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import ErrorDetailSheet from '@/components/admin/errors/ErrorDetailSheet.vue';
import ListPageHeader from '@/components/admin/ListPageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import DataTable from '@/components/admin/data-table/DataTable.vue';
import HighlightText from '@/components/admin/data-table/HighlightText.vue';
import { useConfirm } from '@/composables/useConfirm';
import { formatDateTime, timeAgo } from '@/lib/admin-format';
import { bulk, destroy } from '@/routes/admin/errors';
import type {
    DataTableBulkAction,
    DataTableColumn,
    DataTableRowAction,
    ErrorRow,
    FilterDef,
    FilterOption,
    TableMeta,
    TableSelection,
    TableViewItem,
} from '@/types';

// ADM-SCR-19 Errors (SEO-ANA-006): server exceptions and browser errors grouped by message.
// Clearing is for good: it is monitoring data, so there is no Recycle bin.
const props = defineProps<{
    rows: ErrorRow[];
    meta: TableMeta;
    views: TableViewItem[];
    filterOptions: Record<string, FilterOption[]>;
    canShareViews: boolean;
    keep: number;
    retentionDays: number;
}>();

const columns: DataTableColumn[] = [
    {
        id: 'message',
        label: 'Message',
        required: true,
        sortable: true,
        width: 440,
    },
    { id: 'channel', label: 'Where', width: 120 },
    {
        id: 'occurrences',
        label: 'Times',
        sortable: true,
        width: 100,
        align: 'right',
    },
    { id: 'last_seen_at', label: 'Last seen', sortable: true, width: 190 },
    {
        id: 'first_seen_at',
        label: 'First seen',
        sortable: true,
        width: 140,
        hidden: true,
    },
    { id: 'url', label: 'Last address', width: 280, hidden: true },
];

const filters = computed<FilterDef[]>(() => [
    {
        id: 'channel',
        label: 'Where',
        kind: 'enum',
        options: props.filterOptions.channel,
    },
    { id: 'occurrences', label: 'Times', kind: 'number' },
    { id: 'last_seen', label: 'Last seen', kind: 'date' },
    { id: 'first_seen', label: 'First seen', kind: 'date' },
]);

const confirm = useConfirm();
const detail = ref<ErrorRow | null>(null);
const detailOpen = ref(false);

function show(row: ErrorRow): void {
    detail.value = row;
    detailOpen.value = true;
}

async function clearOne(row: ErrorRow): Promise<void> {
    const answer = await confirm({
        title: 'Clear this error?',
        subject: row.message.slice(0, 120),
        description:
            'It is removed from the list for good. If it happens again it is listed again, with the count starting from 1.',
        confirmLabel: 'Clear error',
        destructive: true,
    });

    if (answer) {
        router.delete(destroy.url(row.id), { preserveScroll: true });
    }
}

async function clearMany(selection: TableSelection): Promise<void> {
    const noun = selection.count === 1 ? 'error' : 'errors';
    const answer = await confirm({
        title: `Clear ${selection.count} ${noun}?`,
        description:
            'They are removed from the list for good. An error that happens again is listed again.',
        confirmLabel: `Clear ${noun}`,
        destructive: true,
        typeToConfirm:
            selection.count > 20 ? `DELETE ${selection.count}` : undefined,
    });

    if (answer) {
        router.post(
            bulk.url(),
            selection.all
                ? { all: true, ...selection.query }
                : { ids: selection.ids },
            { preserveScroll: true },
        );
    }
}

const rowActions = (row: ErrorRow): DataTableRowAction[] => [
    {
        id: 'details',
        label: 'View details',
        icon: Eye,
        onSelect: () => show(row),
    },
    {
        id: 'clear',
        label: 'Clear',
        icon: Trash2,
        destructive: true,
        onSelect: () => void clearOne(row),
    },
];

const bulkActions: DataTableBulkAction[] = [
    {
        id: 'clear',
        label: 'Clear',
        icon: Trash2,
        destructive: true,
        run: (selection) => void clearMany(selection),
    },
];
</script>

<template>
    <Head title="Errors" />

    <ListPageHeader
        title="Errors"
        :description="`Server exceptions and browser errors from the public site, grouped by message. Shows the newest ${keep}; entries unseen for ${retentionDays} days are removed.`"
    />

    <DataTable
        table-key="error-events"
        noun="error"
        :columns="columns"
        :rows="rows"
        :meta="meta"
        :filters="filters"
        :views="views"
        :can-share-views="canShareViews"
        search-placeholder="Search message, exception or address"
        :row-label="(row: ErrorRow) => row.message"
        :row-actions="rowActions"
        :bulk-actions="bulkActions"
        selectable
        empty-title="No errors recorded"
        empty-description="When the site throws an error, or a visitor's browser reports one, it appears here with how often it happened. An empty list is good news."
        @row-click="show"
    >
        <template #cell-message="{ row, search }">
            <span
                class="block max-w-[28rem] truncate font-mono text-[13px]"
                :title="row.message"
            >
                <HighlightText :text="row.message" :term="search" />
            </span>
            <span
                v-if="row.exception"
                class="block max-w-[28rem] truncate text-xs text-muted-foreground"
                >{{ row.exception }}</span
            >
        </template>
        <template #cell-channel="{ row }">
            <StatusBadge
                :label="row.channel === 'server' ? 'Server' : 'Browser'"
                :tone="row.channel === 'server' ? 'error' : 'warning'"
            />
        </template>
        <template #cell-occurrences="{ row }">
            <span class="tabular-nums">{{
                row.occurrences.toLocaleString('en-GB')
            }}</span>
        </template>
        <template #cell-last_seen_at="{ row }">
            <span class="tabular-nums">{{
                formatDateTime(row.last_seen_at)
            }}</span>
            <span class="ml-2 text-xs text-muted-foreground">{{
                timeAgo(row.last_seen_at)
            }}</span>
        </template>
        <template #cell-first_seen_at="{ row }">
            <span class="tabular-nums">{{
                formatDateTime(row.first_seen_at).split(' · ')[0]
            }}</span>
        </template>
        <template #cell-url="{ row }">
            <span
                v-if="row.url"
                class="block max-w-64 truncate"
                :title="row.url"
                >{{ row.url }}</span
            >
            <span v-else class="text-muted-foreground">—</span>
        </template>
    </DataTable>

    <ErrorDetailSheet v-model:open="detailOpen" :error="detail" />
</template>
