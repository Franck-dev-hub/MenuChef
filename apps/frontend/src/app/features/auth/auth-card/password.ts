// Same rule as the API's PasswordRules: length and identity are checked here, leaks by the API.
export const PASSWORD_MIN = 16;
export const PASSWORD_MAX = 100;

export interface PasswordCheck {
  readonly key: string;
  readonly params: Record<string, number>;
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
  if (count > PASSWORD_MAX) {
    return { key: 'auth.errors.password.too_long', params: { extra: count - PASSWORD_MAX } };
  }
  if (containsIdentity(password, ...identity)) {
    return { key: 'auth.errors.password.contains_identity', params: {} };
  }

  return apiCode ? { key: `auth.errors.password.${apiCode}`, params: {} } : null;
}
