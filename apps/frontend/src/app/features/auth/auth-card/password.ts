// Same rule as the API's PasswordRules: length and identity are checked here, leaks by the API.
export const PASSWORD_MIN = 12;
export const PASSWORD_MAX = 100;
export const DIGITS_MIN = 16;
// KeePassXC's groups, as the API's PasswordRules::CHARACTERS: printable ASCII and extended ASCII.
const SUPPORTED = /[\u0020-\u007E\u00A0-\u00FF]/u;
/** Each character the API refuses, once, in the order typed. */
export function unsupportedCharacters(password: string): string[] {
  return [...new Set([...password].filter((character) => !SUPPORTED.test(character)))];
}

export function digitsOnly(password: string): boolean {
  return /^\d+$/.test(password);
}

export interface PasswordCheck {
  readonly key: string;
  readonly params: Record<string, number | string>;
}

/** Whether the password holds the username, the email or its local part, as the API refuses. */
export function containsIdentity(password: string, ...identity: string[]): boolean {
  const lower = password.toLowerCase();
  const parts = identity
    .map((value) => value.trim().toLowerCase())
    .flatMap((value) => [value, value.split('@')[0]])
    .filter((part) => part.length >= 4);

  return parts.some((part) => lower.includes(part));
}

/** The error shown once the field is left, or the API's code turned into one. */
export function passwordError(
  password: string,
  identity: readonly string[],
  apiCode?: string,
): PasswordCheck | null {
  const count = [...password].length;
  if (count < PASSWORD_MIN && (count > 0 || apiCode)) {
    return { key: 'auth.errors.password.too_short', params: { missing: PASSWORD_MIN - count } };
  }
  if (count < DIGITS_MIN && digitsOnly(password)) {
    return { key: 'auth.errors.password.digits_only', params: {} };
  }
  if (count > PASSWORD_MAX) {
    return { key: 'auth.errors.password.too_long', params: { extra: count - PASSWORD_MAX } };
  }
  const unsupported = unsupportedCharacters(password);
  if (unsupported.length > 0) {
    return {
      key: 'auth.errors.password.unsupported_character',
      params: { characters: unsupported.join(' ') },
    };
  }
  if (containsIdentity(password, ...identity)) {
    return { key: 'auth.errors.password.contains_identity', params: {} };
  }

  return apiCode ? { key: `auth.errors.password.${apiCode}`, params: {} } : null;
}
