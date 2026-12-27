import { InjectionToken, Type } from '@angular/core';

/** The app's own section of the settings page, provided in app.config.ts and loaded on demand. */
export const PROJECT_SETTINGS = new InjectionToken<() => Promise<Type<unknown>>>(
  'PROJECT_SETTINGS',
);
