import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { firstValueFrom } from 'rxjs';
import { NativeShell } from '../platform/native-shell';
import { NativeSession } from '../platform/native-session';
import { nativeInterceptor } from './native.interceptor';

describe('nativeInterceptor', () => {
  let saved: string | null;

  function setUp(shell?: NativeShell) {
    window.nativeShell = shell;
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(withInterceptors([nativeInterceptor])),
        provideHttpClientTesting(),
      ],
    });

    return {
      http: TestBed.inject(HttpClient),
      backend: TestBed.inject(HttpTestingController),
      session: TestBed.inject(NativeSession),
    };
  }

  const shell: NativeShell = {
    platform: 'android',
    apiOrigin: 'https://example.fr/',
    version: '1.0.0',
    readToken: () => Promise.resolve(saved),
    saveToken: (token) => {
      saved = token;

      return Promise.resolve();
    },
  };

  beforeEach(() => (saved = null));
  afterEach(() => delete window.nativeShell);

  it('leaves the web app on its own origin', () => {
    const { http, backend } = setUp();
    void firstValueFrom(http.get('/api/auth/me'));

    const request = backend.expectOne('/api/auth/me').request;

    expect(request.headers.has('Authorization')).toBe(false);
  });

  it('sends a native call to the deployed API with the restored token', async () => {
    saved = 'a'.repeat(64);
    const { http, backend, session } = setUp(shell);
    await session.restore();
    void firstValueFrom(http.get('/api/auth/me'));

    const request = backend.expectOne('https://example.fr/api/auth/me').request;

    expect(request.headers.get('Authorization')).toBe(`Bearer ${'a'.repeat(64)}`);
  });

  it('keeps the bundled translations local', () => {
    const { http, backend } = setUp(shell);
    void firstValueFrom(http.get('/i18n/fr.json'));

    backend.expectOne('/i18n/fr.json');
  });

  it('forgets the token in the vault on logout', async () => {
    const { session } = setUp(shell);
    await session.save('b'.repeat(64));
    await session.save(null);

    expect(saved).toBeNull();
    expect(session.bearer()).toBeNull();
  });
});
