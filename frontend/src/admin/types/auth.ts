export interface AdminUser {
  id: string;
  nip: string;
  name: string;
  role: 'super_admin' | 'regency_admin' | 'district_admin' | 'village_officer';
  is_active: boolean;
  mfa_enrolled?: boolean;
  last_login_at: string | null;
  created_at: string;
  region?: {
    regency: string | null;
    district: string | null;
    village: string | null;
  };
}

export interface LoginPayload {
  nip: string;
  password: string;
}

export interface LoginResponseData {
  admin: AdminUser;
  /** Full admin token — present only when the login is complete. */
  token?: string | null;
  /** Short-lived MFA challenge token (never persisted to localStorage). */
  challenge_token?: string;
  mfa_required?: boolean;
  mfa_enrollment_required?: boolean;
  mfa_enrolled?: boolean;
  recovery_codes?: string[];
}

export interface LoginResponse {
  status: string;
  message: string;
  data: LoginResponseData;
  token?: string;
  admin?: AdminUser;
}