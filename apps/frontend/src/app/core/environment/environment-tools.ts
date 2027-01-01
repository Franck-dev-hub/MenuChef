import { InjectionToken } from '@angular/core';
import { AppEnvironment } from '../version/app-version.service';

/** A button of the project in the environment toolbar, such as one that loads demo data. */
export interface EnvironmentTool {
  /** Read by the team only, so not translated. */
  readonly label: string;
  readonly environments: readonly Exclude<AppEnvironment, 'prod'>[];
  readonly run: () => void | Promise<void>;
}

/** The project's own buttons, provided in app.config.ts. Import what they need inside `run`: prod then loads none of it. */
export const ENVIRONMENT_TOOLS = new InjectionToken<readonly EnvironmentTool[]>(
  'ENVIRONMENT_TOOLS',
);
