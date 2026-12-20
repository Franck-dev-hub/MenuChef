import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { LucideBookOpen } from '@lucide/angular';
import { StatusPage } from '../../shared/ui/status-page/status-page';

@Component({
  selector: 'app-recipes-page',
  imports: [TranslocoPipe, StatusPage],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './recipes-page.html',
  styles: `
    .recipes {
      display: flex;
      flex-direction: column;
      padding-top: var(--space-6);
    }

    .recipes__title {
      margin: 0;
      font-family: var(--display-family);
      font-stretch: var(--display-stretch);
      font-size: var(--text-display);
      line-height: 2.25rem;
      font-weight: 720;
    }
  `,
})
export class RecipesPage {
  protected readonly icon = LucideBookOpen;
}
