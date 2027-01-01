import {
  ChangeDetectionStrategy,
  Component,
  ViewEncapsulation,
  input,
  signal,
} from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { TablerIcon } from '@tabler/icons-angular';
import { Icon } from '../icon/icon';
import { InterestPoll } from '../interest-poll/interest-poll';

// The place of a section or a filter not built yet: what it will do goes in the content.
@Component({
  selector: 'app-feature-teaser',
  imports: [TranslocoPipe, Icon, InterestPoll],
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'feature-teaser', '[class.feature-teaser--shown]': 'shown()' },
  template: `@if (shown()) {
      <p class="feature-teaser__soon">{{ 'ui.soon.text' | transloco }}</p>
      <h2 class="feature-teaser__heading">
        @if (icon(); as icon) {
          <app-icon [icon]="icon" />
        }
        {{ heading() }}
      </h2>
      <div class="feature-teaser__body"><ng-content /></div>
    }
    <app-interest-poll
      [feature]="feature()"
      [label]="heading()"
      (answered)="shown.set(!$event)"
    />`,
  styles: `
    /* Empty until the answer is known: an account that gave one never sees the box again. */
    .feature-teaser {
      display: block;
    }

    .feature-teaser--shown {
      display: flex;
      flex-direction: column;
      gap: var(--space-3);
      padding: var(--space-6);
      border: 1px dashed var(--line);
      border-radius: var(--radius-panel);
    }

    .feature-teaser__soon {
      margin: 0;
      color: var(--muted);
    }

    .feature-teaser__heading {
      display: flex;
      align-items: center;
      gap: var(--space-2);
      margin: 0;
      font-size: var(--text-heading);
    }

    .feature-teaser__body {
      color: var(--ink-soft);
    }

    .feature-teaser__body:empty {
      display: none;
    }
  `,
})
export class FeatureTeaser {
  /** The feature's name in the back office, such as "recipes-price-filter". */
  readonly feature = input.required<string>();
  readonly heading = input.required<string>();
  readonly icon = input<TablerIcon>();

  protected readonly shown = signal(false);
}
