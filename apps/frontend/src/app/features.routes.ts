import { Routes } from '@angular/router';
import { APP_PAGES } from './app.pages';
import { signedIn, visitor } from './core/account/account.guards';

// The screens of this project, under /:lang/: the landing, the tabs of app.pages.ts, then the rest.
// A screen of the app takes signedIn: with the auth option, it then needs an account.
export const FEATURE_ROUTES: Routes = [
  {
    path: '',
    pathMatch: 'full',
    canMatch: [visitor],
    loadComponent: () => import('./features/landing/landing-page').then((p) => p.LandingPage),
    data: { bare: true },
  },
  ...APP_PAGES.map((page) => ({
    path: page.path,
    pathMatch: 'full' as const,
    canMatch: [signedIn],
    loadComponent:
      page.load ??
      (() => import('./features/placeholder/placeholder-page').then((p) => p.PlaceholderPage)),
    data: { title: `app.pages.${page.key}`, icon: page.icon },
  })),
  // "new" before ":id", so it is never read as an id.
  {
    path: 'recipes/new',
    canMatch: [signedIn],
    loadComponent: () =>
      import('./features/recipes/recipe-edit/recipe-edit-page').then((p) => p.RecipeEditPage),
  },
  {
    path: 'recipes/:id',
    canMatch: [signedIn],
    loadComponent: () => import('./features/recipes/recipe/recipe-page').then((p) => p.RecipePage),
  },
  {
    path: 'recipes/:id/edit',
    canMatch: [signedIn],
    loadComponent: () =>
      import('./features/recipes/recipe-edit/recipe-edit-page').then((p) => p.RecipeEditPage),
  },
];
