import { ApplicationConfig } from '@angular/core';
import { routes } from './app.routes';
import { provideCore } from './core/core.providers';

export const appConfig: ApplicationConfig = {
  providers: [provideCore(routes)],
};
