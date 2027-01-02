import { ChangeDetectionStrategy, Component, computed, inject } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { ChangelogService } from '../../../core/native/changelog.service';
import { NativeUpdatesService } from '../../../core/native/native-updates.service';
import { Button } from '../button/button';
import { Dialog } from '../dialog/dialog';
import { EntryPassword } from '../entry-password/entry-password';
import { EnvironmentBanner } from '../environment-banner/environment-banner';
import { PlaceholderBanner } from '../placeholder-banner/placeholder-banner';

/** What the app tells its user on any page: its environment, a native build's update and changes, texts left to fill in. */
@Component({
  selector: 'app-native-notices',
  imports: [TranslocoPipe, Button, Dialog, EntryPassword, EnvironmentBanner, PlaceholderBanner],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './native-notices.html',
  styleUrl: './native-notices.css',
})
export class NativeNotices {
  protected readonly changelog = inject(ChangelogService);
  protected readonly updates = inject(NativeUpdatesService);

  protected readonly showChangelog = computed(() => this.changelog.entries().length > 0);

  protected closeChangelog(open: boolean): void {
    if (!open) {
      this.changelog.dismiss();
    }
  }
}
