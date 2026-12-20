import { DEFAULT_LANGUAGE, LANGUAGES, fromBrowser, isLanguage } from './languages';

describe('languages', () => {
  it('knows its own languages only', () => {
    expect(isLanguage(LANGUAGES[0])).toBe(true);
    expect(isLanguage('xx')).toBe(false);
    expect(isLanguage(null)).toBe(false);
  });

  it('matches a browser language by its primary subtag', () => {
    const [first] = LANGUAGES;
    const primary = first.split('-')[0];

    expect(fromBrowser(['xx-XX', primary + '-ZZ'])).toBe(first);
  });

  it('falls back to the default language', () => {
    expect(fromBrowser(['xx'])).toBe(DEFAULT_LANGUAGE);
  });
});
