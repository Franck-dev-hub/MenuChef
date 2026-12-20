import { Routes } from '@angular/router';
import { signedIn } from './core/account/account.guards';
import { knownLanguage, withPreferredLanguage } from './core/i18n/language.guard';
import { DEV_ROUTES } from './dev.routes';
import { FEATURE_ROUTES } from './features.routes';
import { knownLegalPage } from './core/legal/legal-pages';
import { OPTION_ROUTES } from './option.routes';

export const routes: Routes = [
  {
    path: ':lang',
    canMatch: [knownLanguage],
    children: [
      ...OPTION_ROUTES,
      ...DEV_ROUTES,
      {
        path: 'settings',
        canMatch: [signedIn],
        loadComponent: () =>
          import('./features/settings/settings-page').then((page) => page.SettingsPage),
      },
      ...FEATURE_ROUTES,
      {
        path: 'about',
        loadComponent: () => import('./features/about/about-page').then((page) => page.AboutPage),
      },
      {
        path: 'legal/:page',
        canMatch: [knownLegalPage],
        loadComponent: () => import('./features/about/legal-page').then((page) => page.LegalPage),
      },
      { path: 'error/:code', loadComponent: errorPage },
      // Shown in place when the API answers 502, 503 or 504: see core/http/failures.interceptor.ts.
      { path: 'maintenance', loadComponent: errorPage, data: { code: '503', bare: true } },
      { path: '**', loadComponent: errorPage, data: { code: '404' } },
    ],
  },
  { path: '**', redirectTo: withPreferredLanguage },
];

function errorPage() {
  return import('./features/error/error-page').then((page) => page.ErrorPage);
}
