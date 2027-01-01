import {
  afterNextRender,
  ChangeDetectionStrategy,
  Component,
  DOCUMENT,
  inject,
  input,
  ViewEncapsulation,
} from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';

/** The first link of a page, as RGAA 12.7 asks: it shows once focused and moves the focus to the content. */
@Component({
  selector: 'app-skip-link',
  imports: [TranslocoPipe],
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  template: `<a class="skip-link" href="#main" (click)="skip($event)">{{
    'ui.skip' | transloco
  }}</a>`,
  styles: `
    .skip-link {
      position: fixed;
      top: var(--space-2);
      left: var(--space-2);
      z-index: 2;
      padding: var(--space-2) var(--space-3);
      border-radius: var(--radius-control);
      background: var(--accent);
      color: var(--on-accent);
      font-weight: 700;
      text-decoration: none;
      transform: translateY(-200%);
    }

    .skip-link:focus-visible {
      transform: none;
    }
  `,
})
export class SkipLink {
  /** A page whose header sits inside <main> skips to its title instead. */
  readonly target = input('main');

  private readonly document = inject(DOCUMENT);

  constructor() {
    // The link's target: app.html's <main> has no id of its own.
    afterNextRender(() =>
      this.document.querySelector('main:not([id])')?.setAttribute('id', 'main'),
    );
  }

  // A fragment link would navigate under <base href>: the focus moves by hand.
  protected skip(event: Event): void {
    event.preventDefault();
    const target = this.document.querySelector<HTMLElement>(this.target());
    target?.setAttribute('tabindex', '-1');
    target?.focus();
  }
}
