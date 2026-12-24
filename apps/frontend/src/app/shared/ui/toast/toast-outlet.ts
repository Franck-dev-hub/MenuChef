import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { ToastAction, ToastService } from './toast.service';

@Component({
  selector: 'app-toast-outlet',
  imports: [TranslocoPipe],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './toast-outlet.html',
  styleUrl: './toast-outlet.css',
})
export class ToastOutlet {
  protected readonly toast = inject(ToastService);

  protected run(id: number, action: ToastAction): void {
    this.toast.dismiss(id);
    action.run();
  }
}
