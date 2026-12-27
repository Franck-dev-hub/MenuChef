import { Pipe, PipeTransform, inject } from '@angular/core';
import { TranslocoService } from '@jsverse/transloco';
import { Unit } from './kitchen';

/** "400 g", "1,5 l", "2 c. à soupe": the number in the page's language, the unit translated. */
@Pipe({ name: 'amount', pure: false })
export class AmountPipe implements PipeTransform {
  private readonly transloco = inject(TranslocoService);

  transform(quantity: number | null, unit: Unit | null, scale = 1): string {
    if (quantity === null) {
      return this.transloco.translate('kitchen.toTaste');
    }
    const language = this.transloco.getActiveLang();
    const number = new Intl.NumberFormat(language, { maximumFractionDigits: 2 }).format(
      quantity * scale,
    );

    return unit === null || unit === 'piece'
      ? number
      : `${number} ${this.transloco.translate(`kitchen.units.${unit}`)}`;
  }
}
