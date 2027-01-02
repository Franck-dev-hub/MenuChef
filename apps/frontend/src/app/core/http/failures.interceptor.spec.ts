import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { firstValueFrom } from 'rxjs';
import { AccountService } from '../account/account.service';
import { LanguageService } from '../i18n/language.service';
import { failuresInterceptor } from './failures.interceptor';
import { LastFailure } from './last-failure.service';
import { MaintenanceNotice } from './maintenance-notice.service';

function setUp(page: string): {
  navigate: ReturnType<typeof vi.spyOn>;
  ask: (body?: object, headers?: Record<string, string>) => Promise<void>;
} {
  window.history.pushState({}, '', page);
  TestBed.configureTestingModule({
    providers: [
      provideRouter([]),
      provideHttpClient(withInterceptors([failuresInterceptor])),
      provideHttpClientTesting(),
      { provide: AccountService, useValue: { signInPath: 'login' } },
      { provide: LanguageService, useValue: { language: () => 'en-GB' } },
    ],
  });
  const navigate = vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);
  const ask = async (
    body: object = { error: 'maintenance' },
    headers: Record<string, string> = {},
  ): Promise<void> => {
    const answer = firstValueFrom(TestBed.inject(HttpClient).get('/api/auth/me')).catch(() => null);
    TestBed.inject(HttpTestingController)
      .expectOne('/api/auth/me')
      .flush(body, { status: 503, statusText: '', headers });
    await answer;
  };

  return { navigate, ask };
}

describe('failuresInterceptor', () => {
  afterEach(() => window.history.pushState({}, '', '/'));

  it('shows the maintenance page when the API answers 503', async () => {
    const { navigate, ask } = setUp('/en-GB');
    await ask();

    expect(navigate).toHaveBeenCalledWith(['/', 'en-GB', 'maintenance'], {
      skipLocationChange: true,
    });
  });

  it('links the failure to its profile when the API kept one', async () => {
    const { ask } = setUp('/en-GB');
    const { failure } = TestBed.inject(LastFailure);

    await ask();
    expect(failure()).not.toHaveProperty('profiler');

    await ask(undefined, { 'X-Debug-Token': 'abc123' });
    expect(failure()?.profiler).toBe('/_profiler/abc123');
  });

  it('keeps what the admin tells the visitors, and only a real date', async () => {
    const { ask } = setUp('/en-GB');
    const { notice } = TestBed.inject(MaintenanceNotice);

    await ask({ error: 'maintenance', message: 'New pages', until: '2026-12-24T09:00:00+01:00' });
    expect(notice()).toEqual({
      message: 'New pages',
      until: new Date('2026-12-24T09:00:00+01:00'),
    });

    await ask({ error: 'maintenance', message: 3, until: 'soon' });
    expect(notice()).toEqual({ message: '', until: null });
  });

  it.each(['/en-GB/login', '/en-GB/external-login'])(
    'keeps %s, where an admin logs in during maintenance',
    async (page) => {
      const { navigate, ask } = setUp(page);
      await ask();

      expect(navigate).not.toHaveBeenCalled();
    },
  );

  it('leaves the page say why, when the API gives a reason of its own', async () => {
    const { navigate, ask } = setUp('/en-GB/register');
    await ask({ error: 'mail_off' });

    expect(navigate).not.toHaveBeenCalled();
  });
});
