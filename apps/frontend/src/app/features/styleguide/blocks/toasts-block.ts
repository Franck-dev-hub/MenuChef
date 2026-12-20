import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { Button } from '../../../shared/ui/button/button';
import { ToastService, ToastTone } from '../../../shared/ui/toast/toast.service';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-toasts-block',
  imports: [TranslocoPipe, Button, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './toasts-block.html',
  styleUrl: './toasts-block.css',
})
export class ToastsBlock {
  private readonly toast = inject(ToastService);

  protected readonly tones: readonly ToastTone[] = ['info', 'success', 'warning', 'danger'];

  protected show(message: string, tone: ToastTone): void {
    this.toast.show(message, { tone });
  }

  protected showSticky(message: string): void {
    this.toast.show(message, { duration: 0 });
  }
}
