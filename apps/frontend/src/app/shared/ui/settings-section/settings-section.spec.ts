import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { SettingsSection } from './settings-section';

@Component({
  imports: [SettingsSection],
  template: `<app-settings-section heading="Appearance" anchor="appearance">
      <div class="settings-section__row">Theme</div>
    </app-settings-section>
    <app-settings-section heading="Security" anchor="security" [open]="false">
      <div class="settings-section__row">2FA</div>
    </app-settings-section>`,
})
class Host {}

describe('SettingsSection', () => {
  afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
    Reflect.deleteProperty(Element.prototype, 'scrollIntoView');
  });

  it('opens by default and folds each section on its own, keeping folded rows out of reach', () => {
    const fixture = TestBed.createComponent(Host);
    fixture.detectChanges();
    const page = fixture.nativeElement as HTMLElement;
    const toggles = [...page.querySelectorAll<HTMLButtonElement>('h2 button')];
    const state = () => ({
      expanded: toggles.map((toggle) => toggle.getAttribute('aria-expanded')),
      inert: [...page.querySelectorAll<HTMLElement>('.settings-section__panel')].map(
        (panel) => panel.inert,
      ),
    });

    expect(toggles.map((toggle) => toggle.textContent?.trim())).toEqual(['Appearance', 'Security']);
    expect(state()).toEqual({ expanded: ['true', 'false'], inert: [false, true] });

    toggles[1].click();
    fixture.detectChanges();

    expect(state()).toEqual({ expanded: ['true', 'true'], inert: [false, false] });
  });

  it('flashes only the section reached last', async () => {
    // On a busy machine, the real flash can end before the test looks at it.
    vi.useFakeTimers({
      toFake: ['setTimeout', 'clearTimeout', 'requestAnimationFrame', 'cancelAnimationFrame'],
    });
    vi.stubGlobal('matchMedia', () => ({ matches: true }));
    Element.prototype.scrollIntoView = vi.fn();
    TestBed.configureTestingModule({ providers: [provideRouter([])] });
    const fixture = TestBed.createComponent(Host);
    fixture.detectChanges();
    const page = fixture.nativeElement as HTMLElement;
    const flashing = () => {
      vi.advanceTimersToNextFrame();
      fixture.detectChanges();

      return [...page.querySelectorAll('.settings-section--flash h2')].map((title) =>
        title.textContent?.trim(),
      );
    };
    const router = TestBed.inject(Router);

    await router.navigate([], { fragment: 'appearance' });
    expect(flashing()).toEqual(['Appearance']);
    await router.navigate([], { fragment: 'security' });
    expect(flashing()).toEqual(['Security']);
  });
});
