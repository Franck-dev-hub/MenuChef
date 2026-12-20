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

// Phones only: the side menu carries the brand and the account from 56rem.
@Component({
  selector: 'app-top-bar',
  imports: [RouterLink, Logo, AccountButton],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'top-bar' },
  template: `<a class="top-bar__brand" [routerLink]="home()"> <app-logo />{{ name() }} </a>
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

    @media (min-width: 56rem) {
      .top-bar {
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
