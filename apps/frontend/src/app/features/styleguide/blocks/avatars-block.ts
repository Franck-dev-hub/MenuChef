import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { AVATAR_HUES, AvatarHue } from '../../../core/account/avatar-hues';
import { Avatar } from '../../../shared/ui/avatar/avatar';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-avatars-block',
  imports: [TranslocoPipe, Avatar, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `<app-styleguide-section [heading]="'styleguide.avatars.title' | transloco">
    <div class="avatars">
      @for (hue of hues; track hue) {
        <app-avatar large [name]="hue ?? 'accent'" [hue]="hue" [attr.title]="hue ?? 'accent'" />
      }
      <app-avatar />
    </div>
  </app-styleguide-section>`,
  styles: `
    .avatars {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: var(--space-3);
    }
  `,
})
export class AvatarsBlock {
  protected readonly hues: readonly (AvatarHue | null)[] = [null, ...AVATAR_HUES];
}
