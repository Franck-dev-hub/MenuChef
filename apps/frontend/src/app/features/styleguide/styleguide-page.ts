import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { ThemeChoice, ThemeService } from '../../core/theme/theme.service';
import { Segments } from '../../shared/ui/segments/segments';
import { AvatarsBlock } from './blocks/avatars-block';
import { ButtonsBlock } from './blocks/buttons-block';
import { CardsBlock } from './blocks/cards-block';
import { ColoursBlock } from './blocks/colours-block';
import { DialogBlock } from './blocks/dialog-block';
import { FieldsBlock } from './blocks/fields-block';
import { SpacingBlock } from './blocks/spacing-block';
import { SectionsBlock } from './blocks/sections-block';
import { ToastsBlock } from './blocks/toasts-block';
import { TypeBlock } from './blocks/type-block';

@Component({
  selector: 'app-styleguide-page',
  imports: [
    TranslocoPipe,
    Segments,
    ColoursBlock,
    TypeBlock,
    SpacingBlock,
    ButtonsBlock,
    FieldsBlock,
    CardsBlock,
    SectionsBlock,
    AvatarsBlock,
    DialogBlock,
    ToastsBlock,
  ],
  providers: [provideTranslocoScope('styleguide')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './styleguide-page.html',
  styleUrl: './styleguide-page.css',
})
export class StyleguidePage {
  protected readonly theme = inject(ThemeService);

  protected pick(choice: string): void {
    this.theme.choice.set(choice as ThemeChoice);
  }
}
