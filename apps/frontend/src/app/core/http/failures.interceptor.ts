import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { DOCUMENT, Injector, inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AccountService } from '../account/account.service';
import { LanguageService } from '../i18n/language.service';
import { LastFailure } from './last-failure.service';
import { MaintenanceNotice } from './maintenance-notice.service';

const UNAVAILABLE = [502, 503, 504];
// Where a login ends when it came back from an outside provider: see the auth option.
const EXTERNAL_LOGIN = 'external-login';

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
        const token = error.headers.get('X-Debug-Token');
        last.failure.set({
          method: request.method,
          // The path only: a query may carry a reset link's hash.
          path: request.url.split('?')[0],
          status: error.status,
          at: new Date().toISOString(),
          ...(token === null ? {} : { profiler: `/_profiler/${token}` }),
        });
      }
      // The API is down or restarting: the maintenance page shows in place, so a reload tries the same URL.
      // Except on the sign-in page, in maintenance: an admin logs in there, and keeps the app.
      // Read at the error: the auth option's AccountService needs HttpClient, which needs this.
      const signIn = injector.get(AccountService).signInPath;
      const signingIn =
        signIn !== null && [signIn, EXTERNAL_LOGIN].includes(location.pathname.split('/')[2]);
      if (
        error instanceof HttpErrorResponse &&
        UNAVAILABLE.includes(error.status) &&
        !signingIn &&
        !explained(error)
      ) {
        maintenance.read(error.error);
        void router.navigate(['/', language.language(), 'maintenance'], {
          skipLocationChange: true,
        });
      }

      return throwError(() => error);
    }),
  );
};

// A refusal with a code of its own, such as mail_off: the page that asked says it.
function explained(error: HttpErrorResponse): boolean {
  const code: unknown = error.error?.error;

  return typeof code === 'string' && code !== 'maintenance';
}
