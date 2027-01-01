import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { AuthService } from './auth.service';

describe('AuthService', () => {
  let auth: AuthService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    auth = TestBed.inject(AuthService);
    http = TestBed.inject(HttpTestingController);
  });

  it('asks the API once who is logged in', async () => {
    const first = auth.load();
    http.expectOne('/api/auth/me').flush({ email: 'ada@example.com', roles: ['ROLE_USER'] });

    expect((await first)?.email).toBe('ada@example.com');
    expect(await auth.load()).toEqual(auth.user());
    http.verify();
  });

  it('treats a 401 as logged out', async () => {
    const loading = auth.load();
    http
      .expectOne('/api/auth/me')
      .flush({ error: 'not_logged_in' }, { status: 401, statusText: '' });

    expect(await loading).toBeNull();
    expect(auth.loggedIn()).toBe(false);
  });

  it('reports why a login failed', async () => {
    const login = auth.login('ada@example.com', 'wrong');
    http
      .expectOne('/api/auth/login')
      .flush({ error: 'too_many_attempts' }, { status: 429, statusText: '' });

    expect(await login).toBe('too_many_attempts');
  });

  it('tells a suspended account apart from a wrong password', async () => {
    const login = auth.login('ada@example.com', 'right');
    http
      .expectOne('/api/auth/login')
      .flush({ error: 'account_suspended' }, { status: 403, statusText: '' });

    expect(await login).toBe('account_suspended');
  });

  it('tells an address still to confirm', async () => {
    const login = auth.login('ada', 'right');
    http
      .expectOne('/api/auth/login')
      .flush({ error: 'email_unverified' }, { status: 403, statusText: '' });

    expect(await login).toBe('email_unverified');
  });

  it('asks to take a paused account back, then sends resume', async () => {
    const first = auth.login('ada', 'right');
    http
      .expectOne('/api/auth/login')
      .flush({ error: 'account_paused' }, { status: 403, statusText: '' });
    expect(await first).toBe('account_paused');

    const second = auth.login('ada', 'right', false, undefined, true);
    const request = http.expectOne('/api/auth/login');
    expect(request.request.body.resume).toBe(true);
    request.flush({ id: 1, email: 'ada@example.com', username: 'ada', roles: [] });
    expect(await second).toBeNull();
  });

  it('signs up and keeps the API codes of the fields it refused', async () => {
    const refused = auth.register({
      username: 'ada',
      email: 'ada@example.com',
      password: 'short',
      language: 'fr',
    });
    http
      .expectOne('/api/auth/register')
      .flush(
        { errors: { email: 'taken', password: 'too_short' } },
        { status: 422, statusText: '' },
      );

    expect(await refused).toEqual({
      ok: false,
      errors: { email: 'taken', password: 'too_short' },
      error: undefined,
    });

    const accepted = auth.register({
      username: 'ada',
      email: 'ada@example.com',
      password: 'a long passphrase',
      language: 'fr',
    });
    http.expectOne('/api/auth/register').flush(null, { status: 204, statusText: '' });

    expect(await accepted).toEqual({ ok: true });
    expect(auth.loggedIn()).toBe(false);
  });

  it('keeps the account as it was when the language is not saved', async () => {
    const loading = auth.load();
    http.expectOne('/api/auth/me').flush({ email: 'ada@example.com', language: null, roles: [] });
    await loading;

    const saving = auth.changeLanguage('fr');
    const request = http.expectOne('/api/auth/account/language');
    expect(request.request.body).toEqual({ language: 'fr' });
    request.flush(null, { status: 500, statusText: '' });

    expect((await saving).ok).toBe(false);
    expect(auth.user()?.language).toBeNull();
  });

  it('sends the remember me choice with the login', async () => {
    const login = auth.login('ada@example.com', 'a long passphrase', true);
    const request = http.expectOne('/api/auth/login');
    request.flush({ email: 'ada@example.com', username: 'ada', roles: [] });

    expect(request.request.body._remember_me).toBe(true);
    expect(await login).toBeNull();
  });
});
