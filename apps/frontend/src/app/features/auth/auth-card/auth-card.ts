import { ChangeDetectionStrategy, Component, input, ViewEncapsulation } from '@angular/core';

// The frame of the login, sign-up and password pages: one card, centred on a tinted ground.
@Component({
  selector: 'app-auth-card',
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'auth-card' },
  template: `<section class="auth-card__panel" [attr.aria-labelledby]="titleId">
    <h1 class="auth-card__title" [id]="titleId">{{ heading() }}</h1>
    <ng-content />
  </section>`,
  styleUrl: './auth-card.css',
})
export class AuthCard {
  readonly heading = input.required<string>();

  protected readonly titleId = 'auth-card-title';
}
