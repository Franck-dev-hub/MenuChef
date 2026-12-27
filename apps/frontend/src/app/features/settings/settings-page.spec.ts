import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { translocoTesting, translocoTestingProviders } from '../../../testing/transloco-testing';
import { PROJECT_SETTINGS } from '../../core/settings/project-settings';
import { SettingsSection } from '../../shared/ui/settings-section/settings-section';
import { SettingsPage } from './settings-page';

@Component({
  selector: 'app-own-settings',
  imports: [SettingsSection],
  template: '<app-settings-section heading="Own section" anchor="own" />',
})
class OwnSettings {}

describe('SettingsPage', () => {
  async function open(): Promise<HTMLElement> {
    TestBed.configureTestingModule({
      imports: [SettingsPage, ...translocoTesting({})],
      providers: [
        provideRouter([]),
        { provide: PROJECT_SETTINGS, useValue: () => Promise.resolve(OwnSettings) },
        ...translocoTestingProviders,
      ],
    });
    const fixture = TestBed.createComponent(SettingsPage);
    await fixture.whenStable();
    fixture.detectChanges();

    return fixture.nativeElement as HTMLElement;
  }

  it("shows the app's own section", async () => {
    expect((await open()).querySelector('.settings')?.textContent).toContain('Own section');
  });

  it('lists the sections in the order of the page, each linked to its own', async () => {
    const links = [...(await open()).querySelectorAll('.settings-menu__link')];

    expect(links.map((link) => link.getAttribute('href'))).toEqual(['/#appearance', '/#own']);
    expect(links[1].textContent).toBe('Own section');
  });
});
