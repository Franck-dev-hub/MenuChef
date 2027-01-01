import { InjectionToken, Provider } from '@angular/core';

/** An outside account that opens ours: its name is the one of the API's class. */
export interface ExternalProvider {
  readonly name: string;
  readonly label: string;
  /** Served by the app itself: a sign-in page loads nothing from elsewhere. */
  readonly logo: string;
}

export const PROJECT_EXTERNAL_PROVIDERS = new InjectionToken<readonly ExternalProvider[]>(
  'PROJECT_EXTERNAL_PROVIDERS',
);

/** For a project's own provider, in its app.config.ts: an option fills external.providers.ts. */
export function provideExternalProvider(provider: ExternalProvider): Provider {
  return { provide: PROJECT_EXTERNAL_PROVIDERS, multi: true, useValue: provider };
}
