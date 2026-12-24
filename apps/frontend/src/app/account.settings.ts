import { Type } from '@angular/core';

// Wires the auth feature into core's settings page from the app root: core/ may not import a feature.
export const accountSettings = (): Promise<Type<unknown>> =>
  import('./features/auth/account/account-settings').then((block) => block.AccountSettings);
