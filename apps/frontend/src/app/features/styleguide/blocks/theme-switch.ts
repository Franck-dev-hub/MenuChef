import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { ThemeChoice, ThemeService } from '../../../core/theme/theme.service';

@Component({
  selector: 'app-theme-switch',
  imports: [TranslocoPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './theme-switch.html',
  styleUrl: './theme-switch.css',
})
export class ThemeSwitch {
  protected readonly theme = inject(ThemeService);
  protected readonly choices: readonly ThemeChoice[] = ['system', 'light', 'dark'];
}
