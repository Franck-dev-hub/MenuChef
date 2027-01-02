import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { EmailVerificationService } from './email-verification.service';

const LINK = { email: 'ada@example.com', expires: 1, hash: 'h' };

describe('EmailVerificationService', () => {
  let verification: EmailVerificationService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    verification = TestBed.inject(EmailVerificationService);
    http = TestBed.inject(HttpTestingController);
  });

  it('names the account of a link, or says why it is refused', async () => {
    const known = verification.check(LINK);
    http.expectOne('/api/auth/email/verify/check').flush({ username: 'ada', verified: false });
    expect(await known).toEqual({ username: 'ada', verified: false });

    const refused = verification.check(LINK);
    http
      .expectOne('/api/auth/email/verify/check')
      .flush({ error: 'invalid_link' }, { status: 400, statusText: '' });
    expect(await refused).toBe('invalid_link');
  });

  it('asks a new link in the language of the page', async () => {
    const sent = verification.resend('ada', 'fr');
    const request = http.expectOne('/api/auth/email/resend');
    request.flush(null, { status: 204, statusText: '' });

    expect(request.request.body).toEqual({ login: 'ada', language: 'fr' });
    expect(await sent).toEqual({ ok: true });
  });
});
