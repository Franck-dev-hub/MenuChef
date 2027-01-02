import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';

// A week as the app shows it, beside the title. Hidden from screen readers: the sections say the same.
@Component({
  selector: 'app-landing-preview',
  imports: [TranslocoPipe],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { class: 'preview', 'aria-hidden': 'true' },
  template: `
    <p class="preview__title">{{ 'landing.preview.title' | transloco }}</p>
    <!-- t(landing.preview.meals.curry, landing.preview.meals.gratin, landing.preview.meals.soup) -->
    <ul class="preview__meals">
      @for (meal of meals; track meal.key) {
        <li class="preview__meal">
          <span>{{ 'landing.preview.meals.' + meal.key | transloco }}</span>
          <span class="preview__servings">{{
            'landing.preview.servings' | transloco: { count: meal.servings }
          }}</span>
        </li>
      }
    </ul>
    <p class="preview__sum">{{ 'landing.preview.toBuy' | transloco }}</p>
    <p class="preview__note">{{ 'landing.preview.covered' | transloco }}</p>
  `,
  styles: `
    :host {
      display: grid;
      gap: var(--space-3);
      padding: var(--space-6);
      border: 1px solid var(--line-soft);
      border-radius: var(--radius-sheet);
      background: var(--surface);
    }

    .preview__title {
      margin: 0 0 var(--space-1);
      font-family: var(--display-family);
      font-size: var(--text-title);
      font-stretch: var(--display-stretch);
      font-weight: 700;
    }

    .preview__meals {
      display: grid;
      gap: var(--space-2);
      margin: 0;
      padding: 0;
      list-style: none;
    }

    .preview__meal {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: var(--space-3);
      min-height: 3rem;
      padding: 0 var(--space-4);
      border-radius: var(--radius-control);
      background: var(--track);
    }

    .preview__servings {
      padding: var(--space-1) var(--space-3);
      border-radius: var(--radius-control);
      background: var(--accent-soft);
      color: var(--on-accent-soft);
      font-size: var(--text-caption);
      font-weight: 600;
      white-space: nowrap;
    }

    .preview__sum {
      margin: var(--space-2) 0 0;
      font-weight: 600;
    }

    .preview__note {
      margin: 0;
      color: var(--muted);
      font-size: var(--text-caption);
    }
  `,
})
export class LandingPreview {
  protected readonly meals = [
    { key: 'curry', servings: 4 },
    { key: 'gratin', servings: 2 },
    { key: 'soup', servings: 4 },
  ];
}
