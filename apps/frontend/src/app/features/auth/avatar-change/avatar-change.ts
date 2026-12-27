import { ChangeDetectionStrategy, Component, computed, inject, signal } from '@angular/core';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucidePencil, LucidePlus } from '@lucide/angular';
import { AuthService } from '../../../core/auth/auth.service';
import { AVATAR_HUES, AvatarHue, isCustomHue } from '../../../core/account/avatar-hues';
import { Avatar } from '../../../shared/ui/avatar/avatar';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { Icon } from '../../../shared/ui/icon/icon';
import { ToastService } from '../../../shared/ui/toast/toast.service';

// The head of the Profile section: the avatar, with a pencil that opens its colours.
@Component({
  selector: 'app-avatar-change',
  imports: [TranslocoPipe, Avatar, Button, Dialog, Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './avatar-change.html',
  styleUrls: ['../account/account-dialog.css', './avatar-change.css'],
})
export class AvatarChange {
  private readonly auth = inject(AuthService);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly user = this.auth.user;
  protected readonly icons = { pencil: LucidePencil, plus: LucidePlus };
  /** The app's accent first, as null: the colour every account starts with. */
  protected readonly hues: readonly (AvatarHue | null)[] = [null, ...AVATAR_HUES];
  protected readonly opened = signal(false);
  protected readonly picked = signal<AvatarHue | null>(null);
  protected readonly pending = signal(false);
  protected readonly failed = signal(false);
  protected readonly custom = computed(() => isCustomHue(this.picked()));

  protected open(): void {
    this.picked.set(this.user()?.hue ?? null);
    this.failed.set(false);
    this.opened.set(true);
  }

  protected pickColour(event: Event): void {
    this.picked.set((event.target as HTMLInputElement).value as AvatarHue);
  }

  protected async save(): Promise<void> {
    this.pending.set(true);
    const outcome = await this.auth.changeHue(this.picked());
    this.pending.set(false);
    if (!outcome.ok) {
      this.failed.set(true);

      return;
    }
    this.opened.set(false);
    this.toasts.show(this.transloco.translate('avatar.done', {}, 'auth'), { tone: 'success' });
  }
}
