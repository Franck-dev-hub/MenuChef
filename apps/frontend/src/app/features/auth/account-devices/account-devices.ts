import {
  ChangeDetectionStrategy,
  Component,
  computed,
  inject,
  resource,
  signal,
} from '@angular/core';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { IconDeviceDesktop, IconDeviceMobile } from '@tabler/icons-angular';
import { AccountDataService, Device } from '../../../core/auth/account-data.service';
import { LanguageService } from '../../../core/i18n/language.service';
import { Button } from '../../../shared/ui/button/button';
import { Icon } from '../../../shared/ui/icon/icon';
import { ToastService } from '../../../shared/ui/toast/toast.service';

const SHOWN = 5;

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

  protected readonly icons = { web: IconDeviceDesktop, app: IconDeviceMobile };
  protected readonly devices = resource({ loader: () => this.data.devices() });
  protected readonly all = signal(false);
  // This device first, then the last seen: the API sorts them.
  private readonly sorted = computed(() =>
    [...(this.devices.value() ?? [])].sort((a, b) => Number(b.current) - Number(a.current)),
  );
  protected readonly shown = computed(() =>
    this.all() ? this.sorted() : this.sorted().slice(0, SHOWN),
  );
  protected readonly hidden = computed(() => this.sorted().length - this.shown().length);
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
