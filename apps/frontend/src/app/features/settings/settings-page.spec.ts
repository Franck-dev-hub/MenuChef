import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { translocoTesting, translocoTestingProviders } from '../../../testing/transloco-testing';
import { PROJECT_SETTINGS } from '../../core/settings/project-settings';
import { SettingsPage } from './settings-page';

@Component({ selector: 'app-own-settings', template: 'Own section' })
class OwnSettings {}

describe('SettingsPage', () => {
  it("shows the app's own section", async () => {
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

    expect((fixture.nativeElement as HTMLElement).textContent).toContain('Own section');
  });
});
