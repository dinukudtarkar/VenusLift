import { CommonModule } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { IGalleryCategory } from '../../../core/models/api.models';
import { apiErrorMessage } from '../../../core/utils/api-error-message';
import { GalleryApiService } from '../../../features/gallery/gallery-api.service';

@Component({
  selector: 'app-gallery-categories',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, PageBreadcrumbComponent],
  templateUrl: './gallery-categories.component.html',
})
export class GalleryCategoriesComponent implements OnInit {
  private readonly galleryApi = inject(GalleryApiService);
  private readonly changeDetector = inject(ChangeDetectorRef);
  categories: IGalleryCategory[] = [];
  editingCategory: IGalleryCategory | null = null;
  loading = true;
  saving = false;
  errorMessage = '';
  successMessage = '';
  isFormOpen = false;

  readonly form = new FormGroup({
    name: new FormControl('', { nonNullable: true, validators: [Validators.required, Validators.maxLength(100)] }),
    slug: new FormControl('', { nonNullable: true, validators: [Validators.maxLength(120), Validators.pattern(/^[a-zA-Z0-9_-]*$/)] }),
    description: new FormControl('', { nonNullable: true }),
  });

  ngOnInit(): void { this.loadCategories(); }

  loadCategories(): void {
    this.loading = true;
    this.galleryApi.categories().subscribe({
      next: (response) => {
        this.categories = response.data;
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

  startCreate(): void {
    this.editingCategory = null;
    this.isFormOpen = true;
    this.errorMessage = '';
    this.form.reset({ name: '', slug: '', description: '' });
  }

  edit(category: IGalleryCategory): void {
    this.editingCategory = category;
    this.isFormOpen = true;
    this.errorMessage = '';
    this.form.reset({ name: category.name, slug: category.slug, description: category.description ?? '' });
  }

  resetForm(): void {
    this.editingCategory = null;
    this.isFormOpen = false;
    this.form.reset({ name: '', slug: '', description: '' });
  }

  save(): void {
    this.errorMessage = '';
    this.successMessage = '';
    if (this.form.invalid) { this.form.markAllAsTouched(); return; }
    const value = this.form.getRawValue();
    const payload = {
      name: value.name.trim(),
      ...(value.slug.trim() ? { slug: value.slug.trim() } : {}),
      description: value.description.trim() || null,
    };
    this.saving = true;
    const request = this.editingCategory
      ? this.galleryApi.updateCategory(this.editingCategory.id, payload)
      : this.galleryApi.createCategory(payload);
    request.subscribe({
      next: (response) => { this.successMessage = response.message; this.saving = false; this.resetForm(); this.loadCategories(); },
      error: (error: unknown) => { this.errorMessage = apiErrorMessage(error); this.saving = false; },
    });
  }

  delete(category: IGalleryCategory): void {
    if (!window.confirm(`Delete “${category.name}” and all of its gallery images?`)) return;
    this.galleryApi.deleteCategory(category.id).subscribe({
      next: (response) => { this.successMessage = response.message; this.loadCategories(); },
      error: (error: unknown) => this.errorMessage = apiErrorMessage(error),
    });
  }
}
