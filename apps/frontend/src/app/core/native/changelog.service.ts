import { DOCUMENT, Injectable, inject, signal } from '@angular/core';
import { LanguageService } from '../i18n/language.service';
import '../platform/native-shell';

// Same key in every build of the app: the version the user last opened.
const SEEN_KEY = 'menuchef.seen-version';

export interface ChangelogEntry {
  readonly version: string;
  readonly date: string;
  readonly notes: readonly string[];
}

interface ChangelogFile {
  readonly date: string;
  readonly notes: Readonly<Record<string, readonly string[]>>;
}

/** The notes of every version since the one last opened, shown once after an update. */
@Injectable({ providedIn: 'root' })
export class ChangelogService {
  private readonly shell = inject(DOCUMENT).defaultView?.nativeShell;
  private readonly language = inject(LanguageService);

  readonly entries = signal<readonly ChangelogEntry[]>([]);

  constructor() {
    if (this.shell) {
      void this.load(this.shell.version);
    }
  }

  dismiss(): void {
    this.entries.set([]);
  }

  // A first install has no "before": it shows nothing, and the next update shows what changed.
  private async load(current: string): Promise<void> {
    const seen = localStorage.getItem(SEEN_KEY);
    localStorage.setItem(SEEN_KEY, current);
    if (seen === null || seen === current) {
      return;
    }
    try {
      const index = (await read<readonly string[]>('/changelog/index.json')) ?? [];
      const versions = index.filter((v) => compare(v, seen) > 0 && compare(v, current) <= 0);
      const files = await Promise.all(
        versions.map((v) => read<ChangelogFile>(`/changelog/${v}.json`)),
      );
      const language = this.language.language();
      this.entries.set(
        versions.flatMap((version, i) => {
          const file = files[i];
          const notes = file ? (file.notes[language] ?? Object.values(file.notes)[0]) : undefined;

          return file && notes?.length ? [{ version, date: file.date, notes }] : [];
        }),
      );
    } catch {
      // The notes are a courtesy: the app runs the same without them.
    }
  }
}

async function read<T>(path: string): Promise<T | null> {
  const response = await fetch(path, { cache: 'no-store' });

  return response.ok ? ((await response.json()) as T) : null;
}

/** Compares two versions such as 1.10.0 and 1.9.2, number by number. */
export function compare(a: string, b: string): number {
  const [left, right] = [a, b].map((v) => v.split('.').map(Number));
  for (let i = 0; i < 3; i++) {
    const difference = (left[i] ?? 0) - (right[i] ?? 0);
    if (difference !== 0) {
      return difference;
    }
  }

  return 0;
}
