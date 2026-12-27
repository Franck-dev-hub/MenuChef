import { ChangeDetectionStrategy, Component, inject, resource, signal } from '@angular/core';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucidePencil, LucideRefrigerator, LucideX } from '@lucide/angular';
import { AmountPipe } from '../../core/kitchen/amount.pipe';
import { FridgeItem, KitchenErrors, UNITS, Unit } from '../../core/kitchen/kitchen';
import { KitchenApi } from '../../core/kitchen/kitchen-api.service';
import { Button } from '../../shared/ui/button/button';
import { Icon } from '../../shared/ui/icon/icon';
import { Screen } from '../../shared/ui/screen/screen';
import { StatusPage } from '../../shared/ui/status-page/status-page';
import { ToastService } from '../../shared/ui/toast/toast.service';

@Component({
  selector: 'app-fridge-page',
  imports: [TranslocoPipe, AmountPipe, Button, Icon, Screen, StatusPage],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './fridge-page.html',
  styleUrl: './fridge-page.css',
})
export class FridgePage {
  private readonly api = inject(KitchenApi);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly units = UNITS;
  protected readonly icons = { empty: LucideRefrigerator, edit: LucidePencil, remove: LucideX };
  protected readonly items = resource({ loader: () => this.api.fridge() });
  /** The item the form edits, or null to add one. */
  protected readonly editing = signal<number | null>(null);
  protected readonly name = signal('');
  protected readonly quantity = signal('');
  protected readonly unit = signal<Unit>('g');
  protected readonly error = signal<string | null>(null);
  protected readonly busy = signal(false);

  protected edit(item: FridgeItem): void {
    this.editing.set(item.id);
    this.name.set(item.name);
    this.quantity.set(item.quantity === null ? '' : String(item.quantity));
    this.unit.set(item.unit ?? 'piece');
    this.error.set(null);
  }

  protected reset(): void {
    this.editing.set(null);
    this.name.set('');
    this.quantity.set('');
    this.error.set(null);
  }

  protected async save(): Promise<void> {
    const typed = this.quantity().trim();
    const quantity = Number(typed.replace(',', '.'));
    const item =
      typed === ''
        ? { name: this.name(), quantity: null, unit: null }
        : {
            name: this.name(),
            quantity: Number.isNaN(quantity) ? -1 : quantity,
            unit: this.unit(),
          };
    this.busy.set(true);
    try {
      const saved = await this.api.saveFridgeItem(item, this.editing() ?? undefined);
      if (saved.ok) {
        this.reset();
        this.items.reload();
      } else {
        this.error.set(this.message(saved.errors));
      }
    } catch {
      this.toasts.show(this.transloco.translate('kitchen.saveFailed'), { tone: 'danger' });
    } finally {
      this.busy.set(false);
    }
  }

  protected async remove(item: FridgeItem): Promise<void> {
    try {
      await this.api.removeFridgeItem(item.id);
      if (this.editing() === item.id) {
        this.reset();
      }
    } catch {
      this.toasts.show(this.transloco.translate('kitchen.saveFailed'), { tone: 'danger' });
    }
    this.items.reload();
  }

  private message(errors: KitchenErrors): string {
    return this.transloco.translate(`kitchen.errors.${errors['item'] ?? 'required'}`);
  }
}
