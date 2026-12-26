import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { IAPIResponse } from '../../core/models/api-response.model';
import { IUser, IUserLoginSession, IUserPayload } from '../../core/models/api.models';
import { ApiService } from '../../core/services/api.service';

@Injectable({ providedIn: 'root' })
export class UsersApiService {
  private readonly api = inject(ApiService);

  list(page = 1, perPage = 15): Observable<IAPIResponse<IUser[]>> {
    return this.api.get<IUser[]>('users', { page, per_page: perPage });
  }

  get(id: number): Observable<IAPIResponse<IUser>> {
    return this.api.get<IUser>(`users/${id}`);
  }

  create(payload: IUserPayload & { password: string }): Observable<IAPIResponse<IUser>> {
    return this.api.post<IUser>('users', payload);
  }

  update(id: number, payload: Partial<IUserPayload>): Observable<IAPIResponse<IUser>> {
    return this.api.patch<IUser>(`users/${id}`, payload);
  }

  delete(id: number): Observable<IAPIResponse<null>> {
    return this.api.delete<null>(`users/${id}`);
  }

  loginHistory(id: number): Observable<IAPIResponse<IUserLoginSession[]>> {
    return this.api.get<IUserLoginSession[]>(`users/${id}/login-history`);
  }
}
