import { HttpClient, HttpErrorResponse, HttpResponse } from '@angular/common/http';
import { DOCUMENT, Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import { IdentityProof } from './identity-proof';
import { Outcome, refusal } from './outcome';

export interface Device {
  readonly id: number;
  readonly kind: 'web' | 'app';
  readonly browser: string | null;
  readonly system: string | null;
  readonly lastSeenAt: string;
  readonly current: boolean;
}

/** What the account holds and where it is signed in: the export of its data, its devices. */
@Injectable({ providedIn: 'root' })
export class AccountDataService {
  private readonly http = inject(HttpClient);
  private readonly document = inject(DOCUMENT);

  // The API names the file: the browser saves it as it would a link to it.
  async exportData(confirm: IdentityProof): Promise<Outcome> {
    try {
      const answer = await firstValueFrom(
        this.http.post('/api/auth/account/export', confirm, {
          observe: 'response',
          responseType: 'blob',
        }),
      );
      this.save(answer);

      return { ok: true };
    } catch (error) {
      return refusal(await readable(error));
    }
  }

  devices(): Promise<Device[]> {
    return firstValueFrom(this.http.get<Device[]>('/api/auth/account/devices'));
  }

  async signOutDevice(id: number): Promise<Outcome> {
    try {
      await firstValueFrom(this.http.delete(`/api/auth/account/devices/${id}`));

      return { ok: true };
    } catch (error) {
      return refusal(error);
    }
  }

  private save(answer: HttpResponse<Blob>): void {
    const name = /filename="?([^";]+)"?/.exec(answer.headers.get('Content-Disposition') ?? '')?.[1];
    const link = this.document.createElement('a');
    link.href = URL.createObjectURL(answer.body ?? new Blob());
    link.download = name ?? 'data.json';
    link.click();
    URL.revokeObjectURL(link.href);
  }
}

// A refused export still answers JSON, but read as a blob: its error code needs the text back.
async function readable(error: unknown): Promise<unknown> {
  if (!(error instanceof HttpErrorResponse) || !(error.error instanceof Blob)) {
    return error;
  }
  try {
    const body: unknown = JSON.parse(await error.error.text());

    return new HttpErrorResponse({ error: body, status: error.status, headers: error.headers });
  } catch {
    return error;
  }
}
