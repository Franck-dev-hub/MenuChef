import { nativeName } from './languages';

describe('nativeName', () => {
  it('names a language without its region when it is the only variant', () => {
    expect(nativeName('en-GB', ['en-GB', 'fr'])).toBe('English');
    expect(nativeName('fr', ['en-GB', 'fr'])).toBe('Français');
  });

  it('keeps the region when two variants ship', () => {
    expect(nativeName('en-GB', ['en-GB', 'en-US'])).not.toBe('English');
  });
});
