import { ChangeDetectionStrategy, Component, inject } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { LanguageService } from '../../core/i18n/language.service';
import { LANGUAGES, Language, nativeName } from '../../core/i18n/languages';
import { ThemeChoice, ThemeService } from '../../core/theme/theme.service';
import { SegmentOption, Segments } from '../../shared/ui/segments/segments';

@Component({
  selector: 'app-settings-page',
  imports: [TranslocoPipe, Segments],
  providers: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './settings-page.html',
  styleUrl: './settings-page.css',
})
export class SettingsPage {
  protected readonly language = inject(LanguageService);
  protected readonly theme = inject(ThemeService);

  // Each language in its own words, so a lost reader still finds theirs.
  protected readonly languages: readonly SegmentOption[] = LANGUAGES.map((code) => ({
    value: code,
    label: nativeName(code),
  }));

  protected switchLanguage(code: string): void {
    void this.language.switchTo(code as Language);
  }

  protected switchTheme(choice: string): void {
    this.theme.choice.set(choice as ThemeChoice);
  }
}
