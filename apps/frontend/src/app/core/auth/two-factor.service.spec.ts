import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { TwoFactorService } from './two-factor.service';

describe('TwoFactorService', () => {
  let twoFactor: TwoFactorService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    twoFactor = TestBed.inject(TwoFactorService);
    http = TestBed.inject(HttpTestingController);
  });

  it('turns it on with a first code and gets the backup codes', async () => {
    const confirmed = twoFactor.confirm('123456');
    const request = http.expectOne('/api/auth/two-factor/confirm');
    request.flush({ backupCodes: ['abcd-efgh'] });

    expect(request.request.body).toEqual({ code: '123456' });
    expect(await confirmed).toEqual({ ok: true, value: ['abcd-efgh'] });
  });

  it('reports why the API refused', async () => {
    const disabled = twoFactor.disable('wrong', '123456');
    http
      .expectOne('/api/auth/two-factor/disable')
      .flush({ error: 'invalid_password' }, { status: 400, statusText: '' });

    expect(await disabled).toEqual({ ok: false, error: 'invalid_password' });
  });

  it('names an answer it does not know unknown', async () => {
    const state = twoFactor.state();
    http.expectOne('/api/auth/two-factor').flush('', { status: 500, statusText: '' });

    expect(await state).toEqual({ ok: false, error: 'unknown' });
  });
});
