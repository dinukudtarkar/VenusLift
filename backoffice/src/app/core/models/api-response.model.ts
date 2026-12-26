export interface IAPIResponse<T> {
  success: boolean;
  message: string;
  data: T;
  meta?: {
    pagination?: IPagination;
    [key: string]: unknown;
  };
  errors?: Record<string, string[]>;
}

export interface IPagination {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}
