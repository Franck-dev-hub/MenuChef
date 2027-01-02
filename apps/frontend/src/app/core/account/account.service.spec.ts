import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { AuthService, CurrentUser } from '../auth/auth.service';
import { AccountService } from './account.service';

// The auth option's own copy: the core one admits everyone and signs no one out.
describe('AccountService of the auth option', () => {
  const user = signal<CurrentUser | null>(null);
  const logout = vi.fn(() => Promise.resolve());
  const changeLanguage = vi.fn(() => Promise.resolve({ ok: false }));

  beforeEach(() => {
    user.set(null);
    TestBed.configureTestingModule({
      providers: [
        {
          provide: AuthService,
          useValue: {
            user,
            loggedIn: () => !!user(),
            load: () => Promise.resolve(null),
            logout,
            changeLanguage,
          },
        },
      ],
    });
  });

  it('shows the menus only once signed in', () => {
    const account = TestBed.inject(AccountService);
    expect(account.admitted()).toBe(false);

    user.set({ email: 'ada@example.com', username: 'ada', hue: 'teal', roles: [] });

    expect(account.admitted()).toBe(true);
    expect(account.account()).toEqual({ name: 'ada', email: 'ada@example.com', hue: 'teal' });
  });

  it('keeps the language on the account once signed in, and says nothing when it fails', async () => {
    const account = TestBed.inject(AccountService);

    await account.saveLanguage('fr');
    expect(changeLanguage).not.toHaveBeenCalled();

    user.set({ email: 'ada@example.com', username: 'ada', roles: [] });
    await expect(account.saveLanguage('fr')).resolves.toBeUndefined();
    expect(changeLanguage).toHaveBeenCalledWith('fr');
  });

  it('signs out through the API, links the login page and adds 2FA to the settings', async () => {
    const account = TestBed.inject(AccountService);

    await account.signOut();

    expect(logout).toHaveBeenCalled();
    expect(account.signInPath).toBe('login');
    expect(account.settingsSection).toBeTypeOf('function');
  });
});
