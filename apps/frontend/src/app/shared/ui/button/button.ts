import {
  ChangeDetectionStrategy,
  Component,
  booleanAttribute,
  input,
  ViewEncapsulation,
} from '@angular/core';

export type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger';

@Component({
  selector: 'app-button',
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'button-host', '[class.button-host--block]': 'block()' },
  templateUrl: './button.html',
  styleUrl: './button.css',
})
export class Button {
  readonly variant = input<ButtonVariant>('primary');
  readonly type = input<'button' | 'submit' | 'reset'>('button');
  readonly disabled = input(false, { transform: booleanAttribute });
  readonly label = input<string>();
  /** Full width, for the one action at the end of a form on a phone. */
  readonly block = input(false, { transform: booleanAttribute });
}
