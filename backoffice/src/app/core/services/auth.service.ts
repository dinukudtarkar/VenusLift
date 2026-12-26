import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, finalize, map, of, tap } from 'rxjs';
import { IAPIResponse } from '../models/api-response.model';
import { ILoginPayload, ILoginResult, IRegisterPayload, IUser, IUserLoginSession } from '../models/api.models';
import { ApiService } from './api.service';
import { TokenStorageService } from './token-storage.service';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly api = inject(ApiService);
  private readonly tokenStorage = inject(TokenStorageService);
  readonly user = signal<IUser | null>(this.tokenStorage.getUser());

  get isAuthenticated(): boolean {
    return this.tokenStorage.getToken() !== null;
  }

  login(payload: ILoginPayload): Observable<IAPIResponse<ILoginResult>> {
    return this.api.post<ILoginResult>('auth/login', payload).pipe(
      tap((response) => this.persistLogin(response.data)),
    );
  }

  register(payload: IRegisterPayload): Observable<IAPIResponse<ILoginResult>> {
    return this.api.post<ILoginResult>('auth/register', payload).pipe(
      tap((response) => this.persistLogin(response.data)),
    );
  }

  me(): Observable<IAPIResponse<IUser>> {
    return this.api.get<IUser>('auth/me').pipe(
      tap((response) => {
        this.user.set(response.data);
        const token = this.tokenStorage.getToken();
        if (token) this.tokenStorage.save(token, response.data);
      }),
    );
  }

  sessions(): Observable<IAPIResponse<IUserLoginSession[]>> {
    return this.api.get<IUserLoginSession[]>('auth/sessions');
  }

  logout(): Observable<void> {
    const request = this.isAuthenticated
      ? this.api.post<null>('auth/logout', {}).pipe(map(() => undefined), catchError(() => of(undefined)))
      : of(undefined);

    return request.pipe(finalize(() => {
      this.tokenStorage.clear();
      this.user.set(null);
    }));
  }

  private persistLogin(result: ILoginResult): void {
    this.tokenStorage.save(result.access_token, result.user);
    this.user.set(result.user);
  }
}
