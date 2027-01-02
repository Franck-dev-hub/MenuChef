import { ChangeDetectionStrategy, Component, OnInit, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { TranslocoPipe, TranslocoService } from '@jsverse/transloco';
import { IconPlus, IconX } from '@tabler/icons-angular';
import { LanguageService } from '../../../core/i18n/language.service';
import { KitchenErrors, UNITS, Unit } from '../../../core/kitchen/kitchen';
import { KitchenApi } from '../../../core/kitchen/kitchen-api.service';
import { Button } from '../../../shared/ui/button/button';
import { Field } from '../../../shared/ui/field/field';
import { Icon } from '../../../shared/ui/icon/icon';
import { Screen } from '../../../shared/ui/screen/screen';
import { Stepper } from '../../../shared/ui/stepper/stepper';
import { ToastService } from '../../../shared/ui/toast/toast.service';

interface Row {
  name: string;
  quantity: string;
  unit: Unit;
}

@Component({
  selector: 'app-recipe-edit-page',
  imports: [FormsModule, RouterLink, TranslocoPipe, Button, Field, Icon, Screen, Stepper],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './recipe-edit-page.html',
  styleUrl: './recipe-edit-page.css',
})
export class RecipeEditPage implements OnInit {
  private readonly api = inject(KitchenApi);
  private readonly router = inject(Router);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  /** From the route: none for a new recipe. */
  readonly id = input<string>();
  protected readonly language = inject(LanguageService).language;
  protected readonly units = UNITS;
  protected readonly icons = { add: IconPlus, remove: IconX };
  protected readonly name = signal('');
  protected readonly servings = signal(4);
  protected readonly rows = signal<Row[]>([{ name: '', quantity: '', unit: 'g' }]);
  protected readonly steps = signal<string[]>(['']);
  protected readonly errors = signal<KitchenErrors>({});
  protected readonly busy = signal(false);

  async ngOnInit(): Promise<void> {
    const id = this.id();
    if (id === undefined) {
      return;
    }
    const recipe = await this.api.recipe(Number(id));
    if (!recipe) {
      await this.router.navigate(['/', this.language(), 'recipes', id]);

      return;
    }
    this.name.set(recipe.name);
    this.servings.set(recipe.servings);
    this.rows.set(
      recipe.ingredients.map((ingredient) => ({
        name: ingredient.name,
        quantity: ingredient.quantity === null ? '' : String(ingredient.quantity),
        unit: ingredient.unit ?? 'piece',
      })),
    );
    this.steps.set(recipe.steps.length ? recipe.steps : ['']);
  }

  protected changeRow(index: number, change: Partial<Row>): void {
    this.rows.update((rows) => rows.map((row, at) => (at === index ? { ...row, ...change } : row)));
  }

  protected addRow(): void {
    this.rows.update((rows) => [...rows, { name: '', quantity: '', unit: 'g' }]);
  }

  protected removeRow(index: number): void {
    this.rows.update((rows) => rows.filter((_, at) => at !== index));
  }

  protected changeStep(index: number, text: string): void {
    this.steps.update((steps) => steps.map((step, at) => (at === index ? text : step)));
  }

  protected addStep(): void {
    this.steps.update((steps) => [...steps, '']);
  }

  protected removeStep(index: number): void {
    this.steps.update((steps) => steps.filter((_, at) => at !== index));
  }

  /** t(kitchen.errors.required, kitchen.errors.too_long, kitchen.errors.invalid, kitchen.errors.invalid_quantity, kitchen.errors.invalid_unit, kitchen.errors.too_many) */
  protected error(key: string): string | undefined {
    const code = this.errors()[key];

    return code ? this.transloco.translate(`kitchen.errors.${code}`) : undefined;
  }

  protected async save(): Promise<void> {
    // A row left blank is a slot the user did not fill, not an error.
    const filled = this.rows().filter((row) => row.name.trim() !== '');
    const ingredients = filled.map((row) => {
      const quantity = Number(row.quantity.replace(',', '.'));

      return row.quantity.trim() === ''
        ? { name: row.name, quantity: null, unit: null }
        : { name: row.name, quantity: Number.isNaN(quantity) ? -1 : quantity, unit: row.unit };
    });
    this.busy.set(true);
    try {
      const saved = await this.api.saveRecipe(
        { name: this.name(), servings: this.servings(), ingredients, steps: this.steps() },
        this.id() === undefined ? undefined : Number(this.id()),
      );
      if (!saved.ok) {
        this.rows.set(filled.length ? filled : this.rows());
        this.errors.set(saved.errors);

        return;
      }
      await this.router.navigate(['/', this.language(), 'recipes', saved.value.id]);
    } catch {
      this.toasts.show(this.transloco.translate('kitchen.saveFailed'), { tone: 'danger' });
    } finally {
      this.busy.set(false);
    }
  }
}
