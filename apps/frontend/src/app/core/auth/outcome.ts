import { HttpErrorResponse } from '@angular/common/http';

// What an account call answers: the refused fields, or one error code.
export type FieldErrors = Partial<Record<'username' | 'email' | 'password', string>>;

export type Outcome =
  | { readonly ok: true }
  | { readonly ok: false; readonly errors: FieldErrors; readonly error?: string };

export function refusal(error: unknown): Outcome {
  const body: unknown = error instanceof HttpErrorResponse ? error.error : null;
  const errors = isRecord(body) && isRecord(body['errors']) ? (body['errors'] as FieldErrors) : {};
  const code = isRecord(body) && typeof body['error'] === 'string' ? body['error'] : undefined;

  return { ok: false, errors, error: code ?? (Object.keys(errors).length ? undefined : 'unknown') };
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}
