import { CommonModule } from '@angular/common';
import { ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { FormControl, FormGroup, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { PageBreadcrumbComponent } from '../../../shared/components/common/page-breadcrumb/page-breadcrumb.component';
import { IPagination } from '../../../core/models/api-response.model';
import { IGalleryCategory, IGalleryImage } from '../../../core/models/api.models';
import { apiErrorMessage } from '../../../core/utils/api-error-message';
import { GalleryApiService } from '../../../features/gallery/gallery-api.service';

@Component({
  selector: 'app-gallery-images',
  standalone: true,
  imports: [CommonModule, FormsModule, ReactiveFormsModule, PageBreadcrumbComponent],
  templateUrl: './gallery-images.component.html',
})
export class GalleryImagesComponent implements OnInit {
  private readonly galleryApi = inject(GalleryApiService);
  private readonly changeDetector = inject(ChangeDetectorRef);
  categories: IGalleryCategory[] = [];
  images: IGalleryImage[] = [];
  pagination: IPagination | null = null;
  selectedFile: File | null = null;
  filterCategoryId: number | null = null;
  loading = true;
  uploading = false;
  errorMessage = '';
  successMessage = '';
  isUploadOpen = false;

  readonly form = new FormGroup({
    image_type_id: new FormControl<number | null>(null, { validators: [Validators.required] }),
    alt_text: new FormControl('', { nonNullable: true, validators: [Validators.maxLength(255)] }),
    caption: new FormControl('', { nonNullable: true, validators: [Validators.maxLength(255)] }),
    sort_order: new FormControl(0, { nonNullable: true, validators: [Validators.min(0), Validators.max(65535)] }),
    is_active: new FormControl(true, { nonNullable: true }),
  });

  ngOnInit(): void {
    this.galleryApi.categories().subscribe({
      next: (response) => {
        this.categories = response.data;
        this.changeDetector.detectChanges();
      },
      error: (error: unknown) => {
        this.errorMessage = apiErrorMessage(error);
        this.changeDetector.detectChanges();
      },
    });
    this.loadImages();
  }

  onFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    this.selectedFile = input.files?.[0] ?? null;
  }

  openUpload(): void {
    this.errorMessage = '';
    this.isUploadOpen = true;
  }

  closeUpload(): void {
    if (this.uploading) return;
    this.isUploadOpen = false;
  }

  loadImages(page = 1): void {
    this.loading = true;
    this.galleryApi.images(page, 24, this.filterCategoryId ?? undefined).subscribe({
      next: (response) => {
        this.images = response.data;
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

  upload(): void {
    this.errorMessage = '';
    this.successMessage = '';
    if (this.form.invalid || !this.selectedFile) {
      this.form.markAllAsTouched();
      if (!this.selectedFile) this.errorMessage = 'Choose an image file to upload.';
      return;
    }
    const value = this.form.getRawValue();
    if (!value.image_type_id) {
      this.errorMessage = 'Choose an image category.';
      return;
    }

    this.uploading = true;
    this.galleryApi.uploadImage({
      image_type_id: value.image_type_id,
      image: this.selectedFile,
      alt_text: value.alt_text.trim(),
      caption: value.caption.trim(),
      sort_order: value.sort_order,
      is_active: value.is_active,
    }).subscribe({
      next: (response) => {
        this.successMessage = response.message;
        this.uploading = false;
        this.selectedFile = null;
        this.isUploadOpen = false;
        this.form.reset({ image_type_id: value.image_type_id, alt_text: '', caption: '', sort_order: 0, is_active: true });
        this.loadImages();
      },
      error: (error: unknown) => { this.errorMessage = apiErrorMessage(error); this.uploading = false; },
    });
  }

  deactivate(image: IGalleryImage): void {
    if (!window.confirm(`Deactivate this image${image.caption ? `: ${image.caption}` : ''}?`)) return;
    this.galleryApi.deactivateImage(image.id).subscribe({
      next: (response) => {
        this.successMessage = response.message;
        this.images = this.images.map((item) => item.id === image.id ? response.data : item);
      },
      error: (error: unknown) => this.errorMessage = apiErrorMessage(error),
    });
  }

  delete(image: IGalleryImage): void {
    if (!window.confirm('Delete this image and its uploaded file?')) return;
    this.galleryApi.deleteImage(image.id).subscribe({
      next: (response) => { this.successMessage = response.message; this.images = this.images.filter((item) => item.id !== image.id); },
      error: (error: unknown) => this.errorMessage = apiErrorMessage(error),
    });
  }

  changePage(delta: number): void {
    const page = (this.pagination?.current_page ?? 1) + delta;
    if (page >= 1 && page <= (this.pagination?.last_page ?? 1)) this.loadImages(page);
  }
}
