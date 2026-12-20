import { EnvironmentProviders, Provider } from '@angular/core';
import { provideAnalytics } from './core/analytics/analytics.providers';

// Written by the matomo option: replaces the empty core file.
export const OPTION_PROVIDERS: (Provider | EnvironmentProviders)[] = [provideAnalytics()];
