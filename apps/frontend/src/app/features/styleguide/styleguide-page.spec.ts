import { TestBed } from '@angular/core/testing';
import { ThemeService } from '../../core/theme/theme.service';
import { translocoTesting } from '../../../testing/transloco-testing';
import styleguide from '../../../../public/i18n/styleguide/fr.json';
import ui from '../../../../public/i18n/ui/fr.json';
import { StyleguidePage } from './styleguide-page';

describe('StyleguidePage', () => {
  beforeEach(() => {
    localStorage.clear();
    // jsdom has none, and the teaser waits to be on screen.
    vi.stubGlobal(
      'IntersectionObserver',
      class {
        observe = vi.fn();
        disconnect = vi.fn();
      },
    );
    TestBed.configureTestingModule({
      imports: translocoTesting({ 'en-GB': {}, 'styleguide/en-GB': styleguide, 'ui/en-GB': ui }),
    });
  });

  afterEach(() => vi.unstubAllGlobals());

  async function render() {
    const fixture = TestBed.createComponent(StyleguidePage);
    await fixture.whenStable();

    return fixture;
  }

  it('shows a section per token group and component', async () => {
    const element = (await render()).nativeElement as HTMLElement;
    const headings = [...element.querySelectorAll('h2.section__heading')].map((heading) =>
      heading.textContent?.trim(),
    );

    // Read from the file, not typed: the default language of a project may be any.
    expect(headings).toEqual([
      styleguide.colours.title,
      styleguide.type.title,
      styleguide.spacing.title,
      styleguide.buttons.title,
      styleguide.fields.title,
      styleguide.cards.title,
      styleguide.sections.title,
      styleguide.avatars.title,
      styleguide.dialog.title,
      styleguide.toasts.title,
    ]);
    expect(element.querySelectorAll('.colours__item').length).toBeGreaterThan(0);
  });

  it('switches the theme', async () => {
    const fixture = await render();
    const dark = [...(fixture.nativeElement as HTMLElement).querySelectorAll('button')].find(
      (button) => button.textContent?.trim() === styleguide.theme.dark,
    )!;

    dark.click();
    await fixture.whenStable();

    expect(TestBed.inject(ThemeService).choice()).toBe('dark');
    expect(document.documentElement.dataset['theme']).toBe('dark');
  });
});
