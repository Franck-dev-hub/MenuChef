import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import {
  IconAlertTriangle,
  IconDatabase,
  IconDevices,
  IconShieldLock,
  IconUser,
} from '@tabler/icons-angular';
import { SettingsSection } from '../../../shared/ui/settings-section/settings-section';
import { AccountDelete } from '../account-delete/account-delete';
import { AccountDevices } from '../account-devices/account-devices';
import { AccountExport } from '../account-export/account-export';
import { AccountPause } from '../account-pause/account-pause';
import { AvatarChange } from '../avatar-change/avatar-change';
import { EmailChange } from '../email-change/email-change';
import { ExternalAccounts } from '../external-accounts/external-accounts';
import { PasswordChange } from '../password-change/password-change';
import { TwoFactorSettings } from '../two-factor/two-factor-settings';
import { UsernameChange } from '../username-change/username-change';

// The account's sections of the settings page: core's settings page loads them through AccountService.
@Component({
  selector: 'app-account-settings',
  imports: [
    TranslocoPipe,
    SettingsSection,
    AvatarChange,
    UsernameChange,
    EmailChange,
    PasswordChange,
    ExternalAccounts,
    TwoFactorSettings,
    AccountDevices,
    AccountExport,
    AccountPause,
    AccountDelete,
  ],
  providers: [provideTranslocoScope('auth')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    <!-- The account panel links its name to this anchor. -->
    <app-settings-section
      [heading]="'auth.account.profile' | transloco"
      [icon]="icons.profile"
      anchor="profile"
    >
      <app-avatar-change />
      <app-username-change />
      <app-email-change />
    </app-settings-section>
    <app-settings-section
      [heading]="'auth.twoFactor.section' | transloco"
      [icon]="icons.security"
      anchor="security"
    >
      <app-password-change />
      <app-external-accounts />
      <app-two-factor-settings />
    </app-settings-section>
    <app-settings-section
      [heading]="'auth.devices.section' | transloco"
      [icon]="icons.devices"
      anchor="devices"
    >
      <app-account-devices />
    </app-settings-section>
    <app-settings-section
      [heading]="'auth.exportData.section' | transloco"
      [icon]="icons.data"
      anchor="data"
    >
      <app-account-export />
    </app-settings-section>
    <!-- Folded: two clicks away, so a stray click deletes nothing. -->
    <app-settings-section
      [heading]="'auth.deleteAccount.zone' | transloco"
      [icon]="icons.danger"
      tone="danger"
      [open]="false"
    >
      <app-account-pause />
      <app-account-delete />
    </app-settings-section>
  `,
  styles: `
    :host {
      display: contents;
    }
  `,
})
export class AccountSettings {
  protected readonly icons = {
    profile: IconUser,
    security: IconShieldLock,
    devices: IconDevices,
    data: IconDatabase,
    danger: IconAlertTriangle,
  };
}
