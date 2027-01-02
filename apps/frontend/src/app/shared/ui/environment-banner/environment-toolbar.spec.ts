import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import en from '../../../../../public/i18n/ui/fr.json';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import { AppEnvironment, AppVersionService } from '../../../core/version/app-version.service';
import { ENVIRONMENT_TOOLS } from '../../../core/environment/environment-tools';
import { LastFailure } from '../../../core/http/last-failure.service';
import { ThemeService } from '../../../core/theme/theme.service';
import { ToastService } from '../toast/toast.service';
import { EnvironmentToolbar } from './environment-toolbar';

describe('EnvironmentToolbar', () => {
  const run = vi.fn();
  const writeText = vi.fn();
  let accounts: { username: string; admin: boolean }[] = [];

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: translocoTesting({ 'en-GB': {}, 'ui/en-GB': en }),
      providers: [
        translocoTestingProviders,
        provideRouter([]),
        {
          provide: ENVIRONMENT_TOOLS,
          useValue: [{ label: 'Demo data', environments: ['dev'], run }],
        },
      ],
    });
    vi.stubGlobal(
      'fetch',
      vi.fn((url: string) =>
        Promise.resolve(
          url === '/api/_dev/tools'
            ? Response.json({
                branch: 'feature/x',
                commit: 'abc1234',
                links: [{ label: 'Mailpit', path: '/_dev/mail/', icon: 'mail' }],
                accounts,
              })
            : new Response(null, { status: 404 }),
        ),
      ),
    );
    vi.stubGlobal('navigator', {
      userAgent: 'Test browser',
      languages: ['en-GB'],
      clipboard: { writeText },
    });
  });

  afterEach(() => {
    vi.unstubAllGlobals();
    vi.clearAllMocks();
    accounts = [];
  });

  const render = (environment: AppEnvironment) => {
    TestBed.inject(AppVersionService).environment.set(environment);
    const fixture = TestBed.createComponent(EnvironmentToolbar);
    fixture.detectChanges();
    const element = fixture.nativeElement as HTMLElement;

    return {
      element,
      fixture,
      menus: () =>
        [...element.querySelectorAll('summary')].map((label) => label.textContent?.trim()),
      item: (text: string) =>
        [...element.querySelectorAll<HTMLElement>('button, a')].find(
          (entry) => entry.textContent?.trim() === text,
        ),
    };
  };

  it('shows the branch, the commit and the links of the dev stack', async () => {
    const { element, item } = render('dev');

    await vi.waitFor(() => expect(element.textContent).toContain('feature/x'));
    expect(element.textContent).toContain('abc1234');
    expect(item('Mailpit')?.getAttribute('href')).toBe('/_dev/mail/');
    expect(item(en.environment.styleguide)).toBeDefined();
  });

  it('reads the commit of the image in preprod, and asks nothing of the dev API', async () => {
    TestBed.inject(AppVersionService).commit.set('def5678');
    const { element, fixture, menus } = render('preprod');
    await fixture.whenStable();

    expect(element.textContent).toContain('def5678');
    expect(menus()).not.toContain(en.environment.links);
    expect(fetch).not.toHaveBeenCalledWith('/api/_dev/tools', expect.anything());
  });

  it("runs the project's own buttons, in their environments only", () => {
    render('dev').item('Demo data')?.click();
    expect(run).toHaveBeenCalledOnce();

    expect(render('preprod').item('Demo data')).toBeUndefined();
  });

  it('offers the dev accounts, and says when the switch failed', async () => {
    accounts = [
      { username: 'admin', admin: true },
      { username: 'user', admin: false },
    ];
    const { element, item } = render('dev');
    await vi.waitFor(() => expect(item('admin')).toBeDefined());
    expect(item(en.environment.visitor)?.getAttribute('aria-pressed')).toBe('true');
    expect(item('admin')?.title).toBe(en.environment.admin);
    expect(item('user')?.title).toBe(en.environment.user);
    expect(element.textContent).toContain('user');

    item('admin')?.click();
    await vi.waitFor(() =>
      expect(TestBed.inject(ToastService).toasts()[0]?.message).toBe(en.environment.switchFailed),
    );
    expect(fetch).toHaveBeenCalledWith(
      '/api/_dev/account',
      expect.objectContaining({ body: '{"username":"admin"}' }),
    );
  });

  it('hides the account menu in a project without accounts', async () => {
    const { element, menus } = render('dev');
    await vi.waitFor(() => expect(element.textContent).toContain('feature/x'));

    expect(menus()).not.toContain(en.environment.account);
  });

  it('switches the theme and marks the current one', async () => {
    const { fixture, item } = render('dev');
    item(en.settings.theme.dark)?.click();
    await fixture.whenStable();

    expect(TestBed.inject(ThemeService).choice()).toBe('dark');
    expect(item(en.settings.theme.dark)?.getAttribute('aria-pressed')).toBe('true');
    TestBed.inject(ThemeService).choice.set('system');
  });

  it('names the last failed call, and copies it without the query of the page', () => {
    history.replaceState(null, '', '/en-GB/login?token=secret');
    TestBed.inject(LastFailure).failure.set({
      method: 'GET',
      path: '/api/notes',
      status: 500,
      at: '2026-01-01T00:00:00.000Z',
      profiler: '/_profiler/abc123',
    });
    const { item, menus } = render('preprod');
    expect(menus()).toContain(en.environment.lastError);
    expect(item(en.environment.profiler)?.getAttribute('href')).toBe('/_profiler/abc123');

    item(en.environment.report)?.click();
    const report = String(writeText.mock.calls[0][0]);
    expect(report).toContain('/en-GB/login');
    expect(report).toContain('500 GET /api/notes');
    expect(report).not.toContain('secret');
    history.replaceState(null, '', '/');
  });
});
