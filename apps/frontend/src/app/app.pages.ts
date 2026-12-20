import { Type } from '@angular/core';
import {
  LucideBookOpen,
  LucideCalendarDays,
  LucideChartColumn,
  LucideIcon,
  LucideLayers,
  LucideLayoutDashboard,
} from '@lucide/angular';

export interface AppPage {
  /** The path under /:lang/, never empty: the root is the landing. The key names its label. */
  readonly path: string;
  readonly key: string;
  readonly icon: LucideIcon;
  /** Without it, the tab shows "coming soon" until its screen exists. */
  readonly load?: () => Promise<Type<unknown>>;
}

// The tabs of the app, in order: 3 or 5, so the phone bar keeps the main page in its middle.
// The routes and the menu are both built from this list: list a new page's key in app.html too.
export const APP_PAGES: readonly AppPage[] = [
  {
    path: 'dashboard',
    key: 'dashboard',
    icon: LucideLayoutDashboard,
    load: () => import('./features/dashboard/dashboard-page').then((page) => page.DashboardPage),
  },
  { path: 'page-2', key: 'page2', icon: LucideLayers },
  { path: 'page-3', key: 'page3', icon: LucideChartColumn },
  { path: 'page-4', key: 'page4', icon: LucideCalendarDays },
  { path: 'page-5', key: 'page5', icon: LucideBookOpen },
];
