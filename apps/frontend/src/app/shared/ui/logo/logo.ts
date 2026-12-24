import { ChangeDetectionStrategy, Component, ViewEncapsulation } from '@angular/core';

// The mark of the app: public/logo-light.svg and logo-dark.svg, which each project replaces with its own.
@Component({
  selector: 'app-logo',
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'logo' },
  template: '',
  styles: `
    .logo {
      display: inline-block;
      flex-shrink: 0;
      width: 28px;
      height: 28px;
      background: url('/logo-light.svg') center / contain no-repeat;
    }

    :root[data-theme='dark'] .logo {
      background-image: url('/logo-dark.svg');
    }
  `,
})
export class Logo {}
