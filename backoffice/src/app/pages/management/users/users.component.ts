import { CommonModule } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { IPagination } from '../../../core/models/api-response.model';
import { IRole, IUser, IUserLoginSession, IUserPayload } from '../../../core/models/api.models';
import { apiErrorMessage } from '../../../core/utils/api-error-message';
import { RolesApiService } from '../../../features/roles/roles-api.service';
import { UsersApiService } from '../../../features/users/users-api.service';

@Component({
  selector: 'app-users',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, PageBreadcrumbComponent],
  templateUrl: './users.component.html',
})
export class UsersComponent implements OnInit {
  private readonly usersApi = inject(UsersApiService);
  private readonly rolesApi = inject(RolesApiService);
  private readonly changeDetector = inject(ChangeDetectorRef);

  users: IUser[] = [];
  roles: IRole[] = [];
  sessions: IUserLoginSession[] = [];
  pagination: IPagination | null = null;
  loading = true;
  saving = false;
  errorMessage = '';
  successMessage = '';
  editingUser: IUser | null = null;
  historyUser: IUser | null = null;
  isFormOpen = false;

  readonly form = new FormGroup({
    name: new FormControl('', { nonNullable: true, validators: [Validators.required, Validators.maxLength(255)] }),
    email: new FormControl('', { nonNullable: true, validators: [Validators.required, Validators.email] }),
    password: new FormControl('', { nonNullable: true, validators: [Validators.required, Validators.minLength(8)] }),
    role_id: new FormControl<number | null>(null),
  });

  ngOnInit(): void {
    this.loadRoles();
    this.loadUsers();
  }

  loadUsers(page = 1): void {
    this.loading = true;
    this.usersApi.list(page).subscribe({
      next: (response) => {
        this.users = response.data;
        this.pagination = response.meta?.pagination ?? null;
        this.loading = false;
        this.changeDetector.detectChanges();
      },
      error: (error: unknown) => {
        this.errorMessage = apiErrorMessage(error);
        this.loading = false;
        this.changeDetector.detectChanges();
      },
    });
  }

  private loadRoles(): void {
    this.rolesApi.list().subscribe({
      next: (response) => {
        this.roles = response.data;
        this.changeDetector.detectChanges();
      },
      error: (error: unknown) => {
        this.errorMessage = apiErrorMessage(error);
        this.changeDetector.detectChanges();
      },
    });
  }

  startCreate(): void {
    this.editingUser = null;
    this.isFormOpen = true;
    this.successMessage = '';
    this.form.reset({ name: '', email: '', password: '', role_id: null });
    this.form.controls.password.setValidators([Validators.required, Validators.minLength(8)]);
    this.form.controls.password.updateValueAndValidity();
  }

  startEdit(user: IUser): void {
    this.editingUser = user;
    this.isFormOpen = true;
    this.successMessage = '';
    this.form.reset({ name: user.name, email: user.email, password: '', role_id: user.role?.id ?? null });
    this.form.controls.password.clearValidators();
    this.form.controls.password.updateValueAndValidity();
  }

  cancelEdit(): void {
    this.editingUser = null;
    this.isFormOpen = false;
    this.form.reset({ name: '', email: '', password: '', role_id: null });
    this.form.controls.password.setValidators([Validators.required, Validators.minLength(8)]);
    this.form.controls.password.updateValueAndValidity();
  }

  saveUser(): void {
    this.errorMessage = '';
    this.successMessage = '';
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const value = this.form.getRawValue();
    const payload: IUserPayload = {
      name: value.name.trim(),
      email: value.email.trim(),
      role_id: value.role_id,
      ...(value.password ? { password: value.password } : {}),
    };

    this.saving = true;
    const request = this.editingUser
      ? this.usersApi.update(this.editingUser.id, payload)
      : this.usersApi.create(payload as IUserPayload & { password: string });

    request.subscribe({
      next: (response) => {
        this.successMessage = response.message;
        this.saving = false;
        this.cancelEdit();
        this.loadUsers(this.pagination?.current_page ?? 1);
      },
      error: (error: unknown) => {
        this.errorMessage = apiErrorMessage(error);
        this.saving = false;
      },
    });
  }

  deleteUser(user: IUser): void {
    if (!window.confirm(`Delete ${user.name}?`)) return;
    this.usersApi.delete(user.id).subscribe({
      next: (response) => {
        this.successMessage = response.message;
        this.loadUsers(this.pagination?.current_page ?? 1);
      },
      error: (error: unknown) => this.errorMessage = apiErrorMessage(error),
    });
  }

  showLoginHistory(user: IUser): void {
    this.historyUser = user;
    this.sessions = [];
    this.usersApi.loginHistory(user.id).subscribe({
      next: (response) => this.sessions = response.data,
      error: (error: unknown) => this.errorMessage = apiErrorMessage(error),
    });
  }

  changePage(delta: number): void {
    const page = (this.pagination?.current_page ?? 1) + delta;
    if (page >= 1 && page <= (this.pagination?.last_page ?? 1)) this.loadUsers(page);
  }
}
