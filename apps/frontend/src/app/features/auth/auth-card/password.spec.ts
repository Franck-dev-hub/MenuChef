import { containsIdentity, passwordError, unsupportedCharacters } from './password';

describe('password rules', () => {
  it('refuses the username, the email and its local part, whatever the case', () => {
    expect(containsIdentity('mon Sacha123 secret', 'sacha123', 'x@y.fr')).toBe(true);
    expect(containsIdentity('chez sacha.martin', 'zoe', 'sacha.martin@exemple.fr')).toBe(true);
    expect(containsIdentity('une phrase sans rien', 'sacha', 'sacha@exemple.fr')).toBe(false);
  });

  it('ignores parts under 4 characters, like the API', () => {
    expect(containsIdentity('une phrase avec bob dedans', 'bob', 'bob@x.fr')).toBe(false);
  });

  it('names each character the API refuses, once', () => {
    expect(unsupportedCharacters('Éé ç ß ~ \\ {}')).toEqual([]);
    expect(unsupportedCharacters('un 🙂 et l’autre 🙂')).toEqual(['🙂', '’']);
    expect(passwordError('une longue phrase 🙂 de passe', [])).toEqual({
      key: 'auth.errors.password.unsupported_character',
      params: { characters: '🙂' },
    });
  });

  it('checks the length first, then the identity', () => {
    expect(passwordError('court', [])?.key).toBe('auth.errors.password.too_short');
    expect(passwordError('a'.repeat(11), [])?.params).toEqual({ missing: 1 });
    expect(passwordError('a'.repeat(12), [])).toBeNull();
    expect(passwordError('123456789012345', [])?.key).toBe('auth.errors.password.digits_only');
    expect(passwordError('1234567890123456', [])).toBeNull();
    expect(passwordError('a'.repeat(101), [])?.key).toBe('auth.errors.password.too_long');
    expect(passwordError('une longue phrase avec sacha', ['sacha'])?.key).toBe(
      'auth.errors.password.contains_identity',
    );
    expect(passwordError('une longue phrase de passe', ['sacha'])).toBeNull();
  });
});
