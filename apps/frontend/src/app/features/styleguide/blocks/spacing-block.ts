import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-spacing-block',
  imports: [TranslocoPipe, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './spacing-block.html',
  styleUrl: './spacing-block.css',
})
export class SpacingBlock {
  protected readonly spaces = [1, 2, 3, 4, 5, 6, 8, 12] as const;
  protected readonly radii = ['tessera', 'inner', 'control', 'panel', 'sheet'] as const;
}
