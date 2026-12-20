import { provideHttpClient, withFetch, withInterceptors } from '@angular/common/http';
import { inject, provideAppInitializer, provideBrowserGlobalErrorListeners } from '@angular/core';
import { Routes, provideRouter, withComponentInputBinding } from '@angular/router';
import { OPTION_PROVIDERS } from '../option.providers';
import { failuresInterceptor } from './http/failures.interceptor';
import { provideI18n } from './i18n/i18n.providers';
import { ThemeService } from './theme/theme.service';

export function provideCore(routes: Routes) {
  return [
    provideBrowserGlobalErrorListeners(),
    provideRouter(routes, withComponentInputBinding()),
    provideHttpClient(withFetch(), withInterceptors([failuresInterceptor])),
    provideI18n(),
    provideAppInitializer(() => {
      inject(ThemeService);
    }),
    ...OPTION_PROVIDERS,
  ];
}
