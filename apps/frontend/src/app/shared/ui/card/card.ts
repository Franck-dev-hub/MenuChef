import {
  ChangeDetectionStrategy,
  Component,
  booleanAttribute,
  input,
  ViewEncapsulation,
} from '@angular/core';

@Component({
  selector: 'app-card',
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'card-host' },
  templateUrl: './card.html',
  styleUrl: './card.css',
})
export class Card {
  readonly heading = input<string>();
  readonly level = input<2 | 3>(2);
  readonly raised = input(false, { transform: booleanAttribute });
}
