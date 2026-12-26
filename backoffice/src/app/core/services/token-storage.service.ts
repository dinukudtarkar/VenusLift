import { Injectable } from '@angular/core';
import { IUser } from '../models/api.models';

@Injectable({ providedIn: 'root' })
export class TokenStorageService {
  private readonly tokenKey = 'venuslift.access-token';
  private readonly userKey = 'venuslift.current-user';

  getToken(): string | null {
    return typeof localStorage === 'undefined' ? null : localStorage.getItem(this.tokenKey);
  }

  getUser(): IUser | null {
    if (typeof localStorage === 'undefined') return null;
    const value = localStorage.getItem(this.userKey);
    if (!value) return null;

    try {
      return JSON.parse(value) as IUser;
    } catch {
      localStorage.removeItem(this.userKey);
      return null;
    }
  }

  save(token: string, user: IUser): void {
    localStorage.setItem(this.tokenKey, token);
    localStorage.setItem(this.userKey, JSON.stringify(user));
  }

  clear(): void {
    localStorage.removeItem(this.tokenKey);
    localStorage.removeItem(this.userKey);
  }
}
