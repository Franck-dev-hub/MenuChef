import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-type-block',
  imports: [TranslocoPipe, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './type-block.html',
  styleUrl: './type-block.css',
})
export class TypeBlock {
  protected readonly sizes = ['display', 'title', 'heading', 'input', 'body', 'caption'] as const;
}
