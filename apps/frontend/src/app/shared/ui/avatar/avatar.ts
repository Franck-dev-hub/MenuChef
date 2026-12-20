import {
  booleanAttribute,
  ChangeDetectionStrategy,
  Component,
  computed,
  input,
  ViewEncapsulation,
} from '@angular/core';
import { LucideMenu } from '@lucide/angular';
import { Icon } from '../icon/icon';

// The initial of the account, or a menu mark when the app has no account.
@Component({
  selector: 'app-avatar',
  imports: [Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: {
    class: 'avatar',
    '[class.avatar--large]': 'large()',
    '[class.avatar--menu]': '!initial()',
    'aria-hidden': 'true',
  },
  template: `@if (initial(); as initial) {
      {{ initial }}
    } @else {
      <app-icon class="avatar__icon" [icon]="menuIcon" />
    }`,
  styles: `
    .avatar {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--accent-soft);
      box-shadow: inset 0 0 0 2px var(--accent);
      color: var(--on-accent-soft);
      font-size: 0.9375rem;
      font-weight: 700;
    }

    /* No account: the bare three lines, the burger everyone reads as a menu. */
    .avatar--menu {
      background: transparent;
      box-shadow: none;
      color: var(--ink);
    }

    .avatar--large {
      width: 48px;
      height: 48px;
      font-size: 1.1875rem;
    }

    .avatar__icon {
      width: 1.5rem;
      height: 1.5rem;
    }
  `,
})
export class Avatar {
  readonly name = input<string | null>(null);
  readonly large = input(false, { transform: booleanAttribute });

  protected readonly menuIcon = LucideMenu;
  protected readonly initial = computed(
    () => this.name()?.trim().charAt(0).toLocaleUpperCase() ?? '',
  );
}
