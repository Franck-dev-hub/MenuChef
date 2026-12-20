import { ChangeDetectionStrategy, Component, input, ViewEncapsulation } from '@angular/core';
import { LucideDynamicIcon, LucideIcon } from '@lucide/angular';

// The Lucide library, as Card Vault uses it: import an icon by its component, e.g. LucideHouse.
// Decorative: the label next to it carries the meaning.
@Component({
  selector: 'app-icon',
  imports: [LucideDynamicIcon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'icon' },
  template: `<svg
    class="icon__svg"
    [lucideIcon]="icon()"
    aria-hidden="true"
    focusable="false"
  ></svg>`,
  styles: `
    .icon {
      display: inline-flex;
      flex-shrink: 0;
      width: 1.5rem;
      height: 1.5rem;
    }

    .icon__svg {
      width: 100%;
      height: 100%;
    }
  `,
})
export class Icon {
  readonly icon = input.required<LucideIcon>();
}
