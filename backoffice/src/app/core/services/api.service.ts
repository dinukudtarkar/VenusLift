import { HttpClient, HttpHeaders, HttpParams } from '@angular/common/http';
import { Injectable, NgZone, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { IAPIResponse } from '../models/api-response.model';
import { TokenStorageService } from './token-storage.service';

@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);
  private readonly tokenStorage = inject(TokenStorageService);
  private readonly zone = inject(NgZone);
  private readonly baseUrl = '/api/v1';

  get<T>(path: string, query?: Record<string, string | number | boolean>): Observable<IAPIResponse<T>> {
    let params = new HttpParams();
    for (const [key, value] of Object.entries(query ?? {})) {
      params = params.set(key, String(value));
    }

    return this.inAngularZone(this.http.get<IAPIResponse<T>>(this.url(path), { headers: this.headers(), params }));
  }

  post<T>(path: string, body: unknown): Observable<IAPIResponse<T>> {
    return this.inAngularZone(this.http.post<IAPIResponse<T>>(this.url(path), body, { headers: this.headers() }));
  }

  upload<T>(path: string, body: FormData): Observable<IAPIResponse<T>> {
    return this.inAngularZone(this.http.post<IAPIResponse<T>>(this.url(path), body, { headers: this.headers() }));
  }

  patch<T>(path: string, body: unknown = {}): Observable<IAPIResponse<T>> {
    return this.inAngularZone(this.http.patch<IAPIResponse<T>>(this.url(path), body, { headers: this.headers() }));
  }

  put<T>(path: string, body: unknown): Observable<IAPIResponse<T>> {
    return this.inAngularZone(this.http.put<IAPIResponse<T>>(this.url(path), body, { headers: this.headers() }));
  }

  delete<T>(path: string): Observable<IAPIResponse<T>> {
    return this.inAngularZone(this.http.delete<IAPIResponse<T>>(this.url(path), { headers: this.headers() }));
  }

  private inAngularZone<T>(request: Observable<T>): Observable<T> {
    return new Observable<T>((subscriber) => request.subscribe({
      next: (value) => this.zone.run(() => subscriber.next(value)),
      error: (error: unknown) => this.zone.run(() => subscriber.error(error)),
      complete: () => this.zone.run(() => subscriber.complete()),
    }));
  }

  private url(path: string): string {
    return `${this.baseUrl}/${path.replace(/^\/+/, '')}`;
  }

  private headers(): HttpHeaders {
    const token = this.tokenStorage.getToken();
    return token ? new HttpHeaders({ Authorization: `Bearer ${token}`, Accept: 'application/json' }) : new HttpHeaders({ Accept: 'application/json' });
  }
}
