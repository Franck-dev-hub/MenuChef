import { DOCUMENT, Injectable, computed, effect, inject, signal } from '@angular/core';

export type ThemeChoice = 'system' | 'light' | 'dark';

// Same key as the script in index.html.
export const THEME_STORAGE_KEY = 'menuchef.theme';

@Injectable({ providedIn: 'root' })
export class ThemeService {
  private readonly document = inject(DOCUMENT);
  private readonly systemDark = this.document.defaultView?.matchMedia(
    '(prefers-color-scheme: dark)',
  );

  readonly choice = signal<ThemeChoice>(readChoice(localStorage.getItem(THEME_STORAGE_KEY)));
  private readonly systemIsDark = signal(this.systemDark?.matches ?? false);
  /** What the page shows now, the system's choice resolved. */
  readonly dark = computed(
    () => this.choice() === 'dark' || (this.choice() === 'system' && this.systemIsDark()),
  );

  constructor() {
    this.systemDark?.addEventListener('change', (event) => this.systemIsDark.set(event.matches));

    effect(() => {
      const choice = this.choice();
      this.document.documentElement.dataset['theme'] = this.dark() ? 'dark' : 'light';

      if (choice === 'system') {
        localStorage.removeItem(THEME_STORAGE_KEY);
      } else {
        localStorage.setItem(THEME_STORAGE_KEY, choice);
      }
    });
  }
}

function readChoice(stored: string | null): ThemeChoice {
  return stored === 'light' || stored === 'dark' ? stored : 'system';
}
