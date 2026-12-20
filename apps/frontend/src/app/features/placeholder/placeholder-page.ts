import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { LucideIcon } from '@lucide/angular';
import { StatusPage } from '../../shared/ui/status-page/status-page';

// The page of a tab not built yet: its title and icon come from the route data of app.pages.ts.
@Component({
  selector: 'app-placeholder-page',
  imports: [TranslocoPipe, StatusPage],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<app-status-page
    page
    [icon]="icon()"
    [heading]="title() | transloco"
    [text]="'ui.soon.text' | transloco"
  />`,
})
export class PlaceholderPage {
  /** A translation key, from the route data. */
  readonly title = input.required<string>();
  readonly icon = input.required<LucideIcon>();
}
