import { HttpErrorResponse, HttpEvent, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Observable, catchError, from, switchMap, throwError } from 'rxjs';
import { NativeSession } from '../platform/native-session';

// A native build serves the web app itself: its API calls go to the deployed site, with the token.
export const nativeInterceptor: HttpInterceptorFn = (request, next) => {
  const session = inject(NativeSession);
  const url = session.apiUrl(request.url);
  if (url === request.url) {
    return next(request);
  }

  const send = (): Observable<HttpEvent<unknown>> => {
    const token = session.bearer();
    const entry = session.entry();
    const headers: Record<string, string> = {};
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }
    // The preprod's Caddy checks it apart from the token, then removes it.
    if (entry) {
      headers['X-Preprod-Auth'] = entry;
    }

    return next(request.clone({ url, setHeaders: headers })).pipe(
      catchError((error: unknown) => {
        if (!refusedByPreprod(error)) {
          return throwError(() => error);
        }
        // Sent before a new login was given: it goes again with it, without asking twice.
        const retry = session.entry() !== null && session.entry() !== entry;

        // Not a logout: only a 401 of the API itself drops the token.
        return from(retry ? Promise.resolve() : session.askEntry()).pipe(switchMap(send));
      }),
    );
  };

  return send();
};

// Caddy's refusal, told apart from the API's own 401: see docker/caddy/proxy.preprod.Caddyfile.
function refusedByPreprod(error: unknown): boolean {
  return (
    error instanceof HttpErrorResponse &&
    error.status === 401 &&
    error.error?.error === 'preprod_auth'
  );
}
