<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ExternalLink, Search } from '@lucide/vue';
import { computed } from 'vue';
import AdminBreadcrumbs from '@/components/admin/AdminBreadcrumbs.vue';
import AdminThemeToggle from '@/components/admin/AdminThemeToggle.vue';
import AdminUserMenu from '@/components/admin/AdminUserMenu.vue';
import NotificationBell from '@/components/admin/notifications/NotificationBell.vue';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useCommandPalette } from '@/composables/useCommandPalette';
import { home } from '@/routes';
import type { AdminCrumb } from '@/types';

const { show: showPalette } = useCommandPalette();
const page = usePage();
const crumbs = computed(
    () => (page.props.breadcrumbs as AdminCrumb[] | undefined) ?? [],
);
</script>

<template>
    <!-- CMP-ADM-TOPBAR: 64 px, sticky, background/90 + blur, hairline below. -->
    <header
        class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b bg-background/90 px-4 backdrop-blur md:px-6 xl:px-8"
    >
        <SidebarTrigger class="-ml-2 size-11 lg:hidden" />
        <AdminBreadcrumbs :crumbs="crumbs" />

        <div class="ml-auto flex items-center gap-1 sm:gap-2">
            <!-- ADM-SCR-22: opens the command palette (also `/` and Ctrl/⌘+K). -->
            <button
                type="button"
                class="hidden h-11 w-80 items-center gap-2 rounded-lg border-transparent bg-muted px-3 text-sm text-muted-foreground transition-colors hover:bg-muted/70 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none lg:flex"
                aria-haspopup="dialog"
                @click="showPalette"
            >
                <Search class="size-4" aria-hidden="true" />
                <span class="flex-1 text-left">Search the dashboard</span>
                <kbd
                    class="rounded border bg-muted px-1.5 py-0.5 text-xs"
                    aria-hidden="true"
                    >/</kbd
                >
            </button>
            <Button
                variant="ghost"
                size="icon"
                class="lg:hidden"
                aria-haspopup="dialog"
                @click="showPalette"
            >
                <Search aria-hidden="true" />
                <span class="sr-only">Search the dashboard</span>
            </Button>

            <Button
                variant="outline"
                size="sm"
                as-child
                class="hidden sm:inline-flex"
            >
                <a :href="home().url" target="_blank" rel="noopener">
                    View site
                    <ExternalLink class="size-4" aria-hidden="true" />
                    <span class="sr-only">(opens in a new tab)</span>
                </a>
            </Button>

            <NotificationBell />

            <AdminThemeToggle />
            <AdminUserMenu />
        </div>
    </header>
</template>
