import { ChangeDetectionStrategy, Component, inject, resource, signal } from '@angular/core';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucideMonitor, LucideSmartphone } from '@lucide/angular';
import { AccountDataService, Device } from '../../../core/auth/account-data.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Icon } from '../../../shared/ui/icon/icon';
import { ToastService } from '../../../shared/ui/toast/toast.service';

// The browsers and apps signed in to the account, and the way to sign each one out.
@Component({
  selector: 'app-account-devices',
  imports: [TranslocoPipe, Button, Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './account-devices.html',
  styleUrls: ['../account/account-dialog.css', './account-devices.css'],
})
export class AccountDevices {
  private readonly data = inject(AccountDataService);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);
  private readonly language = inject(LanguageService).language;

  protected readonly icons = { web: LucideMonitor, app: LucideSmartphone };
  protected readonly devices = resource({ loader: () => this.data.devices() });
  /** The device being signed out, by its id. */
  protected readonly pending = signal<number | null>(null);

  protected name(device: Device): string {
    const name =
      device.browser ?? this.transloco.translate<string>('devices.' + device.kind, {}, 'auth');

    return device.system
      ? `${name} ${this.transloco.translate('devices.on', { system: device.system }, 'auth')}`
      : name;
  }

  protected seen(device: Device): string {
    return new Intl.DateTimeFormat(this.language(), {
      dateStyle: 'medium',
      timeStyle: 'short',
    }).format(new Date(device.lastSeenAt));
  }

  protected async signOut(device: Device): Promise<void> {
    this.pending.set(device.id);
    const outcome = await this.data.signOutDevice(device.id);
    this.pending.set(null);
    if (!outcome.ok) {
      this.toasts.show(this.transloco.translate('auth.failure.' + (outcome.error ?? 'unknown')), {
        tone: 'danger',
      });

      return;
    }
    // The list itself shows the result: no toast.
    this.devices.reload();
  }
}
