import { ChangeDetectionStrategy, Component, input, ViewEncapsulation } from '@angular/core';
import { SiteHeader } from '../../../shared/ui/site-header/site-header';

// The frame of the login, sign-up and password pages: one card, centred on a tinted ground.
@Component({
  selector: 'app-auth-card',
  imports: [SiteHeader],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'auth-card' },
  template: `<app-site-header [current]="current()" />
    <div class="auth-card__stage">
      <section class="auth-card__panel" [attr.aria-labelledby]="titleId">
        <h1 class="auth-card__title" [id]="titleId">{{ heading() }}</h1>
        <ng-content />
      </section>
    </div>`,
  styleUrl: './auth-card.css',
})
export class AuthCard {
  readonly heading = input.required<string>();
  readonly current = input<'sign-in' | 'sign-up'>();

  protected readonly titleId = 'auth-card-title';
}
