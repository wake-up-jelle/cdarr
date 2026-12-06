import type { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import type { InertiaLinkProps } from '@inertiajs/vue3';

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: IconDefinition;
    badge?: number;
    children?: NavItem[];
};
