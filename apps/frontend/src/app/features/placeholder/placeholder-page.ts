import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { TablerIcon } from '@tabler/icons-angular';
import { InterestPoll } from '../../shared/ui/interest-poll/interest-poll';
import { StatusPage } from '../../shared/ui/status-page/status-page';

// The page of a tab not built yet: its title and icon come from the route data of app.pages.ts.
@Component({
  selector: 'app-placeholder-page',
  imports: [TranslocoPipe, InterestPoll, StatusPage],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<app-status-page
    page
    [icon]="icon()"
    [heading]="title() | transloco"
    [text]="'ui.soon.text' | transloco"
  >
    <app-interest-poll [feature]="feature()" [label]="title() | transloco" />
  </app-status-page>`,
})
export class PlaceholderPage {
  /** A translation key, from the route data. */
  readonly title = input.required<string>();
  readonly icon = input.required<TablerIcon>();

  // The page's key in app.pages.ts, the end of "app.pages.<key>": the back office shows it.
  protected readonly feature = computed(() => this.title().split('.').at(-1) ?? '');
}
