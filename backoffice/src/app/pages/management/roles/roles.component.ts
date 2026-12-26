import { CommonModule } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { IRole } from '../../../core/models/api.models';
import { apiErrorMessage } from '../../../core/utils/api-error-message';
import { RolesApiService } from '../../../features/roles/roles-api.service';

@Component({
  selector: 'app-user-roles',
  standalone: true,
  imports: [CommonModule, PageBreadcrumbComponent],
  templateUrl: './roles.component.html',
})
export class RolesComponent implements OnInit {
  private readonly rolesApi = inject(RolesApiService);
  readonly roles = signal<IRole[]>([]);
  readonly loading = signal(true);
  readonly errorMessage = signal('');

  ngOnInit(): void {
    this.rolesApi.list().subscribe({
      next: (response) => {
        this.roles.set(Array.isArray(response.data) ? response.data : []);
        this.loading.set(false);
      },
      error: (error: unknown) => {
        this.errorMessage.set(apiErrorMessage(error));
        this.loading.set(false);
      },
    });
  }
}
