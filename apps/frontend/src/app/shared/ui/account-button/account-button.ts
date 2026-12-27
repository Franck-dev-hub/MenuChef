import {
  booleanAttribute,
  ChangeDetectionStrategy,
  Component,
  inject,
  input,
  output,
  ViewEncapsulation,
} from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { AccountService } from '../../../core/account/account.service';
import { Avatar } from '../avatar/avatar';

// Opens the account panel: an avatar in the top bar, an avatar and a name in the side menu.
@Component({
  selector: 'app-account-button',
  imports: [Avatar, TranslocoPipe],
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'account-button-host' },
  template: `<button
    class="account-button"
    type="button"
    aria-haspopup="dialog"
    (click)="pressed.emit($any($event.currentTarget))"
  >
    <app-avatar [name]="service.account()?.name ?? null" [hue]="service.account()?.hue" />
    <span
      class="account-button__name"
      [class.account-button__name--hidden]="compact()"
      [class.account-button__name--faded]="folded()"
      >{{ service.account()?.name ?? ('ui.account.menu' | transloco) }}</span
    >
  </button>`,
  styleUrl: './account-button.css',
})
export class AccountButton {
  /** Shows the avatar alone; the name stays for screen readers. */
  readonly compact = input(false, { transform: booleanAttribute });
  /** The side menu is folded: the name fades but stays readable. */
  readonly folded = input(false, { transform: booleanAttribute });
  readonly pressed = output<HTMLElement>();

  protected readonly service = inject(AccountService);
}
