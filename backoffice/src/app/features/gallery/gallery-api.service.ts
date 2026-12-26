import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { IAPIResponse } from '../../core/models/api-response.model';
import { IGalleryCategory, IGalleryImage } from '../../core/models/api.models';
import { ApiService } from '../../core/services/api.service';

export interface IGalleryImagePayload {
  image_type_id: number;
  image: File;
  alt_text?: string;
  caption?: string;
  sort_order?: number;
  is_active?: boolean;
}

@Injectable({ providedIn: 'root' })
export class GalleryApiService {
  private readonly api = inject(ApiService);

  categories(): Observable<IAPIResponse<IGalleryCategory[]>> {
    return this.api.get<IGalleryCategory[]>('gallery/image-types');
  }

  category(id: number): Observable<IAPIResponse<IGalleryCategory>> {
    return this.api.get<IGalleryCategory>(`gallery/image-types/${id}`);
  }

  createCategory(payload: Pick<IGalleryCategory, 'name' | 'description'> & { slug?: string }): Observable<IAPIResponse<IGalleryCategory>> {
    return this.api.post<IGalleryCategory>('gallery/image-types', payload);
  }

  updateCategory(id: number, payload: Partial<Pick<IGalleryCategory, 'name' | 'slug' | 'description'>>): Observable<IAPIResponse<IGalleryCategory>> {
    return this.api.patch<IGalleryCategory>(`gallery/image-types/${id}`, payload);
  }

  deleteCategory(id: number): Observable<IAPIResponse<null>> {
    return this.api.delete<null>(`gallery/image-types/${id}`);
  }

  images(page = 1, perPage = 24, categoryId?: number): Observable<IAPIResponse<IGalleryImage[]>> {
    const query: Record<string, number> = { page, per_page: perPage };
    if (categoryId) query['image_type_id'] = categoryId;
    return this.api.get<IGalleryImage[]>('gallery/images', query);
  }

  uploadImage(payload: IGalleryImagePayload): Observable<IAPIResponse<IGalleryImage>> {
    const form = new FormData();
    form.append('image_type_id', String(payload.image_type_id));
    form.append('image', payload.image);
    if (payload.alt_text) form.append('alt_text', payload.alt_text);
    if (payload.caption) form.append('caption', payload.caption);
    if (payload.sort_order !== undefined) form.append('sort_order', String(payload.sort_order));
    form.append('is_active', String(payload.is_active ?? true));
    return this.api.upload<IGalleryImage>('gallery/images', form);
  }

  deactivateImage(id: number): Observable<IAPIResponse<IGalleryImage>> {
    return this.api.patch<IGalleryImage>(`gallery/images/${id}/deactivate`);
  }

  deleteImage(id: number): Observable<IAPIResponse<null>> {
    return this.api.delete<null>(`gallery/images/${id}`);
  }
}
