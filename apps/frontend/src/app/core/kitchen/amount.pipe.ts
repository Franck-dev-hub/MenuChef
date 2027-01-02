import { Pipe, PipeTransform, inject } from '@angular/core';
import { TranslocoService } from '@jsverse/transloco';
import { Unit, formatQuantity } from './kitchen';

/** "400 g", "1,5 l", "1 ½ c. à soupe": the number rounded and in the page's language, the unit translated. */
@Pipe({ name: 'amount', pure: false })
export class AmountPipe implements PipeTransform {
  private readonly transloco = inject(TranslocoService);

  transform(quantity: number | null, unit: Unit | null, scale = 1): string {
    if (quantity === null) {
      return this.transloco.translate('kitchen.toTaste');
    }
    const number = formatQuantity(quantity * scale, unit, this.transloco.getActiveLang());

    return unit === null || unit === 'piece'
      ? number
      : `${number} ${this.transloco.translate(`kitchen.units.${unit}`)}`;
  }
}
