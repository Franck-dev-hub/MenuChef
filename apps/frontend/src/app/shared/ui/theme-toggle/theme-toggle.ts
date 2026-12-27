import {
  ChangeDetectionStrategy,
  Component,
  input,
  output,
  ViewEncapsulation,
} from '@angular/core';
import { LucideMoon, LucideSun } from '@lucide/angular';
import { Icon } from '../icon/icon';

// Light or dark in one tap, for pages without the settings; it shows the theme it switches to.
@Component({
  selector: 'app-theme-toggle',
  imports: [Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'theme-toggle' },
  template: `<button
    class="theme-toggle__button"
    type="button"
    [attr.aria-label]="label()"
    (click)="flip.emit()"
  >
    <app-icon class="theme-toggle__icon" [icon]="dark() ? sun : moon" />
  </button>`,
  styles: `
    .theme-toggle {
      display: inline-flex;
    }

    .theme-toggle__button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: var(--target-min);
      height: var(--target-min);
      padding: 0;
      border: 0;
      border-radius: var(--radius-pill);
      background: transparent;
      color: var(--ink-soft);
      cursor: pointer;
    }

    .theme-toggle__icon {
      width: 1.25rem;
      height: 1.25rem;
    }

    @media (hover: hover) {
      .theme-toggle__button:hover {
        box-shadow: inset 0 0 0 1px var(--hover-edge);
        color: var(--ink);
      }
    }
  `,
})
export class ThemeToggle {
  readonly dark = input.required<boolean>();
  /** Says what a tap does, such as "Thème sombre". */
  readonly label = input.required<string>();
  readonly flip = output<void>();

  protected readonly sun = LucideSun;
  protected readonly moon = LucideMoon;
}
