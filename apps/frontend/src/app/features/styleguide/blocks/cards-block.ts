import { ChangeDetectionStrategy, Component } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { Button } from '../../../shared/ui/button/button';
import { Card } from '../../../shared/ui/card/card';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-cards-block',
  imports: [TranslocoPipe, Button, Card, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './cards-block.html',
  styleUrl: './cards-block.css',
})
export class CardsBlock {}
