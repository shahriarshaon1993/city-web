<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, useId } from 'vue';
import SocialIcon from '@/components/site/SocialIcon.vue';
import FooterColumn from '@/components/site/footer/FooterColumn.vue';
import MotionToggle from '@/components/site/footer/MotionToggle.vue';
import NewsletterForm from '@/components/site/NewsletterForm.vue';
import { buttonVariants } from '@/components/ui/button';
import { useCallbackDialog } from '@/composables/useCallbackDialog';
import { useConsent } from '@/composables/useConsent';
import { socialLinks } from '@/lib/contact';
import { formatPhone } from '@/lib/format';
import { lightLogoClass } from '@/lib/logo';
import { home } from '@/routes';
import type { SiteShared } from '@/types/site';

// CMP-FOOT-01, minimal (owner): dark scope on --gradient-dusk, hairline-separated
// bands with quiet small type. Brand + newsletter; footer_1…4 menus + offices
// (name, address, phone); top 8 areas as one line (SEO-ONP-005); then legal, ©,
// parent company, the "Reduce motion" toggle (SEO-A11Y-005) and social.
// Rows fade up in one batch on first view (MOT-STAGGER).
const page = usePage<SiteShared>();
const site = computed(() => page.props.site);
const footer = computed(() => page.props.footer);
const menus = computed(() => page.props.menus);
const social = computed(() => socialLinks(site.value.social));

const callback = useCallbackDialog();
const { openPreferences } = useConsent();

const ids = {
    newsletter: useId(),
    offices: useId(),
    locations: useId(),
};

function officeLine(office: {
    address: string;
    city: string;
    postal_code: string | null;
}): string {
    return [office.address, office.city, office.postal_code]
        .filter(Boolean)
        .join(', ');
}

function isCurrent(url: string): boolean {
    return page.url.split(/[?#]/)[0] === url;
}

const linkClass =
    'inline-flex min-h-11 items-center rounded-sm text-muted-foreground transition-colors duration-(--dur-fast) hover:text-foreground aria-[current=page]:text-foreground md:min-h-8';
</script>

<template>
    <footer
        id="site-footer"
        class="theme-dark bg-(image:--gradient-dusk) text-foreground"
    >
        <div
            v-reveal.stagger
            class="mx-auto flex max-w-content flex-col gap-8 px-4 pt-14 pb-6 sm:px-6 lg:gap-10 lg:px-8 lg:pt-16 xl:px-10"
        >
            <!-- Brand + newsletter -->
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-8">
                <div class="flex flex-col gap-4 lg:col-span-5">
                    <Link :href="home()" class="self-start rounded-sm">
                        <img
                            :src="site.logos.light"
                            :alt="site.name"
                            width="600"
                            height="145"
                            loading="lazy"
                            class="h-9 w-auto"
                            :class="lightLogoClass(site.logos)"
                        />
                    </Link>
                    <p class="max-w-sm text-sm text-muted-foreground">
                        {{ site.footer.about }}
                    </p>
                </div>

                <section
                    v-if="site.footer.newsletter"
                    :aria-labelledby="ids.newsletter"
                    class="flex flex-col gap-3 lg:col-span-5 lg:col-start-8"
                >
                    <h2
                        :id="ids.newsletter"
                        class="text-overline text-muted-foreground uppercase"
                    >
                        {{ site.footer.newsletter_title }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ site.footer.newsletter_text }}
                    </p>
                    <NewsletterForm location="footer" />
                </section>
            </div>

            <!-- Menus + offices -->
            <div
                class="grid gap-x-8 gap-y-10 border-t border-border pt-8 lg:grid-cols-12"
            >
                <nav
                    aria-label="Footer"
                    class="grid gap-x-8 text-sm md:grid-cols-4 lg:col-span-8"
                >
                    <FooterColumn
                        v-for="column in footer.columns"
                        :key="column.menu"
                        :heading="column.heading"
                        :items="menus[column.menu]"
                        :is-current="isCurrent"
                    />
                </nav>

                <section
                    :aria-labelledby="ids.offices"
                    class="flex flex-col gap-3 text-sm lg:col-span-4"
                >
                    <h2
                        :id="ids.offices"
                        class="text-overline text-muted-foreground uppercase"
                    >
                        {{ footer.offices_heading }}
                    </h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <address
                            v-for="office in footer.offices"
                            :key="office.id"
                            class="flex flex-col gap-0.5 text-muted-foreground not-italic"
                        >
                            <span class="font-medium text-foreground">{{
                                office.name
                            }}</span>
                            <span>{{ officeLine(office) }}</span>
                            <span class="flex flex-wrap gap-x-4">
                                <a
                                    v-for="phone in office.phones"
                                    :key="phone"
                                    :href="`tel:${phone}`"
                                    :class="linkClass"
                                    class="tabular"
                                >
                                    {{ formatPhone(phone) }}
                                </a>
                            </span>
                        </address>
                    </div>
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        class="inline-flex min-h-11 items-center self-start rounded-sm underline underline-offset-4 transition-colors duration-(--dur-fast) hover:text-primary md:min-h-8"
                        @click="callback.open()"
                    >
                        Request a call back
                    </button>
                </section>
            </div>

            <!-- Top 8 areas: one quiet line -->
            <nav
                v-if="footer.locations.length > 0"
                :aria-labelledby="ids.locations"
                class="flex flex-col gap-x-8 gap-y-1 text-sm lg:flex-row lg:items-center"
            >
                <h2
                    :id="ids.locations"
                    class="text-overline whitespace-nowrap text-muted-foreground uppercase"
                >
                    {{ footer.locations_heading }}
                </h2>
                <ul class="flex flex-wrap gap-x-6">
                    <li v-for="area in footer.locations" :key="area.id">
                        <Link
                            :href="area.url"
                            :aria-current="
                                isCurrent(area.url) ? 'page' : undefined
                            "
                            :class="linkClass"
                        >
                            <span class="link-line">{{ area.label }}</span>
                        </Link>
                    </li>
                </ul>
            </nav>

            <!-- Legal · © · parent company · motion toggle · social -->
            <div
                class="flex flex-col gap-5 border-t border-border pt-6 text-sm lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-col gap-1">
                    <nav aria-label="Legal">
                        <ul class="flex flex-wrap gap-x-6">
                            <li v-for="item in menus.legal" :key="item.id">
                                <Link
                                    :href="item.url"
                                    :aria-current="
                                        isCurrent(item.url) ? 'page' : undefined
                                    "
                                    :class="linkClass"
                                >
                                    <span class="link-line">{{
                                        item.label
                                    }}</span>
                                </Link>
                            </li>
                            <li>
                                <!-- CMP-COOKIE-01: the choice can be changed at any time. -->
                                <button
                                    type="button"
                                    aria-haspopup="dialog"
                                    :class="linkClass"
                                    @click="openPreferences()"
                                >
                                    <span class="link-line"
                                        >Cookie settings</span
                                    >
                                </button>
                            </li>
                        </ul>
                    </nav>
                    <div
                        class="flex flex-wrap items-center gap-x-6 text-muted-foreground"
                    >
                        <p>{{ site.footer.copyright }}</p>
                        <p
                            v-if="
                                site.footer.show_parent_company &&
                                site.parent_company
                            "
                        >
                            <a
                                v-if="site.parent_company.url"
                                :href="site.parent_company.url"
                                :class="linkClass"
                                class="underline underline-offset-4"
                            >
                                A {{ site.parent_company.name }} company
                            </a>
                            <template v-else>
                                A {{ site.parent_company.name }} company
                            </template>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                    <MotionToggle />
                    <ul
                        v-if="social.length > 0"
                        class="-mr-2.5 flex flex-wrap gap-1 max-lg:-ml-2.5"
                    >
                        <li v-for="link in social" :key="link.network">
                            <a
                                :href="link.url"
                                target="_blank"
                                rel="noopener"
                                :aria-label="link.label"
                                :class="
                                    buttonVariants({
                                        variant: 'ghost',
                                        size: 'icon',
                                    })
                                "
                            >
                                <SocialIcon
                                    :network="link.network"
                                    class="size-5"
                                />
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>
</template>
