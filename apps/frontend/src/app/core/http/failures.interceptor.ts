import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { LanguageService } from '../i18n/language.service';
import { LastFailure } from './last-failure.service';

const UNAVAILABLE = [502, 503, 504];

export const failuresInterceptor: HttpInterceptorFn = (request, next) => {
  const router = inject(Router);
  const language = inject(LanguageService);
  const last = inject(LastFailure);

  return next(request).pipe(
    catchError((error: unknown) => {
      if (error instanceof HttpErrorResponse && error.status !== 401) {
        last.failure.set({
          method: request.method,
          // The path only: a query may carry a reset link's hash.
          path: request.url.split('?')[0],
          status: error.status,
          at: new Date().toISOString(),
        });
      }
      // The API is down or restarting: the maintenance page shows in place, so a reload tries the same URL.
      if (error instanceof HttpErrorResponse && UNAVAILABLE.includes(error.status)) {
        void router.navigate(['/', language.language(), 'maintenance'], {
          skipLocationChange: true,
        });
      }

      return throwError(() => error);
    }),
  );
};
