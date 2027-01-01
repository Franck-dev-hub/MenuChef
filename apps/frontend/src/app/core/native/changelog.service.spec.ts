import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { LanguageService } from '../i18n/language.service';
import { ChangelogService, compare } from './changelog.service';

const SEEN_KEY = 'menuchef.seen-version';
const FILES: Record<string, unknown> = {
  '/changelog/index.json': ['1.2.0', '1.1.0', '1.0.0'],
  '/changelog/1.2.0.json': { date: '2026-03-01', notes: { fr: ['Deux'], 'en-GB': ['Two'] } },
  '/changelog/1.1.0.json': { date: '2026-02-01', notes: { fr: ['Un'], 'en-GB': ['One'] } },
  '/changelog/1.0.0.json': { date: '2026-01-01', notes: { fr: ['Zéro'], 'en-GB': ['Zero'] } },
};

describe('ChangelogService', () => {
  beforeEach(() => {
    vi.spyOn(window, 'fetch').mockImplementation((input) => {
      const body = FILES[String(input)];

      return Promise.resolve(new Response(JSON.stringify(body), { status: body ? 200 : 404 }));
    });
  });
  afterEach(() => {
    vi.restoreAllMocks();
    localStorage.clear();
    window.nativeShell = undefined;
  });

  const start = async (version: string) => {
    window.nativeShell = {
      platform: 'desktop',
      apiOrigin: 'https://example.fr',
      version,
      readToken: () => Promise.resolve(null),
      saveToken: () => Promise.resolve(),
      readEntry: () => Promise.resolve(null),
      saveEntry: () => Promise.resolve(),
    };
    TestBed.configureTestingModule({
      providers: [{ provide: LanguageService, useValue: { language: signal('en-GB') } }],
    });
    const changelog = TestBed.inject(ChangelogService);
    await new Promise((resolve) => setTimeout(resolve));

    return changelog;
  };

  it('shows nothing on a first install, and remembers the version', async () => {
    const changelog = await start('1.2.0');

    expect(changelog.entries()).toEqual([]);
    expect(localStorage.getItem(SEEN_KEY)).toBe('1.2.0');
  });

  it('shows the notes of every version since the last one opened', async () => {
    localStorage.setItem(SEEN_KEY, '1.0.0');
    const changelog = await start('1.2.0');

    expect(changelog.entries().map((entry) => [entry.version, ...entry.notes])).toEqual([
      ['1.2.0', 'Two'],
      ['1.1.0', 'One'],
    ]);
    expect(localStorage.getItem(SEEN_KEY)).toBe('1.2.0');
  });

  it('shows nothing when the version did not change', async () => {
    localStorage.setItem(SEEN_KEY, '1.2.0');
    const changelog = await start('1.2.0');

    expect(changelog.entries()).toEqual([]);
  });

  it('compares versions number by number', () => {
    expect(compare('1.10.0', '1.9.2')).toBeGreaterThan(0);
    expect(compare('1.0.0', '1.0.0')).toBe(0);
  });
});
