import { ChangeDetectionStrategy, Component, ViewEncapsulation, input, model } from '@angular/core';
import { LucideMinus, LucidePlus } from '@lucide/angular';
import { Icon } from '../icon/icon';

/** A whole number with − and + buttons, such as servings. */
@Component({
  selector: 'app-stepper',
  imports: [Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'stepper' },
  template: `<button
      class="stepper__button"
      type="button"
      [attr.aria-label]="less()"
      [disabled]="value() <= min()"
      (click)="value.set(value() - 1)"
    >
      <app-icon [icon]="icons.minus" />
    </button>
    <output class="stepper__value" aria-live="polite" [attr.aria-label]="label()">{{
      value()
    }}</output>
    <button
      class="stepper__button"
      type="button"
      [attr.aria-label]="more()"
      [disabled]="value() >= max()"
      (click)="value.set(value() + 1)"
    >
      <app-icon [icon]="icons.plus" />
    </button>`,
  styles: `
    .stepper {
      display: inline-flex;
      align-items: center;
      gap: var(--space-1);
      border: 1px solid var(--line);
      border-radius: var(--radius-pill);
      background: var(--surface);
    }

    .stepper__button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: var(--target-min);
      height: var(--target-min);
      border: 0;
      border-radius: var(--radius-pill);
      background: transparent;
      color: var(--ink);
      cursor: pointer;
    }

    .stepper__button:hover:not(:disabled) {
      background: var(--hover);
    }

    .stepper__button:disabled {
      color: var(--muted);
      cursor: default;
    }

    .stepper__value {
      min-width: 2ch;
      text-align: center;
      font-weight: 600;
    }
  `,
})
export class Stepper {
  readonly value = model(1);
  readonly min = input(1);
  readonly max = input(50);
  /** The value's name for screen readers, such as "Servings". */
  readonly label = input.required<string>();
  readonly less = input.required<string>();
  readonly more = input.required<string>();

  protected readonly icons = { minus: LucideMinus, plus: LucidePlus };
}
