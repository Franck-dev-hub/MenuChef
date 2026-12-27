import { Type } from '@angular/core';
import {
  LucideBookOpen,
  LucideCalendarDays,
  LucideChefHat,
  LucideIcon,
  LucideRefrigerator,
  LucideShoppingCart,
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
    path: 'recipes',
    key: 'recipes',
    icon: LucideBookOpen,
    load: () => import('./features/recipes/recipes-page').then((page) => page.RecipesPage),
  },
  {
    path: 'week',
    key: 'week',
    icon: LucideCalendarDays,
    load: () => import('./features/week/week-page').then((page) => page.WeekPage),
  },
  {
    path: 'shopping',
    key: 'shopping',
    icon: LucideShoppingCart,
    load: () => import('./features/shopping/shopping-page').then((page) => page.ShoppingPage),
  },
  {
    path: 'fridge',
    key: 'fridge',
    icon: LucideRefrigerator,
    load: () => import('./features/fridge/fridge-page').then((page) => page.FridgePage),
  },
  { path: 'quisto', key: 'quisto', icon: LucideChefHat },
];
