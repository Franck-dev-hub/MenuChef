import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { StyleguideSection } from './styleguide-section';

export const COLOUR_TOKENS = [
  'ground',
  'surface',
  'raised',
  'track',
  'ink',
  'ink-soft',
  'muted',
  'line',
  'line-soft',
  'hover',
  'action',
  'on-action',
  'action-hover',
  'accent',
  'on-accent',
  'accent-soft',
  'on-accent-soft',
  'focus',
  'success',
  'success-soft',
  'warning',
  'warning-soft',
  'danger',
  'danger-soft',
  'scrim',
] as const;

@Component({
  selector: 'app-colours-block',
  imports: [TranslocoPipe, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './colours-block.html',
  styleUrl: './colours-block.css',
})
export class ColoursBlock {
  protected readonly tokens = COLOUR_TOKENS;
}
