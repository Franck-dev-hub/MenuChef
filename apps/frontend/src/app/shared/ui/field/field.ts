import {
  ChangeDetectionStrategy,
  booleanAttribute,
  Component,
  computed,
  forwardRef,
  input,
  model,
  output,
  signal,
} from '@angular/core';
import { ControlValueAccessor, NG_VALUE_ACCESSOR } from '@angular/forms';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { LucideCircleExclamationPoint, LucideIcon } from '@lucide/angular';
import { Icon } from '../icon/icon';

export type FieldType = 'text' | 'email' | 'password' | 'number' | 'search' | 'tel' | 'url';

let nextId = 0;

@Component({
  selector: 'app-field',
  imports: [TranslocoPipe, Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './field.html',
  styleUrl: './field.css',
  providers: [{ provide: NG_VALUE_ACCESSOR, useExisting: forwardRef(() => Field), multi: true }],
  // View only: as a provider it would also scope the pipes in the parent's bindings on <app-field>.
  viewProviders: [provideTranslocoScope('ui')],
})
export class Field implements ControlValueAccessor {
  readonly label = input.required<string>();
  readonly value = model('');
  readonly type = input<FieldType>('text');
  readonly hint = input<string>();
  readonly error = input<string>();
  readonly required = input(false, { transform: booleanAttribute });
  /** Marks the label "(optional)": forms mark the few optional fields, never the required ones. */
  readonly optional = input(false, { transform: booleanAttribute });
  readonly icon = input<LucideIcon>();
  readonly inputmode = input<string>();
  readonly disabled = input(false, { transform: booleanAttribute });
  readonly autocomplete = input<string>();
  readonly placeholder = input<string>();
  /** Keeps the error's line while there is none: an error shown on leaving the field moves nothing below it. */
  readonly reserveError = input(false, { transform: booleanAttribute });
  /** Errors show when the field is left, never while typing. */
  readonly blurred = output<void>();

  protected readonly alertIcon = LucideCircleExclamationPoint;
  protected readonly id = `field-${nextId++}`;
  protected readonly hintId = `${this.id}-hint`;
  protected readonly errorId = `${this.id}-error`;

  private readonly disabledByForm = signal(false);
  protected readonly revealed = signal(false);
  protected readonly isPassword = computed(() => this.type() === 'password');
  protected readonly inputType = computed(() =>
    this.isPassword() && this.revealed() ? 'text' : this.type(),
  );
  protected readonly isDisabled = computed(() => this.disabled() || this.disabledByForm());
  protected readonly invalid = computed(() => !!this.error());
  protected readonly describedBy = computed(
    () =>
      [this.hint() ? this.hintId : null, this.invalid() ? this.errorId : null]
        .filter((id) => id !== null)
        .join(' ') || null,
  );

  private onChange: (value: string) => void = () => undefined;
  private onTouched: () => void = () => undefined;

  protected update(value: string): void {
    this.value.set(value);
    this.onChange(value);
  }

  protected blur(): void {
    this.onTouched();
    this.blurred.emit();
  }

  writeValue(value: string | null | undefined): void {
    this.value.set(value ?? '');
  }

  registerOnChange(onChange: (value: string) => void): void {
    this.onChange = onChange;
  }

  registerOnTouched(onTouched: () => void): void {
    this.onTouched = onTouched;
  }

  setDisabledState(disabled: boolean): void {
    this.disabledByForm.set(disabled);
  }
}
