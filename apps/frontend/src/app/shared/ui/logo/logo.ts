import { ChangeDetectionStrategy, Component, ViewEncapsulation } from '@angular/core';

// Four tesserae: the mark of every Tabularium app, tinted by its accent.
@Component({
  selector: 'app-logo',
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'logo' },
  template: `<svg class="logo__svg" viewBox="0 0 28 28" aria-hidden="true" focusable="false">
    <rect class="logo__tessera" x="1" y="1" width="12" height="12" rx="3" />
    <rect class="logo__tessera logo__tessera--soft" x="15" y="1" width="12" height="12" rx="3" />
    <rect class="logo__tessera logo__tessera--soft" x="1" y="15" width="12" height="12" rx="3" />
    <rect class="logo__tessera" x="15" y="15" width="12" height="12" rx="3" />
  </svg>`,
  styles: `
    .logo {
      display: inline-flex;
      flex-shrink: 0;
      width: 28px;
      height: 28px;
    }

    .logo__svg {
      width: 100%;
      height: 100%;
    }

    .logo__tessera {
      fill: var(--accent);
    }

    .logo__tessera--soft {
      fill: var(--accent-soft);
    }
  `,
})
export class Logo {}
