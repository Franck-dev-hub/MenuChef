import {
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  computed,
  inject,
  input,
  isDevMode,
  viewChild,
  ViewEncapsulation,
} from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import {
  LucideChevronRight,
  LucideInfo,
  LucideLogOut,
  LucidePalette,
  LucideSlidersHorizontal,
  LucideX,
} from '@lucide/angular';
import { AccountService } from '../../../core/account/account.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Avatar } from '../avatar/avatar';
import { Icon } from '../icon/icon';
import { Logo } from '../logo/logo';

// A pull this far closes the sheet: a shorter one springs back.
export const PULL_TO_CLOSE = 100;
// Below this, the finger only tapped.
const TAP = 8;
const SLIDE_MS = 240;

// The account and the settings: a sheet from the bottom on phones, a panel on the right
// from 56rem. A native modal dialog, so focus stays in it and the page behind is inert.
@Component({
  selector: 'app-account-panel',
  imports: [RouterLink, TranslocoPipe, Avatar, Icon, Logo],
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'account-panel-host', '(click)': 'onClick($event)' },
  templateUrl: './account-panel.html',
  styleUrl: './account-panel.css',
})
export class AccountPanel {
  readonly name = input.required<string>();

  protected readonly service = inject(AccountService);
  private readonly language = inject(LanguageService);
  private readonly router = inject(Router);
  private readonly dialog = viewChild.required<ElementRef<HTMLDialogElement>>('dialog');

  protected readonly icons = {
    chevron: LucideChevronRight,
    close: LucideX,
    settings: LucideSlidersHorizontal,
    about: LucideInfo,
    styleguide: LucidePalette,
    signOut: LucideLogOut,
  };
  protected readonly dev = isDevMode();
  protected readonly root = computed(() => ['/', this.language.language()]);
  // The auth option's settings open their Profile section on this fragment.
  private readonly profile = computed(() =>
    this.router.createUrlTree([...this.root(), 'settings'], { fragment: 'profile' }),
  );
  protected readonly profileHref = computed(() => this.router.serializeUrl(this.profile()));

  private pull: { from: number; moved: number } | null = null;
  private closing = false;

  open(): void {
    const dialog = this.dialog().nativeElement;
    if (!dialog.open) {
      dialog.showModal();
    }
  }

  close(): void {
    const dialog = this.dialog().nativeElement;
    if (!dialog.open || this.closing) {
      return;
    }
    this.closing = true;
    const finish = (): void => {
      dialog.close();
      dialog.style.translate = '';
      this.closing = false;
    };
    if (
      typeof dialog.animate !== 'function' ||
      matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
      finish();

      return;
    }
    // From where the finger left it: clearing the inline offset first would jump the sheet back.
    const from = dialog.style.translate || '0 0';
    const to = this.isSheet() ? '0 100%' : '100% 0';
    dialog.style.translate = to;
    dialog.animate({ opacity: [1, 0] }, { duration: SLIDE_MS, pseudoElement: '::backdrop' });
    dialog
      .animate([{ translate: from }, { translate: to }], { duration: SLIDE_MS, easing: 'ease-in' })
      .finished.then(finish, finish);
  }

  protected async signOut(): Promise<void> {
    await this.service.signOut();
    this.close();
    await this.router.navigate(this.root());
  }

  protected openProfile(event: MouseEvent): void {
    // A middle click or a modifier opens a new tab: the browser does that on its own.
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
      return;
    }
    event.preventDefault();
    this.close();
    void this.router.navigateByUrl(this.profile(), { onSameUrlNavigation: 'reload' });
  }

  protected onCancel(event: Event): void {
    event.preventDefault();
    this.close();
  }

  // A click on the dialog itself, not its content, is a click on the dimmed page.
  protected onClick(event: MouseEvent): void {
    if (event.target === this.dialog().nativeElement) {
      this.close();
    }
  }

  protected onPullStart(event: PointerEvent): void {
    if (!this.isSheet() || (event.target as Element).closest('button, a') !== null) {
      return;
    }
    (event.currentTarget as Element).setPointerCapture(event.pointerId);
    this.pull = { from: event.clientY, moved: 0 };
  }

  protected onPull(event: PointerEvent): void {
    if (this.pull === null) {
      return;
    }
    this.pull.moved = Math.max(0, event.clientY - this.pull.from);
    this.dialog().nativeElement.style.translate = `0 ${this.pull.moved}px`;
  }

  protected onPullEnd(tapCloses: boolean): void {
    const pull = this.pull;
    if (pull === null) {
      return;
    }
    this.pull = null;
    if (pull.moved >= PULL_TO_CLOSE || (tapCloses && pull.moved < TAP)) {
      this.close();
    } else {
      this.springBack();
    }
  }

  private springBack(): void {
    const dialog = this.dialog().nativeElement;
    const from = dialog.style.translate || '0 0';
    dialog.style.translate = '';
    if (typeof dialog.animate === 'function') {
      dialog.animate([{ translate: from }, { translate: '0 0' }], {
        duration: SLIDE_MS,
        easing: 'ease-out',
      });
    }
  }

  private isSheet(): boolean {
    return !matchMedia('(min-width: 56rem)').matches;
  }
}
