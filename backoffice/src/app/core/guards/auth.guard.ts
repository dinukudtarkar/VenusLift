import { inject } from '@angular/core';
import { CanActivateChildFn, Router } from '@angular/router';
import { AuthService } from '../services/auth.service';

export const authGuard: CanActivateChildFn = (_childRoute, state) => {
  const auth = inject(AuthService);
  const router = inject(Router);

  return auth.isAuthenticated && auth.user()?.role?.slug === 'admin'
    ? true
    : router.createUrlTree(['/signin'], { queryParams: { returnUrl: state.url } });
};
