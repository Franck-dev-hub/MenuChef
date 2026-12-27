import {
  ChangeDetectionStrategy,
  Component,
  inject,
  input,
  linkedSignal,
  resource,
  signal,
} from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucideCalendarPlus, LucidePencil, LucideSearchX, LucideTrash2 } from '@lucide/angular';
import { LanguageService } from '../../../core/i18n/language.service';
import { AmountPipe } from '../../../core/kitchen/amount.pipe';
import { KitchenApi } from '../../../core/kitchen/kitchen-api.service';
import { Button } from '../../../shared/ui/button/button';
import { Icon } from '../../../shared/ui/icon/icon';
import { Screen } from '../../../shared/ui/screen/screen';
import { StatusPage } from '../../../shared/ui/status-page/status-page';
import { Stepper } from '../../../shared/ui/stepper/stepper';
import { ToastService } from '../../../shared/ui/toast/toast.service';

@Component({
  selector: 'app-recipe-page',
  imports: [RouterLink, TranslocoPipe, AmountPipe, Button, Icon, Screen, StatusPage, Stepper],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './recipe-page.html',
  styleUrl: './recipe-page.css',
})
export class RecipePage {
  private readonly api = inject(KitchenApi);
  private readonly router = inject(Router);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  /** From the route. */
  readonly id = input.required<string>();
  protected readonly language = inject(LanguageService).language;
  protected readonly icons = {
    week: LucideCalendarPlus,
    edit: LucidePencil,
    delete: LucideTrash2,
    missing: LucideSearchX,
  };
  protected readonly recipe = resource({
    params: () => Number(this.id()),
    loader: ({ params }) => this.api.recipe(params),
  });
  /** The servings shown: quantities follow them, and the week takes them. */
  protected readonly servings = linkedSignal(() => this.recipe.value()?.servings ?? 1);
  protected readonly confirming = signal(false);
  protected readonly busy = signal(false);

  protected scale(): number {
    return this.servings() / (this.recipe.value()?.servings ?? 1);
  }

  protected async toWeek(): Promise<void> {
    const recipe = this.recipe.value();
    if (!recipe) {
      return;
    }
    await this.run(async () => {
      await this.api.pick(recipe.id, this.servings());
      this.toasts.show(
        this.transloco.translate('recipes.detail.addedToWeek', { servings: this.servings() }),
        { tone: 'success' },
      );
    });
  }

  protected async remove(): Promise<void> {
    const recipe = this.recipe.value();
    if (!recipe) {
      return;
    }
    await this.run(async () => {
      await this.api.deleteRecipe(recipe.id);
      this.toasts.show(this.transloco.translate('recipes.detail.deleted'), { tone: 'success' });
      await this.router.navigate(['/', this.language(), 'recipes']);
    });
  }

  private async run(action: () => Promise<void>): Promise<void> {
    this.busy.set(true);
    try {
      await action();
    } catch {
      this.toasts.show(this.transloco.translate('kitchen.saveFailed'), { tone: 'danger' });
    } finally {
      this.busy.set(false);
    }
  }
}
