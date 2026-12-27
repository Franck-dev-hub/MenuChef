import {
  ChangeDetectionStrategy,
  Component,
  DestroyRef,
  ElementRef,
  ViewEncapsulation,
  afterNextRender,
  inject,
  input,
  output,
  signal,
} from '@angular/core';
import { Router } from '@angular/router';
import { TranslocoPipe, TranslocoService, provideTranslocoScope } from '@jsverse/transloco';
import { AudienceService } from '../../../core/audience/audience.service';
import { pagePattern } from '../../../core/audience/page-pattern';
import { Button } from '../button/button';
import { ToastService } from '../toast/toast.service';

// Interested or not in a feature not built yet: one answer per account, until it undoes it.
@Component({
  selector: 'app-interest-poll',
  imports: [TranslocoPipe, Button],
  viewProviders: [provideTranslocoScope('ui')],
  changeDetection: ChangeDetectionStrategy.OnPush,
  encapsulation: ViewEncapsulation.None,
  host: { class: 'interest-poll' },
  template: `@if (state() !== 'hidden') {
      <!-- Both look the same: a brighter "yes" would skew the answers. -->
      <div class="interest-poll__choices">
        <app-button
          class="interest-poll__choice"
          variant="secondary"
          [disabled]="state() === 'sending'"
          (click)="answer(true)"
        >
          {{ 'ui.soon.interested' | transloco }}
        </app-button>
        <app-button
          class="interest-poll__choice"
          variant="secondary"
          [disabled]="state() === 'sending'"
          (click)="answer(false)"
        >
          {{ 'ui.soon.notInterested' | transloco }}
        </app-button>
      </div>
    }
    @if (state() === 'failed') {
      <p class="interest-poll__notice" role="alert">{{ 'ui.soon.failed' | transloco }}</p>
    }`,
  styles: `
    .interest-poll {
      display: block;
    }

    /* Inline, not flex: once wrapped on a phone, the buttons follow the text alignment around. */
    .interest-poll__choices {
      margin: calc(var(--space-2) / -2);
    }

    .interest-poll__choice {
      margin: calc(var(--space-2) / 2);
    }

    .interest-poll__notice {
      margin: 0;
      color: var(--ink-soft);
    }
  `,
})
export class InterestPoll {
  private readonly audience = inject(AudienceService);
  private readonly destroyRef = inject(DestroyRef);
  private readonly router = inject(Router);
  private readonly toasts = inject(ToastService);
  private readonly transloco = inject(TranslocoService);

  /** The feature's name in the back office: letters, digits, "-" and "_", 60 at most. */
  readonly feature = input.required<string>();
  /** The feature's name for the user, already translated. */
  readonly label = input.required<string>();

  /** Whether the account has answered, once known: a frame around the question then hides itself. */
  readonly answered = output<boolean>();

  protected readonly state = signal<'hidden' | 'open' | 'sending' | 'failed'>('hidden');

  constructor() {
    const host = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
    afterNextRender(() => {
      // A teaser at the bottom of a page counts once scrolled to, not when the page opens.
      const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          observer.disconnect();
          void this.seen();
        }
      });
      observer.observe(host);
      this.destroyRef.onDestroy(() => observer.disconnect());
    });
  }

  protected async answer(interested: boolean): Promise<void> {
    // The click lands on the host, which a disabled button does not stop.
    if (this.state() === 'sending') {
      return;
    }
    this.state.set('sending');
    if (!(await this.audience.answer(this.feature(), this.page(), interested))) {
      this.state.set('failed');

      return;
    }
    this.state.set('hidden');
    this.tell(true);
    // Kept until closed: nothing else on the page shows the answer, nor takes it back.
    this.toasts.show(
      interested
        ? this.transloco.translate('soon.saidInterested', { feature: this.label() }, 'ui')
        : this.transloco.translate('soon.saidNotInterested', { feature: this.label() }, 'ui'),
      {
        tone: 'success',
        duration: 0,
        action: {
          label: this.transloco.translate('soon.undo', {}, 'ui'),
          run: () => void this.undo(),
        },
      },
    );
  }

  private async undo(): Promise<void> {
    if (!(await this.audience.undo(this.feature()))) {
      this.toasts.show(this.transloco.translate('soon.failed', {}, 'ui'), { tone: 'danger' });

      return;
    }
    this.state.set('open');
    this.tell(false);
  }

  private page(): string {
    return pagePattern(this.router.routerState.snapshot.root);
  }

  private async seen(): Promise<void> {
    const answered = await this.audience.view(this.feature(), this.page());
    this.state.set(answered === false ? 'open' : 'hidden');
    this.tell(answered === true);
  }

  private tell(answered: boolean): void {
    // The user may leave the page before the API answers: a destroyed output throws.
    if (!this.destroyRef.destroyed) {
      this.answered.emit(answered);
    }
  }
}
