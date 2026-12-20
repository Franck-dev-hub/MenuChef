import { ChangeDetectionStrategy, Component, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { FormControl, ReactiveFormsModule, Validators } from '@angular/forms';
import { TranslocoPipe } from '@jsverse/transloco';
import { map } from 'rxjs';
import { Field } from '../../../shared/ui/field/field';
import { StyleguideSection } from './styleguide-section';

@Component({
  selector: 'app-fields-block',
  imports: [TranslocoPipe, ReactiveFormsModule, Field, StyleguideSection],
  changeDetection: ChangeDetectionStrategy.OnPush,
  templateUrl: './fields-block.html',
  styleUrl: './fields-block.css',
})
export class FieldsBlock {
  protected readonly name = signal('');
  protected readonly email = new FormControl('', {
    nonNullable: true,
    validators: [Validators.required, Validators.email],
  });
  protected readonly emailInvalid = toSignal(
    this.email.events.pipe(map(() => this.email.invalid && this.email.touched)),
    { initialValue: false },
  );
}
