import { ChangeDetectionStrategy, Component, input, ViewEncapsulation } from '@angular/core';
import { TablerIcon, TablerIconComponent } from '@tabler/icons-angular';

// Tabler Icons: import an icon by its name, e.g. IconHome.
// Decorative: the label next to it carries the meaning.
@Component({
  selector: 'app-icon',
  imports: [TablerIconComponent],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'icon' },
  template: `<tabler-icon
    class="icon__frame"
    svgClass="icon__svg"
    [icon]="icon()"
    aria-hidden="true"
  />`,
  styles: `
    .icon {
      display: inline-flex;
      flex-shrink: 0;
      width: 1.5rem;
      height: 1.5rem;
    }

    .icon__frame {
      display: contents;
    }

    .icon__svg {
      width: 100%;
      height: 100%;
    }
  `,
})
export class Icon {
  readonly icon = input.required<TablerIcon>();
}
