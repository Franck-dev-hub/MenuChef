import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { LanguageService } from '../i18n/language.service';

// The API writes its mails in the app's language, not the browser's: it reads it here.
export const languageInterceptor: HttpInterceptorFn = (request, next) => {
  if (!request.url.startsWith('/api/')) {
    return next(request);
  }

  return next(
    request.clone({ setHeaders: { 'Accept-Language': inject(LanguageService).language() } }),
  );
};
