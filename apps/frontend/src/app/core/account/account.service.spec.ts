import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { AuthService, CurrentUser } from '../auth/auth.service';
import { AccountService } from './account.service';

// The auth option's own copy: the core one admits everyone and signs no one out.
describe('AccountService of the auth option', () => {
  const user = signal<CurrentUser | null>(null);
  const logout = vi.fn(() => Promise.resolve());

  beforeEach(() => {
    user.set(null);
    TestBed.configureTestingModule({
      providers: [
        {
          provide: AuthService,
          useValue: { user, loggedIn: () => !!user(), load: () => Promise.resolve(null), logout },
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

  it('signs out through the API, links the login page and adds 2FA to the settings', async () => {
    const account = TestBed.inject(AccountService);

    await account.signOut();

    expect(logout).toHaveBeenCalled();
    expect(account.signInPath).toBe('login');
    expect(account.settingsSection).toBeTypeOf('function');
  });
});
