import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { NativeSession } from '../platform/native-session';

// A native build serves the web app itself: its API calls go to the deployed site, with the token.
export const nativeInterceptor: HttpInterceptorFn = (request, next) => {
  const session = inject(NativeSession);
  const url = session.apiUrl(request.url);
  if (url === request.url) {
    return next(request);
  }
  const token = session.bearer();

  return next(
    request.clone({ url, setHeaders: token ? { Authorization: `Bearer ${token}` } : {} }),
  );
};
