/** One row of the Errors view (App\Http\Resources\Admin\ErrorRowResource). */
export type ErrorRow = {
    id: number;
    channel: 'server' | 'client';
    source: string;
    message: string;
    exception: string | null;
    location: string | null;
    url: string | null;
    user_agent: string | null;
    trace: string | null;
    occurrences: number;
    first_seen_at: string;
    last_seen_at: string;
};

/** One row of a CMP-ADM-INFO panel (App\Queries\Admin\SystemStatus). */
export type InfoRow = {
    label: string;
    value: string;
    status: 'ok' | 'warning' | 'muted';
    hint: string | null;
};

export type CacheTaskItem = {
    value: string;
    label: string;
    description: string;
};

/** A CMS-CACHE-005 job whose engine is built in a later phase. */
export type LaterTask = {
    key: string;
    label: string;
    description: string;
    reason: string;
};

export type MaintenanceMode = {
    active: boolean;
    message: string;
    allowed_ips: string[];
    retry_choices: Array<{ value: number; label: string }>;
    retry_minutes: number;
    secret: string | null;
    bypass_url: string | null;
    suggested_secret: string;
    started_at: string | null;
    started_by: string | null;
};

/** One entry of the command palette (App\Queries\Admin\CommandPaletteSearch). */
export type PaletteItem = {
    id: string;
    title: string;
    hint: string | null;
    href: string;
    icon: string;
};

export type PaletteGroup = {
    key: string;
    label: string;
    items: PaletteItem[];
};
