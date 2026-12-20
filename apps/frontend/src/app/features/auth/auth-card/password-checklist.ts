import {
  ChangeDetectionStrategy,
  Component,
  computed,
  input,
  ViewEncapsulation,
} from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { LucideCircle, LucideCircleCheck } from '@lucide/angular';
import { Icon } from '../../../shared/ui/icon/icon';
import { containsIdentity, PASSWORD_MAX, PASSWORD_MIN } from './password';

// Ticks while typing, so the rules are met before sending rather than read in an error after.
@Component({
  selector: 'app-password-checklist',
  imports: [TranslocoPipe, Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'password-checklist' },
  template: `<ul class="password-checklist__list">
    @for (rule of rules(); track rule.key) {
      <li class="password-checklist__item" [class.password-checklist__item--met]="rule.met">
        <app-icon class="password-checklist__icon" [icon]="rule.met ? icons.met : icons.todo" />
        <!-- t(auth.checklist.length, auth.checklist.identity, auth.checklist.match) -->
        {{ 'auth.checklist.' + rule.key | transloco }}
        <span class="visually-hidden">{{
          (rule.met ? 'auth.checklist.met' : 'auth.checklist.todo') | transloco
        }}</span>
      </li>
    }
  </ul>`,
  styles: `
    .password-checklist__list {
      display: grid;
      gap: var(--space-1);
      margin: 0;
      padding: 0;
      list-style: none;
    }

    .password-checklist__item {
      display: flex;
      align-items: center;
      gap: var(--space-2);
      color: var(--muted);
      font-size: var(--text-caption);
    }

    .password-checklist__item--met {
      color: var(--ink);
    }

    .password-checklist__icon {
      flex: none;
      width: 1rem;
      height: 1rem;
    }

    .password-checklist__item--met .password-checklist__icon {
      color: var(--success);
    }
  `,
})
export class PasswordChecklist {
  readonly password = input.required<string>();
  readonly confirmation = input.required<string>();
  /** The username and email the password must not contain. */
  readonly identity = input<readonly string[]>([]);

  protected readonly icons = { met: LucideCircleCheck, todo: LucideCircle };
  protected readonly rules = computed(() => {
    const password = this.password();
    const count = [...password].length;

    return [
      { key: 'length', met: count >= PASSWORD_MIN && count <= PASSWORD_MAX },
      { key: 'identity', met: count > 0 && !containsIdentity(password, ...this.identity()) },
      { key: 'match', met: count > 0 && password === this.confirmation() },
    ];
  });
}
