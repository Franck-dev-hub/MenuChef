import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { firstValueFrom } from 'rxjs';
import { NativeShell } from '../platform/native-shell';
import { NativeSession } from '../platform/native-session';
import { nativeInterceptor } from './native.interceptor';

describe('nativeInterceptor', () => {
  let saved: string | null;
  let entry: string | null;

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
    readEntry: () => Promise.resolve(entry),
    saveEntry: (value) => {
      entry = value;

      return Promise.resolve();
    },
  };
  const refused = { status: 401, statusText: 'Unauthorized' };
  // A macrotask: the promises between a refusal and its replay settle first.
  const settle = () => new Promise((resolve) => setTimeout(resolve));

  beforeEach(() => {
    saved = null;
    entry = null;
  });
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

  it('sends the kept entry login of the preprod apart from the token', async () => {
    saved = 'a'.repeat(64);
    entry = btoa('team:secret');
    const { http, backend, session } = setUp(shell);
    await session.restore();
    void firstValueFrom(http.get('/api/auth/me'));

    const request = backend.expectOne('https://example.fr/api/auth/me').request;

    expect(request.headers.get('Authorization')).toBe(`Bearer ${'a'.repeat(64)}`);
    expect(request.headers.get('X-Preprod-Auth')).toBe(btoa('team:secret'));
  });

  it('asks once for the calls the preprod refuses, then replays them with the token', async () => {
    saved = 'a'.repeat(64);
    const { http, backend, session } = setUp(shell);
    await session.restore();
    const me = firstValueFrom(http.get('/api/auth/me'));
    const settings = firstValueFrom(http.get('/api/settings'));

    backend.expectOne('https://example.fr/api/auth/me').flush({ error: 'preprod_auth' }, refused);
    backend.expectOne('https://example.fr/api/settings').flush({ error: 'preprod_auth' }, refused);
    await settle();

    expect(session.asking()).toBe('first');
    backend.expectNone(() => true);

    await session.saveEntry('team', 'sécret');
    await settle();
    const replays = backend.match(() => true);

    expect(session.asking()).toBeNull();
    expect(entry).toBe(btoa('team:s\xc3\xa9cret'));
    expect(replays.map((replay) => replay.request.headers.get('X-Preprod-Auth'))).toEqual([
      entry,
      entry,
    ]);
    expect(replays.map((replay) => replay.request.headers.get('Authorization'))).toEqual([
      `Bearer ${'a'.repeat(64)}`,
      `Bearer ${'a'.repeat(64)}`,
    ]);
    replays.forEach((replay) => replay.flush({ ok: true }));
    await expect(Promise.all([me, settings])).resolves.toEqual([{ ok: true }, { ok: true }]);
    expect(saved).toBe('a'.repeat(64));
  });

  it('forgets a refused entry login and asks again, the token kept', async () => {
    saved = 'a'.repeat(64);
    entry = btoa('team:old');
    const { http, backend, session } = setUp(shell);
    await session.restore();
    void firstValueFrom(http.get('/api/auth/me'));

    backend.expectOne('https://example.fr/api/auth/me').flush({ error: 'preprod_auth' }, refused);
    await settle();

    expect(session.asking()).toBe('refused');
    expect(entry).toBeNull();
    expect(session.bearer()).toBe('a'.repeat(64));
  });

  it('leaves a 401 of the API to the app', async () => {
    const { http, backend, session } = setUp(shell);
    const me = firstValueFrom(http.get('/api/auth/me'));

    backend.expectOne('https://example.fr/api/auth/me').flush(null, refused);

    await expect(me).rejects.toMatchObject({ status: 401 });
    expect(session.asking()).toBeNull();
  });
});
