import { provideHttpClient, withFetch, withInterceptors } from '@angular/common/http';
import { inject, provideAppInitializer, provideBrowserGlobalErrorListeners } from '@angular/core';
import { Routes, provideRouter, withComponentInputBinding } from '@angular/router';
import { OPTION_PROVIDERS } from '../option.providers';
import { failuresInterceptor } from './http/failures.interceptor';
import { languageInterceptor } from './http/language.interceptor';
import { nativeInterceptor } from './http/native.interceptor';
import { provideI18n } from './i18n/i18n.providers';
import { NativeSession } from './platform/native-session';
import { PageMeta } from './shell/page-meta';
import { ThemeService } from './theme/theme.service';

export function provideCore(routes: Routes) {
  return [
    provideBrowserGlobalErrorListeners(),
    provideRouter(routes, withComponentInputBinding()),
    provideHttpClient(
      withFetch(),
      withInterceptors([languageInterceptor, nativeInterceptor, failuresInterceptor]),
    ),
    provideI18n(),
    provideAppInitializer(() => {
      inject(ThemeService);
    }),
    provideAppInitializer(() => inject(NativeSession).restore()),
    provideAppInitializer(() => inject(PageMeta).watch()),
    ...OPTION_PROVIDERS,
  ];
}
