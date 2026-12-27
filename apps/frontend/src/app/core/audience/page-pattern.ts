import { ActivatedRouteSnapshot } from '@angular/router';

// "/recipes/:id" for /fr/recipes/42: one page whatever the language, and no id sent.
export function pagePattern(root: ActivatedRouteSnapshot): string {
  const paths: string[] = [];
  for (let route = root.firstChild; route; route = route.firstChild) {
    paths.push(route.routeConfig?.path ?? '');
  }

  return `/${paths.filter((path) => path !== '' && path !== ':lang').join('/')}`;
}
