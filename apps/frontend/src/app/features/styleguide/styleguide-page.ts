import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { ButtonsBlock } from './blocks/buttons-block';
import { CardsBlock } from './blocks/cards-block';
import { ColoursBlock } from './blocks/colours-block';
import { DialogBlock } from './blocks/dialog-block';
import { FieldsBlock } from './blocks/fields-block';
import { SpacingBlock } from './blocks/spacing-block';
import { ThemeSwitch } from './blocks/theme-switch';
import { ToastsBlock } from './blocks/toasts-block';
import { TypeBlock } from './blocks/type-block';

@Component({
  selector: 'app-styleguide-page',
  imports: [
    TranslocoPipe,
    ThemeSwitch,
    ColoursBlock,
    TypeBlock,
    SpacingBlock,
    ButtonsBlock,
    FieldsBlock,
    CardsBlock,
    DialogBlock,
    ToastsBlock,
  ],
  providers: [provideTranslocoScope('styleguide')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './styleguide-page.html',
  styleUrl: './styleguide-page.css',
})
export class StyleguidePage {}
