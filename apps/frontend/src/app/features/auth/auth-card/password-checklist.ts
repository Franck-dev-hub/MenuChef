import {
  ChangeDetectionStrategy,
  Component,
  computed,
  effect,
  input,
  signal,
  ViewEncapsulation,
} from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { IconCircle, IconCircleCheck } from '@tabler/icons-angular';
import { Icon } from '../../../shared/ui/icon/icon';
import {
  containsIdentity,
  DIGITS_MIN,
  digitsOnly,
  PASSWORD_MAX,
  PASSWORD_MIN,
  unsupportedCharacters,
} from './password';

type Estimator = (typeof import('./password-estimator'))['estimator'];
// zxcvbn's score, 0 to 4, read as four steps: 0 and 1 are both too easy to guess.
const STRENGTHS = ['weak', 'weak', 'fair', 'good', 'strong'] as const;

// Ticks while typing, so the rules are met before sending rather than read in an error after.
// The strength bar only advises: the API holds the rules, the length and the leaked passwords.
@Component({
  selector: 'app-password-checklist',
  imports: [TranslocoPipe, Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'password-checklist' },
  template: `@if (strength(); as strength) {
      <div class="password-checklist__strength" [attr.data-strength]="strength.key">
        <span class="password-checklist__bar" aria-hidden="true">
          @for (step of steps; track step) {
            <span
              class="password-checklist__step"
              [class.password-checklist__step--on]="step <= strength.level"
            ></span>
          }
        </span>
        <!-- t(auth.strength.weak, auth.strength.fair, auth.strength.good, auth.strength.strong) -->
        <span class="password-checklist__verdict">
          {{ 'auth.strength.label' | transloco }}
          <strong>{{ 'auth.strength.' + strength.key | transloco }}</strong>
        </span>
      </div>
    }
    <ul class="password-checklist__list">
      @for (rule of rules(); track rule.key) {
        <li
          class="password-checklist__item"
          [class.password-checklist__item--met]="rule.met"
          [class.password-checklist__item--missed]="checked() && !rule.met"
        >
          <app-icon class="password-checklist__icon" [icon]="rule.met ? icons.met : icons.todo" />
          <!-- t(auth.checklist.length, auth.checklist.digits, auth.checklist.characters, auth.checklist.identity, auth.checklist.match) -->
          {{ 'auth.checklist.' + rule.key | transloco }}
          <!-- Only what was typed and is refused: the accepted set reads as a wall of symbols. -->
          @if (rule.key === 'characters' && unsupported().length > 0) {
            <span class="password-checklist__refused">{{
              'auth.checklist.refused' | transloco: { characters: unsupported().join(' ') }
            }}</span>
          }
          <span class="visually-hidden">{{
            (rule.met ? 'auth.checklist.met' : 'auth.checklist.todo') | transloco
          }}</span>
        </li>
      }
    </ul>`,
  styles: `
    .password-checklist {
      display: grid;
      gap: var(--space-3);
    }

    .password-checklist__strength {
      display: grid;
      gap: var(--space-1);
      --strength: var(--danger);
    }

    .password-checklist__strength[data-strength='fair'] {
      --strength: var(--warning);
    }

    .password-checklist__strength[data-strength='good'],
    .password-checklist__strength[data-strength='strong'] {
      --strength: var(--success);
    }

    .password-checklist__bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: var(--space-1);
    }

    .password-checklist__step {
      height: 0.375rem;
      border-radius: 999px;
      background: var(--line-soft);
      transition: background-color var(--duration) ease;
    }

    .password-checklist__step--on {
      background: var(--strength);
    }

    .password-checklist__verdict {
      color: var(--muted);
      font-size: var(--text-caption);
    }

    .password-checklist__verdict strong {
      color: var(--strength);
    }

    .password-checklist__list {
      display: grid;
      gap: var(--space-1);
      margin: 0;
      padding: 0;
      list-style: none;
    }

    .password-checklist__item {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: var(--space-2);
      color: var(--muted);
      font-size: var(--text-caption);
    }

    .password-checklist__item--met {
      color: var(--ink);
    }

    .password-checklist__item--missed {
      color: var(--danger);
    }

    .password-checklist__icon {
      flex: none;
      width: 1rem;
      height: 1rem;
    }

    .password-checklist__refused {
      flex-basis: 100%;
      padding-inline-start: calc(1rem + var(--space-2));
      color: var(--danger);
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

  /** Set once the form was sent: the rules still unmet turn red. */
  readonly checked = input(false);

  protected readonly icons = { met: IconCircleCheck, todo: IconCircle };
  protected readonly steps = [1, 2, 3, 4];
  protected readonly unsupported = computed(() => unsupportedCharacters(this.password()));
  private readonly estimator = signal<Estimator | null>(null);
  protected readonly strength = computed(() => {
    const estimator = this.estimator();
    const password = this.password();
    if (!estimator || password === '') {
      return null;
    }
    const score = estimator.check(password, [...this.identity()]).score;

    return { key: STRENGTHS[score], level: Math.max(score, 1) };
  });

  constructor() {
    effect(() => {
      if (this.password() !== '' && !this.estimator()) {
        void import('./password-estimator').then((module) => this.estimator.set(module.estimator));
      }
    });
  }
  protected readonly rules = computed(() => {
    const password = this.password();
    const count = [...password].length;

    return [
      { key: 'length', met: count >= PASSWORD_MIN && count <= PASSWORD_MAX },
      // A rare case, shown only to who is in it.
      ...(digitsOnly(password) ? [{ key: 'digits', met: count >= DIGITS_MIN }] : []),
      { key: 'characters', met: count > 0 && this.unsupported().length === 0 },
      { key: 'identity', met: count > 0 && !containsIdentity(password, ...this.identity()) },
      { key: 'match', met: count > 0 && password === this.confirmation() },
    ];
  });
}
