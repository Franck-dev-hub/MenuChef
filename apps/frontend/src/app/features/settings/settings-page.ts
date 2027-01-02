import { NgComponentOutlet } from '@angular/common';
import { ChangeDetectionStrategy, Component, Type, inject, signal } from '@angular/core';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { IconPalette } from '@tabler/icons-angular';
import { AccountService } from '../../core/account/account.service';
import { LanguageService } from '../../core/i18n/language.service';
import { LANGUAGES, Language, nativeName } from '../../core/i18n/languages';
import { PROJECT_SETTINGS } from '../../core/settings/project-settings';
import { ThemeChoice, ThemeService } from '../../core/theme/theme.service';
import { SegmentOption, Segments } from '../../shared/ui/segments/segments';
import { SettingsSection } from '../../shared/ui/settings-section/settings-section';
import { SettingsSections } from '../../shared/ui/settings-section/settings-sections';
import { SettingsMenu } from './settings-menu/settings-menu';

@Component({
  selector: 'app-settings-page',
  imports: [NgComponentOutlet, TranslocoPipe, Segments, SettingsMenu, SettingsSection],
  providers: [provideTranslocoScope('ui'), SettingsSections],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './settings-page.html',
  styleUrl: './settings-page.css',
})
export class SettingsPage {
  protected readonly language = inject(LanguageService);
  protected readonly theme = inject(ThemeService);
  protected readonly account = inject(AccountService);
  protected readonly sections = inject(SettingsSections);
  protected readonly appearance = IconPalette;
  protected readonly projectSection = signal<Type<unknown> | null>(null);
  protected readonly section = signal<Type<unknown> | null>(null);

  // Each language in its own words, so a lost reader still finds theirs.
  protected readonly languages: readonly SegmentOption[] = LANGUAGES.map((code) => ({
    value: code,
    label: nativeName(code),
    lang: code,
  }));

  constructor() {
    const projectSettings = inject(PROJECT_SETTINGS, { optional: true });
    void projectSettings?.().then((section) => this.projectSection.set(section));
    void this.account.settingsSection?.().then((section) => this.section.set(section));
  }

  // The screen changes first: a failed save leaves it so, and the account keeps its old language.
  protected switchLanguage(code: string): void {
    const language = code as Language;
    void this.language.switchTo(language).then(() => this.account.saveLanguage(language));
  }

  protected switchTheme(choice: string): void {
    this.theme.choice.set(choice as ThemeChoice);
  }
}
