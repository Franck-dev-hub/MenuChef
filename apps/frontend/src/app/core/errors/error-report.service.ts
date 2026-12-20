import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';

export interface ErrorReport {
  readonly code: string;
  readonly page: string;
  readonly referrer: string;
  readonly occurredAt: string;
  readonly version: string;
  readonly language: string;
  readonly userAgent: string;
  readonly viewport: string;
  readonly account?: string;
  readonly lastRequest?: string;
}

// Written by the mailpit option: the API mails the report to ERROR_REPORT_TO.
@Injectable({ providedIn: 'root' })
export class ErrorReportService {
  private readonly http = inject(HttpClient);

  readonly enabled: boolean = true;

  async send(report: ErrorReport): Promise<boolean> {
    try {
      await firstValueFrom(this.http.post('/api/error-reports', report));

      return true;
    } catch {
      return false;
    }
  }
}
