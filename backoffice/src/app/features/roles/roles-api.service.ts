import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { IAPIResponse } from '../../core/models/api-response.model';
import { IRole } from '../../core/models/api.models';
import { ApiService } from '../../core/services/api.service';

@Injectable({ providedIn: 'root' })
export class RolesApiService {
  private readonly api = inject(ApiService);

  list(): Observable<IAPIResponse<IRole[]>> {
    return this.api.get<IRole[]>('roles');
  }

  get(id: number): Observable<IAPIResponse<IRole>> {
    return this.api.get<IRole>(`roles/${id}`);
  }
}
