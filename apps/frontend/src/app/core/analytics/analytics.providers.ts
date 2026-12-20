import { inject, provideAppInitializer } from '@angular/core';
import { AnalyticsService } from './analytics.service';

export function provideAnalytics() {
  return provideAppInitializer(() => inject(AnalyticsService).start());
}
