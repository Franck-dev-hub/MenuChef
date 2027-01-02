import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { translocoTesting, translocoTestingProviders } from '../../../testing/transloco-testing';
import { OPTION_EXTERNAL_PROVIDERS } from '../../external.providers';
import { DEFAULT_LANGUAGE } from '../i18n/languages';
import { ExternalLoginService } from './external-login.service';
import { provideExternalProvider } from './external-provider';
import { NO_PROOF } from './identity-proof';

const FAKE = { name: 'fake', label: 'Fake', logo: '/fake.svg' };
const ADA = { email: 'ada@example.com', username: 'ada', roles: ['ROLE_USER'] };
const RETURN = 'http://127.0.0.1:49152/external-login';

describe('ExternalLoginService', () => {
  let http: HttpTestingController;

  const service = (providers = [provideExternalProvider(FAKE)]): ExternalLoginService => {
    TestBed.configureTestingModule({
      imports: translocoTesting({ [DEFAULT_LANGUAGE]: {}, [`auth/${DEFAULT_LANGUAGE}`]: {} }),
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
        provideRouter([]),
        ...translocoTestingProviders,
        ...providers,
      ],
    });
    http = TestBed.inject(HttpTestingController);

    return TestBed.inject(ExternalLoginService);
  };
  const nativeShell = (externalLogin?: NonNullable<Window['nativeShell']>['externalLogin']) => {
    window.nativeShell = {
      platform: 'desktop',
      apiOrigin: 'https://example.fr',
      version: '1.0.0',
      readToken: () => Promise.resolve(null),
      saveToken: () => Promise.resolve(),
      readEntry: () => Promise.resolve(null),
      saveEntry: () => Promise.resolve(),
      externalLogin,
    };
  };

  afterEach(() => {
    http.verify();
    delete window.nativeShell;
    localStorage.clear();
  });

  it.runIf(OPTION_EXTERNAL_PROVIDERS.length === 0)('asks nothing without a provider', async () => {
    const external = service([]);

    expect(await external.offered()).toEqual([]);
    expect(await external.accounts()).toEqual([]);
  });

  it('offers only the providers whose keys the server has', async () => {
    const external = service();
    const none = external.offered();
    http.expectOne('/api/auth/external').flush([]);
    expect(await none).toEqual([]);

    const some = external.offered();
    http.expectOne('/api/auth/external').flush(['fake', 'unknown']);
    expect(await some).toEqual([FAKE]);
  });

  it('offers nothing in an app that cannot come back from the browser', async () => {
    nativeShell();

    expect(await service().offered()).toEqual([]);
  });

  it('sends an app to the browser, and keeps the secret that proves the code is its own', async () => {
    let comeBack: (url: string) => void = () => undefined;
    const open = vi.fn(() => Promise.resolve());
    nativeShell({
      returnUri: () => Promise.resolve(RETURN),
      open,
      onReturn: (listener) => (comeBack = listener),
    });
    const external = service();
    external.listen();
    const navigate = vi.spyOn(TestBed.inject(Router), 'navigate').mockResolvedValue(true);

    const leaving = external.login('fake', false);
    const start = await request('/api/auth/external/fake/start');
    const { challenge, returnUri } = start.request.body as Record<string, string>;
    start.flush({ url: 'https://example.fr/api/auth/external/fake/open?state=s' });

    expect(await leaving).toEqual({ ok: true });
    expect(returnUri).toBe(RETURN);
    expect(challenge).toMatch(/^[\w-]{43}$/);
    expect(open).toHaveBeenCalledWith('https://example.fr/api/auth/external/fake/open?state=s');

    comeBack(`${RETURN}?code=one-time`);
    expect(navigate).toHaveBeenCalledWith(['/', DEFAULT_LANGUAGE, 'external-login'], {
      queryParams: { code: 'one-time', error: null },
    });
    const entering = external.enter('one-time', {});
    const enter = await request('/api/auth/external/token');
    const { ticket, verifier } = enter.request.body as Record<string, string>;
    const digest = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(verifier));
    enter.flush({ token: 'c'.repeat(64), user: ADA });

    expect(await entering).toBeNull();
    expect(ticket).toBe('one-time');
    expect(btoa(String.fromCharCode(...new Uint8Array(digest))).replace(/[+/=]/g, '')).toBe(
      challenge.replace(/[-_]/g, ''),
    );
    expect(external.trip()).toEqual({ intent: 'login' });
  });

  it('tells what the login still needs', async () => {
    const external = service();
    const entering = external.enter('one-time', {});
    (await request('/api/auth/external/login')).flush(
      { error: 'link_needed', email: ADA.email },
      { status: 409, statusText: '' },
    );

    expect(await entering).toEqual({ error: 'link_needed', email: ADA.email });
  });

  it('stays on the page when the link is refused', async () => {
    const external = service();
    const linking = external.link('fake', NO_PROOF);
    (await request('/api/auth/external/fake/link')).flush(
      { error: 'invalid_password' },
      { status: 400, statusText: '' },
    );

    expect(await linking).toEqual({ ok: false, errors: {}, error: 'invalid_password' });
    expect(external.trip().intent).toBe('login');
  });

  // The app hashes its secret first: its request leaves a moment later.
  const request = (url: string) => vi.waitFor(() => http.expectOne(url));
});
