import { ChangeDetectionStrategy, Component, model, ViewEncapsulation } from '@angular/core';
import { IconCheck } from '@tabler/icons-angular';
import { Icon } from '../icon/icon';

// A native checkbox under a drawn box: the label is the 44px target.
@Component({
  selector: 'app-checkbox',
  imports: [Icon],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'checkbox-host' },
  template: `<label class="checkbox">
    <input
      class="checkbox__input"
      type="checkbox"
      [checked]="checked()"
      (change)="checked.set($any($event.target).checked)"
    />
    <span class="checkbox__box" [class.checkbox__box--checked]="checked()" aria-hidden="true">
      <app-icon class="checkbox__tick" [icon]="tick" />
    </span>
    <span class="checkbox__label"><ng-content /></span>
  </label>`,
  styleUrl: './checkbox.css',
})
export class Checkbox {
  readonly checked = model(false);

  protected readonly tick = IconCheck;
}
