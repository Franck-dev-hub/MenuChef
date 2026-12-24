import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { DOCUMENT, Injector, inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AccountService } from '../account/account.service';
import { LanguageService } from '../i18n/language.service';
import { LastFailure } from './last-failure.service';
import { MaintenanceNotice } from './maintenance-notice.service';

const UNAVAILABLE = [502, 503, 504];

export const failuresInterceptor: HttpInterceptorFn = (request, next) => {
  const router = inject(Router);
  const language = inject(LanguageService);
  const last = inject(LastFailure);
  const maintenance = inject(MaintenanceNotice);
  const injector = inject(Injector);
  const location = inject(DOCUMENT).location;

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
      // Except on the sign-in page, in maintenance: an admin logs in there, and keeps the app.
      // Read at the error: the auth option's AccountService needs HttpClient, which needs this.
      const signIn = injector.get(AccountService).signInPath;
      const signingIn = signIn !== null && location.pathname.split('/')[2] === signIn;
      if (error instanceof HttpErrorResponse && UNAVAILABLE.includes(error.status) && !signingIn) {
        maintenance.read(error.error);
        void router.navigate(['/', language.language(), 'maintenance'], {
          skipLocationChange: true,
        });
      }

      return throwError(() => error);
    }),
  );
};
