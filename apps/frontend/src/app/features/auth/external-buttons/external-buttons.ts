import { ChangeDetectionStrategy, Component, inject, input, signal } from '@angular/core';
import { TranslocoPipe } from '@jsverse/transloco';
import { ExternalLoginService } from '../../../core/auth/external-login.service';
import { ExternalProvider } from '../../../core/auth/external-provider';
import { Button } from '../../../shared/ui/button/button';

// "Continue with Google" and the like. Nothing without a provider.
@Component({
  selector: 'app-external-buttons',
  imports: [TranslocoPipe, Button],
  changeDetection: ChangeDetectionStrategy.OnPush,
  template: `
    @if (providers().length) {
      <p class="external-buttons__or">{{ 'auth.external.or' | transloco }}</p>
      @for (provider of providers(); track provider.name) {
        <app-button variant="secondary" block [disabled]="pending()" (click)="go(provider.name)">
          <img class="external-buttons__logo" alt="" width="20" height="20" [src]="provider.logo" />
          {{ 'auth.external.continue' | transloco: { provider: provider.label } }}
        </app-button>
      }
      @if (failure(); as failure) {
        <!-- t(auth.failure.too_many_attempts, auth.failure.unknown) -->
        <p class="external-buttons__error" role="alert">
          {{ 'auth.failure.' + failure | transloco }}
        </p>
      }
    }
  `,
  styleUrl: './external-buttons.css',
})
export class ExternalButtons {
  private readonly external = inject(ExternalLoginService);

  readonly back = input<string>();
  readonly remember = input(false);
  protected readonly providers = signal<readonly ExternalProvider[]>([]);
  protected readonly pending = signal(false);
  protected readonly failure = signal<string | null>(null);

  constructor() {
    void this.external.offered().then((providers) => this.providers.set(providers));
  }

  protected async go(provider: string): Promise<void> {
    this.pending.set(true);
    const outcome = await this.external.login(provider, this.remember(), this.back());
    this.pending.set(false);
    if (!outcome.ok) {
      this.failure.set(outcome.error === 'too_many_attempts' ? outcome.error : 'unknown');
    }
  }
}
