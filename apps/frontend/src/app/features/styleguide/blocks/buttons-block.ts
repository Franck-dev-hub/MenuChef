import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { Button, ButtonVariant } from '../../../shared/ui/button/button';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-buttons-block',
  imports: [TranslocoPipe, Button, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './buttons-block.html',
  styleUrl: './buttons-block.css',
})
export class ButtonsBlock {
  protected readonly variants: readonly ButtonVariant[] = [
    'primary',
    'secondary',
    'ghost',
    'danger',
  ];
}
