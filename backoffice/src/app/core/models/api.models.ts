export interface IRole {
  id: number;
  name: string;
  slug: string;
  description: string | null;
}

export interface IUser {
  id: number;
  name: string;
  email: string;
  role: IRole | null;
  last_login_at: string | null;
  last_logout_at: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface IUserPayload {
  name: string;
  email: string;
  password?: string;
  role_id: number | null;
}

export interface IGalleryCategory {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  images_count?: number;
  images?: IGalleryImage[];
  created_at: string | null;
}

export interface IGalleryImage {
  id: number;
  image_type?: IGalleryCategory;
  path: string;
  url: string;
  alt_text: string | null;
  caption: string | null;
  sort_order: number;
  is_active: boolean;
  created_at: string | null;
}

export interface ILoginPayload {
  email: string;
  password: string;
  device_name: string;
}

export interface IRegisterPayload {
  name: string;
  email: string;
  password: string;
  device_name: string;
}

export interface ILoginResult {
  access_token: string;
  token_type: 'Bearer';
  expires_at: string;
  user: IUser;
}

export interface IUserLoginSession {
  id: number;
  device_name: string;
  ip_address: string | null;
  user_agent: string | null;
  logged_in_at: string;
  logged_out_at: string | null;
}
