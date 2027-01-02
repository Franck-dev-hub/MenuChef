import {
  ChangeDetectionStrategy,
  Component,
  ElementRef,
  input,
  viewChild,
  signal,
} from '@angular/core';
import { EnvironmentChevron } from './environment-chevron';

/** One menu of the environment toolbar. They share a name, so the browser keeps a single one open. */
@Component({
  selector: 'app-environment-menu',
  imports: [EnvironmentChevron],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { '(document:click)': 'closeOutside($event)' },
  template: `<details
    #menu
    class="environment-menu"
    name="environment-menu"
    (toggle)="open.set(menu.open)"
  >
    <summary class="environment-menu__label" [class.environment-menu__label--error]="error()">
      {{ label() }}
      <app-environment-chevron class="environment-menu__chevron" [up]="!open()" />
    </summary>
    <div class="environment-menu__content"><ng-content /></div>
  </details>`,
  styleUrl: './environment-menu.css',
})
export class EnvironmentMenu {
  readonly label = input.required<string>();
  readonly error = input(false);
  protected readonly open = signal(false);
  private readonly menu = viewChild.required<ElementRef<HTMLDetailsElement>>('menu');

  protected closeOutside(event: Event): void {
    const menu = this.menu().nativeElement;
    if (!menu.contains(event.target as Node)) {
      menu.open = false;
    }
  }
}
