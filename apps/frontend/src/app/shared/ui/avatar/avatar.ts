import {
  booleanAttribute,
  ChangeDetectionStrategy,
  Component,
  computed,
  input,
  ViewEncapsulation,
} from '@angular/core';
import { IconMenu2 } from '@tabler/icons-angular';
import { AvatarHue, isCustomHue } from '../../../core/account/avatar-hues';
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
    '[attr.data-hue]': 'custom() ? "custom" : hue()',
    '[style.--avatar-custom]': 'custom() ? hue() : null',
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
      background: var(--avatar-ground, var(--accent-soft));
      box-shadow: inset 0 0 0 2px var(--avatar-ring, var(--accent));
      color: var(--avatar-ink, var(--on-accent-soft));
      font-size: 0.9375rem;
      font-weight: 700;
    }

    /* One lightness and chroma for every hue, mixed into the theme: no hue stands out, none fades. */
    .avatar[data-hue] {
      --avatar-ring: oklch(68% 0.15 var(--avatar-angle));
      --avatar-ground: color-mix(in oklch, var(--avatar-ring) 22%, var(--surface));
      --avatar-ink: color-mix(in oklch, var(--avatar-ring) 45%, var(--ink));
    }
    .avatar[data-hue='red'] {
      --avatar-angle: 25;
    }
    .avatar[data-hue='orange'] {
      --avatar-angle: 55;
    }
    .avatar[data-hue='amber'] {
      --avatar-angle: 85;
    }
    .avatar[data-hue='green'] {
      --avatar-angle: 145;
    }
    .avatar[data-hue='teal'] {
      --avatar-angle: 190;
    }
    .avatar[data-hue='blue'] {
      --avatar-angle: 250;
    }
    .avatar[data-hue='violet'] {
      --avatar-angle: 295;
    }
    .avatar[data-hue='pink'] {
      --avatar-angle: 345;
    }
    /* The account's own colour keeps its hue but takes the palette's lightness, so it reads in both themes. */
    .avatar[data-hue='custom'] {
      --avatar-ring: oklch(from var(--avatar-custom) 68% min(c, 0.2) h);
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
  /** Null keeps the accent. */
  readonly hue = input<AvatarHue | null | undefined>(null);

  protected readonly menuIcon = IconMenu2;
  protected readonly custom = computed(() => isCustomHue(this.hue()));
  protected readonly initial = computed(
    () => this.name()?.trim().charAt(0).toLocaleUpperCase() ?? '',
  );
}
