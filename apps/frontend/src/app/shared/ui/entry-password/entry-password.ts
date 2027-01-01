import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { NativeSession } from '../../../core/platform/native-session';
import { Button } from '../button/button';
import { Dialog } from '../dialog/dialog';
import { Field } from '../field/field';

/** Asks an installed app of the preprod for its entry login, the one the browser asks for. */
@Component({
  selector: 'app-entry-password',
  imports: [TranslocoPipe, Button, Dialog, Field],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './entry-password.html',
  styleUrl: './entry-password.css',
})
export class EntryPassword {
  protected readonly session = inject(NativeSession);
  protected readonly user = signal('');
  protected readonly password = signal('');

  protected submit(event: Event): void {
    event.preventDefault();
    if (this.user() === '' || this.password() === '') {
      return;
    }
    void this.session.saveEntry(this.user(), this.password());
    this.password.set('');
  }
}
