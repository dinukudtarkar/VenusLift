import { Component, inject } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { AuthPageLayoutComponent } from '../../../layout/shell/auth-page-layout/auth-page-layout.component';
import { SignInContentComponent } from '../../../shared/components/full-width-pages/auth/sign-in';
import { SignInFormData } from '../../../shared/components/full-width-pages/auth/sign-in/schema';
import { AuthService } from '../../../core/services/auth.service';
import { apiErrorMessage } from '../../../core/utils/api-error-message';

@Component({
  selector: 'app-sign-in',
  imports: [
    AuthPageLayoutComponent,
    SignInContentComponent,
  ],
  templateUrl: './sign-in.component.html',
  styles: ``
})
export class SignInComponent {
  private readonly auth = inject(AuthService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  isSubmitting = false;
  errorMessage = '';

  constructor() {
    if (this.auth.isAuthenticated && this.auth.user()?.role?.slug === 'admin') {
      void this.router.navigateByUrl('/');
    }
  }

  signIn(data: SignInFormData): void {
    this.errorMessage = '';
    this.isSubmitting = true;
    this.auth.login({ email: data.email, password: data.password, device_name: 'venus-lift-admin' }).subscribe({
      next: (response) => {
        if (response.data.user.role?.slug !== 'admin') {
          this.errorMessage = 'This dashboard is available to administrators only.';
          this.isSubmitting = false;
          this.auth.logout().subscribe();
          return;
        }
        const returnUrl = this.route.snapshot.queryParamMap.get('returnUrl');
        const safeUrl = returnUrl?.startsWith('/') && !returnUrl.startsWith('//') ? returnUrl : '/';
        void this.router.navigateByUrl(safeUrl);
      },
      error: (error: unknown) => {
        this.errorMessage = apiErrorMessage(error, 'Login failed. Check your email and password.');
        this.isSubmitting = false;
      },
    });
  }
}
