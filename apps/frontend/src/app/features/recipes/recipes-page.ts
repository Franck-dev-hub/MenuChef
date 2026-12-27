import { ChangeDetectionStrategy, Component, inject, resource } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe } from '@jsverse/transloco';
import { LucideBookOpen, LucideChefHat, LucidePlus } from '@lucide/angular';
import { LanguageService } from '../../core/i18n/language.service';
import { KitchenApi } from '../../core/kitchen/kitchen-api.service';
import { Button } from '../../shared/ui/button/button';
import { Icon } from '../../shared/ui/icon/icon';
import { Screen } from '../../shared/ui/screen/screen';
import { StatusPage } from '../../shared/ui/status-page/status-page';

@Component({
  selector: 'app-recipes-page',
  imports: [RouterLink, TranslocoPipe, Button, Icon, Screen, StatusPage],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './recipes-page.html',
  styleUrl: './recipes-page.css',
})
export class RecipesPage {
  private readonly api = inject(KitchenApi);

  protected readonly language = inject(LanguageService).language;
  protected readonly icons = { empty: LucideBookOpen, recipe: LucideChefHat, add: LucidePlus };
  protected readonly recipes = resource({ loader: () => this.api.recipes() });
}
