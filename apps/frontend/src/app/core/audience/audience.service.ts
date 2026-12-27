import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';

// Written by the auth option: replaces the core file that measures nothing.
@Injectable({ providedIn: 'root' })
export class AudienceService {
  private readonly http = inject(HttpClient);

  /** Counts a view. True when the user already answered, null when nothing is measured. */
  async view(feature: string, page: string): Promise<boolean | null> {
    try {
      const answer = await firstValueFrom(
        this.http.post<{ answered: boolean }>(`/api/audience/features/${feature}/view`, { page }),
      );

      return answer.answered;
    } catch {
      return null;
    }
  }

  /** Interested or not. False when the answer could not be saved. */
  async answer(feature: string, page: string, interested: boolean): Promise<boolean> {
    try {
      await firstValueFrom(
        this.http.post(`/api/audience/features/${feature}/answer`, { page, interested }),
      );

      return true;
    } catch {
      return false;
    }
  }

  /** Takes the answer back. False when that could not be saved. */
  async undo(feature: string): Promise<boolean> {
    try {
      await firstValueFrom(this.http.delete(`/api/audience/features/${feature}/answer`));

      return true;
    } catch {
      return false;
    }
  }
}
