import {
  afterNextRender,
  ChangeDetectionStrategy,
  Component,
  DOCUMENT,
  inject,
  input,
  output,
  ViewEncapsulation,
} from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe } from '@jsverse/transloco';
import { AccountButton } from '../account-button/account-button';
import { Logo } from '../logo/logo';

// Phones only: the side menu carries the brand and the account from 56rem.
@Component({
  selector: 'app-top-bar',
  imports: [RouterLink, TranslocoPipe, Logo, AccountButton],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'top-bar', role: 'banner' },
  // The skip link comes first in the page, as RGAA 12.7 asks: it shows once focused.
  template: `<a class="top-bar__skip" href="#main" (click)="skip($event)">{{
      'ui.skip' | transloco
    }}</a>
    <a class="top-bar__brand" [routerLink]="home()"> <app-logo />{{ name() }} </a>
    <app-account-button compact (pressed)="account.emit($event)" />`,
  styles: `
    .top-bar {
      position: sticky;
      top: 0;
      z-index: 1;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: var(--space-3);
      min-height: 56px;
      padding: env(safe-area-inset-top) var(--space-2) 0 var(--space-4);
      background: var(--surface);
      border-bottom: 1px solid var(--line-soft);
    }

    .top-bar__brand {
      display: flex;
      align-items: center;
      gap: 10px;
      min-height: var(--target-min);
      color: var(--ink);
      font-family: var(--display-family);
      font-stretch: var(--display-stretch);
      font-size: 1.125rem;
      font-weight: 760;
      text-decoration: none;
    }

    .top-bar__skip {
      position: absolute;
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

    .top-bar__skip:focus-visible {
      transform: none;
    }

    /* The bar itself goes, its skip link stays: the side menu comes after the page in the DOM. */
    @media (min-width: 56rem) {
      /* A grid item keeps its z-index even static: above the side menu, which comes later. */
      .top-bar {
        position: static;
        z-index: 2;
        min-height: 0;
        padding: 0;
        border: 0;
      }

      .top-bar > :not(.top-bar__skip) {
        display: none;
      }

      .top-bar__skip {
        position: fixed;
      }
    }
  `,
})
export class TopBar {
  readonly name = input.required<string>();
  readonly home = input.required<readonly string[]>();
  readonly account = output<HTMLElement>();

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
    const main = this.document.querySelector('main');
    main?.setAttribute('tabindex', '-1');
    main?.focus();
  }
}
