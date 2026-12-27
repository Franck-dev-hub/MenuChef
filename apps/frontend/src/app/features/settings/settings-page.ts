import { NgComponentOutlet } from '@angular/common';
import { ChangeDetectionStrategy, Component, Type, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { TranslocoPipe, provideTranslocoScope } from '@jsverse/transloco';
import { AccountService } from '../../core/account/account.service';
import { LanguageService } from '../../core/i18n/language.service';
import { LANGUAGES, Language, nativeName } from '../../core/i18n/languages';
import { PROJECT_SETTINGS } from '../../core/settings/project-settings';
import { ThemeChoice, ThemeService } from '../../core/theme/theme.service';
import { SegmentOption, Segments } from '../../shared/ui/segments/segments';
import { SettingsSection } from '../../shared/ui/settings-section/settings-section';
import { SettingsSections } from '../../shared/ui/settings-section/settings-sections';

@Component({
  selector: 'app-settings-page',
  imports: [NgComponentOutlet, RouterLink, TranslocoPipe, Segments, SettingsSection],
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
  protected readonly projectSection = signal<Type<unknown> | null>(null);
  protected readonly section = signal<Type<unknown> | null>(null);

  // Each language in its own words, so a lost reader still finds theirs.
  protected readonly languages: readonly SegmentOption[] = LANGUAGES.map((code) => ({
    value: code,
    label: nativeName(code),
  }));

  constructor() {
    const projectSettings = inject(PROJECT_SETTINGS, { optional: true });
    void projectSettings?.().then((section) => this.projectSection.set(section));
    void this.account.settingsSection?.().then((section) => this.section.set(section));
  }

  protected switchLanguage(code: string): void {
    void this.language.switchTo(code as Language);
  }

  protected switchTheme(choice: string): void {
    this.theme.choice.set(choice as ThemeChoice);
  }
}
