import {
  ChangeDetectionStrategy,
  Component,
  input,
  output,
  ViewEncapsulation,
} from '@angular/core';
import { RouterLink } from '@angular/router';
import { AccountButton } from '../account-button/account-button';
import { Logo } from '../logo/logo';
import { SkipLink } from '../skip-link/skip-link';

// Phones only: the side menu carries the brand and the account from 56rem.
@Component({
  selector: 'app-top-bar',
  imports: [RouterLink, Logo, AccountButton, SkipLink],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'top-bar', role: 'banner' },
  template: `<app-skip-link class="top-bar__skip" />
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
    }
  `,
})
export class TopBar {
  readonly name = input.required<string>();
  readonly home = input.required<readonly string[]>();
  readonly account = output<HTMLElement>();
}
