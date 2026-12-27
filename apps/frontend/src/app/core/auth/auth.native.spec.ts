import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { NativeSession } from '../platform/native-session';
import { AuthService } from './auth.service';

const TOKEN = 'c'.repeat(64);
const ADA = { email: 'ada@example.com', username: 'ada', roles: ['ROLE_USER'] };

describe('AuthService in a native build', () => {
  let auth: AuthService;
  let http: HttpTestingController;
  let session: NativeSession;
  let saved: string | null;

  beforeEach(() => {
    saved = null;
    window.nativeShell = {
      platform: 'desktop',
      apiOrigin: 'https://example.fr',
      version: '1.0.0',
      readToken: () => Promise.resolve(saved),
      saveToken: (token) => {
        saved = token;

        return Promise.resolve();
      },
    };
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    auth = TestBed.inject(AuthService);
    http = TestBed.inject(HttpTestingController);
    session = TestBed.inject(NativeSession);
  });

  afterEach(() => {
    delete window.nativeShell;
    localStorage.clear();
  });

  it('logs in for a token and keeps it in the vault', async () => {
    const login = auth.login(ADA.email, 'a long passphrase');
    const request = http.expectOne('/api/auth/token');
    request.flush({ token: TOKEN, user: ADA });

    expect(await login).toBeNull();
    expect(request.request.body).toEqual({ login: ADA.email, password: 'a long passphrase' });
    expect(saved).toBe(TOKEN);
    expect(auth.user()?.username).toBe('ada');
  });

  it('asks for a token right after a sign-up', async () => {
    const registration = { username: 'ada', email: ADA.email, password: 'a long passphrase' };
    const registered = auth.register(registration);
    http.expectOne('/api/auth/register').flush(ADA, { status: 201, statusText: '' });
    await Promise.resolve();
    http.expectOne('/api/auth/token').flush({ token: TOKEN, user: ADA });

    expect(await registered).toEqual({ ok: true });
    expect(saved).toBe(TOKEN);
  });

  it('forgets a token the API no longer knows', async () => {
    await session.save(TOKEN);
    const loading = auth.load();
    http
      .expectOne('/api/auth/me')
      .flush({ error: 'not_logged_in' }, { status: 401, statusText: '' });

    expect(await loading).toBeNull();
    expect(saved).toBeNull();
    expect(localStorage.length).toBe(0);
  });

  it('opens offline on the account it last saw', async () => {
    const login = auth.login(ADA.email, 'a long passphrase');
    http.expectOne('/api/auth/token').flush({ token: TOKEN, user: ADA });
    await login;
    const restarted = TestBed.runInInjectionContext(() => new AuthService());
    const loading = restarted.load();
    http.expectOne('/api/auth/me').error(new ProgressEvent('error'));

    expect((await loading)?.username).toBe('ada');
  });

  it('stays logged out offline without a token', async () => {
    localStorage.setItem('menuchef.user', JSON.stringify(ADA));
    const loading = auth.load();
    http.expectOne('/api/auth/me').error(new ProgressEvent('error'));

    expect(await loading).toBeNull();
  });

  it('drops the token even when the logout call fails', async () => {
    await session.save(TOKEN);
    const logout = auth.logout();
    http.expectOne('/api/auth/logout').flush(null, { status: 503, statusText: '' });

    await expect(logout).rejects.toBeTruthy();
    expect(saved).toBeNull();
    expect(auth.loggedIn()).toBe(false);
  });
});
