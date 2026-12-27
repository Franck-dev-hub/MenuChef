import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { Checkbox } from '../../shared/ui/checkbox/checkbox';
import { AnalyticsService } from '../analytics/analytics.service';
import { NativeSession } from '../platform/native-session';

// Written by the matomo option: the opt-out the CNIL asks of a consent-free audience tool.
@Component({
  selector: 'app-audience-section',
  imports: [TranslocoPipe, Checkbox],
  providers: [provideTranslocoScope('analytics')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  // A native build measures nothing, so it has nothing to tell or refuse.
  template: `@if (!native) {
    <h2 class="audience__heading">{{ 'analytics.heading' | transloco }}</h2>
    <p class="audience__text">{{ 'analytics.text' | transloco }}</p>
    <app-checkbox [checked]="analytics.measured()" (checkedChange)="analytics.setMeasured($event)">
      {{ 'analytics.choice' | transloco }}
    </app-checkbox>
  }`,
  styles: `
    .audience__heading {
      margin: var(--space-6) 0 var(--space-2);
      font-size: var(--text-title);
      line-height: 1.75rem;
    }

    .audience__text {
      margin: 0 0 var(--space-3);
      color: var(--ink-soft);
    }
  `,
})
export class AudienceSection {
  protected readonly analytics = inject(AnalyticsService);
  protected readonly native = inject(NativeSession).native;
}
