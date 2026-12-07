import type { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import type { InertiaLinkProps } from '@inertiajs/vue3';

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: IconDefinition;
    badge?: number;
    badgeKind?: 'primary' | 'warning' | 'danger';
    children?: NavItem[];
};
