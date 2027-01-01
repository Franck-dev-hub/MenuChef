import { provideHttpClient } from '@angular/common/http';
import { TestBed } from '@angular/core/testing';
import { translocoTesting, translocoTestingProviders } from '../../../../testing/transloco-testing';
import { AccountDataService, Device } from '../../../core/auth/account-data.service';
import { AccountDevices } from './account-devices';

function device(id: number, current = false): Device {
  return { id, kind: 'web', browser: 'Firefox', system: null, lastSeenAt: '2026-01-01', current };
}

describe('AccountDevices', () => {
  it('shows this device first and four others, then all of them on demand', async () => {
    const devices = [1, 2, 3, 4, 5, 6].map((id) => device(id)).concat(device(7, true));
    TestBed.configureTestingModule({
      imports: [AccountDevices, ...translocoTesting()],
      providers: [
        provideHttpClient(),
        ...translocoTestingProviders,
        { provide: AccountDataService, useValue: { devices: async () => devices } },
      ],
    });
    const fixture = TestBed.createComponent(AccountDevices);
    const element = fixture.nativeElement as HTMLElement;
    const rows = (): string[] =>
      [...element.querySelectorAll('.account-devices__device')].map((row) => row.textContent ?? '');
    await fixture.whenStable();

    expect(rows()).toHaveLength(5);
    // The only one without a way to sign it out.
    expect(
      element.querySelectorAll('.settings-section__row')[0].querySelector('button'),
    ).toBeNull();

    element.querySelector<HTMLButtonElement>('.account-devices__more button')?.click();
    await fixture.whenStable();
    expect(rows()).toHaveLength(7);
    expect(element.querySelector('.account-devices__more')).toBeNull();
  });
});
