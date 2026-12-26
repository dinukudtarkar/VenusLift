import { HttpErrorResponse } from '@angular/common/http';

export function apiErrorMessage(error: unknown, fallback = 'Something went wrong. Please try again.'): string {
  if (!(error instanceof HttpErrorResponse)) return fallback;

  const body = error.error as { message?: unknown; errors?: Record<string, unknown> } | null;
  if (typeof body?.message === 'string') return body.message;

  const firstError = Object.values(body?.errors ?? {})[0];
  if (Array.isArray(firstError) && typeof firstError[0] === 'string') return firstError[0];

  if (error.status === 0) return 'Could not reach the API. Make sure the Laravel server is running on port 8000.';
  return fallback;
}
