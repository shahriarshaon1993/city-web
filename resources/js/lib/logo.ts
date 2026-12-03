import type { SiteInfo } from '@/types/site';

/**
 * One logo file was set for both slots (Settings → General), so the "for dark
 * backgrounds" slot is still the dark-on-light artwork: show it as a white
 * silhouette on photos and dark surfaces instead of unreadable teal on dark.
 */
export function lightLogoClass(logos: SiteInfo['logos']): string {
    return logos.light === logos.dark ? 'brightness-0 invert' : '';
}
