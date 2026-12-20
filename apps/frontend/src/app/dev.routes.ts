import { Routes } from '@angular/router';

// The production build swaps this file for dev.routes.prod.ts: the styleguide never ships.
export const DEV_ROUTES: Routes = [
  {
    path: '_styleguide',
    loadComponent: () =>
      import('./features/styleguide/styleguide-page').then((page) => page.StyleguidePage),
  },
];
