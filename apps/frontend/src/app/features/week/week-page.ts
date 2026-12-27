import {
  ChangeDetectionStrategy,
  Component,
  computed,
  inject,
  resource,
  signal,
} from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { LucideCalendarDays, LucidePlus, LucideX } from '@lucide/angular';
import { LanguageService } from '../../core/i18n/language.service';
import { KitchenApi } from '../../core/kitchen/kitchen-api.service';
import { Button } from '../../shared/ui/button/button';
import { Icon } from '../../shared/ui/icon/icon';
import { Screen } from '../../shared/ui/screen/screen';
import { StatusPage } from '../../shared/ui/status-page/status-page';
import { Stepper } from '../../shared/ui/stepper/stepper';
import { ToastService } from '../../shared/ui/toast/toast.service';

@Component({
  selector: 'app-week-page',
  imports: [RouterLink, TranslocoPipe, Button, Icon, Screen, StatusPage, Stepper],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './week-page.html',
  styleUrl: './week-page.css',
})
export class WeekPage {
  private readonly api = inject(KitchenApi);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  protected readonly language = inject(LanguageService).language;
  protected readonly icons = { empty: LucideCalendarDays, add: LucidePlus, remove: LucideX };
  protected readonly week = resource({ loader: () => this.api.week() });
  protected readonly recipes = resource({ loader: () => this.api.recipes() });
  protected readonly shopping = resource({ loader: () => this.api.shopping() });
  /** The recipes not in the week yet, for the picker. */
  protected readonly choices = computed(() => {
    const picked = new Set((this.week.value() ?? []).map((entry) => entry.recipe.id));

    return (this.recipes.value() ?? []).filter((recipe) => !picked.has(recipe.id));
  });
  protected readonly choice = signal('');

  protected async serve(recipe: number, servings: number): Promise<void> {
    await this.save(() => this.api.pick(recipe, servings));
  }

  protected async add(): Promise<void> {
    const recipe = this.choices().find((each) => String(each.id) === this.choice());
    if (recipe) {
      this.choice.set('');
      await this.save(() => this.api.pick(recipe.id, recipe.servings));
    }
  }

  protected async remove(recipe: number): Promise<void> {
    await this.save(() => this.api.drop(recipe));
  }

  private async save(write: () => Promise<void>): Promise<void> {
    try {
      await write();
    } catch {
      this.toasts.show(this.transloco.translate('kitchen.saveFailed'), { tone: 'danger' });
    }
    this.week.reload();
    this.shopping.reload();
  }
}
