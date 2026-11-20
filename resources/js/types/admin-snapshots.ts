/** ADM-SCR-14 Snapshots tab and the Maintenance / Dashboard cards (App\Queries\Admin\SnapshotStatus). */

export type SnapshotMode = 'snapshots' | 'live' | 'off';

export type SnapshotMiss = {
    id: number;
    url: string;
    misses: number;
    last_missed_at: string;
};

export type SnapshotProblem = {
    path: string;
    state: 'missing' | 'stale';
};

/** The last coverage check (SEO-REN-09). */
export type SnapshotHealth = {
    checked_at: string;
    total: number;
    current: number;
    stale: number;
    missing: number;
    unavailable: number;
    coverage: number;
    threshold: number;
    problems: SnapshotProblem[];
};

export type SnapshotStatus = {
    mode: SnapshotMode;
    secret_set: boolean;
    token_set: boolean;
    github_set: boolean;
    repository: string | null;
    stored: number;
    current: number;
    last_rendered_at: string | null;
    health: SnapshotHealth | null;
    misses: SnapshotMiss[];
    misses_total: number;
};
