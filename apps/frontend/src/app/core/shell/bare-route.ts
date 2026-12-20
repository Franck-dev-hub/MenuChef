import { inject, Signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { ActivatedRouteSnapshot, NavigationEnd, Router } from '@angular/router';
import { filter, map } from 'rxjs';

/** Whether the current route asks for the page alone, without menus: `data: { bare: true }`. */
export function bareRoute(): Signal<boolean> {
  const router = inject(Router);

  return toSignal(
    router.events.pipe(
      filter((event) => event instanceof NavigationEnd),
      map(() => isBare(router.routerState.snapshot.root)),
    ),
    { initialValue: false },
  );
}

function isBare(route: ActivatedRouteSnapshot): boolean {
  let deepest = route;
  while (deepest.firstChild) {
    deepest = deepest.firstChild;
  }

  return deepest.data['bare'] === true;
}
