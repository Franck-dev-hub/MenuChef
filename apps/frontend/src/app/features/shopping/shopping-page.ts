import { ChangeDetectionStrategy, Component, inject, resource, signal } from '@angular/core';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { IconShoppingCart } from '@tabler/icons-angular';
import { AmountPipe } from '../../core/kitchen/amount.pipe';
import { ShoppingItem } from '../../core/kitchen/kitchen';
import { KitchenApi } from '../../core/kitchen/kitchen-api.service';
import { Button } from '../../shared/ui/button/button';
import { Screen } from '../../shared/ui/screen/screen';
import { StatusPage } from '../../shared/ui/status-page/status-page';
import { ToastService } from '../../shared/ui/toast/toast.service';

@Component({
  selector: 'app-shopping-page',
  imports: [TranslocoPipe, AmountPipe, Button, Screen, StatusPage],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './shopping-page.html',
  styleUrl: './shopping-page.css',
})
export class ShoppingPage {
  private readonly api = inject(KitchenApi);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly icon = IconShoppingCart;
  protected readonly list = resource({ loader: () => this.api.shopping() });
  protected readonly busy = signal(false);

  // The bought amount goes to the fridge, which takes the line off the list.
  protected async buy(item: ShoppingItem): Promise<void> {
    this.busy.set(true);
    try {
      await this.api.bought({ name: item.name, quantity: item.quantity, unit: item.unit });
      this.toasts.show(this.transloco.translate('shopping.added', { name: item.name }), {
        tone: 'success',
      });
    } catch {
      this.toasts.show(this.transloco.translate('kitchen.saveFailed'), { tone: 'danger' });
    } finally {
      this.busy.set(false);
      this.list.reload();
    }
  }
}
