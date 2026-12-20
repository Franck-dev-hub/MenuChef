import { ChangeDetectionStrategy, Component, inject, signal } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { Button } from '../../../shared/ui/button/button';
import { Dialog } from '../../../shared/ui/dialog/dialog';
import { ToastService } from '../../../shared/ui/toast/toast.service';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-dialog-block',
  imports: [TranslocoPipe, Button, Dialog, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './dialog-block.html',
})
export class DialogBlock {
  private readonly toast = inject(ToastService);

  protected readonly open = signal(false);

  protected confirm(message: string): void {
    this.open.set(false);
    this.toast.show(message, { tone: 'success' });
  }
}
