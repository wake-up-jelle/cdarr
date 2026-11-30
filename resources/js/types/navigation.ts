import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { IconDefinition } from '@fortawesome/fontawesome-svg-core';

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: IconDefinition;
    isActive?: boolean;
};
