import { ChangeDetectionStrategy, Component, signal } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { Button } from '../../../shared/ui/button/button';
import { Segments } from '../../../shared/ui/segments/segments';
import { SettingsSection } from '../../../shared/ui/settings-section/settings-section';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-sections-block',
  imports: [TranslocoPipe, Button, Segments, SettingsSection, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './sections-block.html',
})
export class SectionsBlock {
  protected readonly density = signal('comfortable');
}
