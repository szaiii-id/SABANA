/**
 * Single source of truth for authentication state stored in the browser.
 *
 * Two independent guards exist: citizens use `sabana_token`, admins use
 * `admin_token`. Never mix them or send a citizen token to an admin route.
 */

export const SESSION_KEYS = {
  citizenToken: 'sabana_token',
  citizenSessionExpired: 'session_expired',
  adminToken: 'admin_token',
  adminUser: 'admin_user',
  adminSessionExpired: 'admin_session_expired',
} as const;

export interface AdminSessionUser {
  id: string;
  name: string;
  role?: string;
  [key: string]: unknown;
}

function parseAdminUser(raw: string | null): AdminSessionUser | null {
  if (!raw) return null;

  try {
    const parsed: unknown = JSON.parse(raw);

    if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
      return parsed as AdminSessionUser;
    }
  } catch {
    // Corrupt session data is treated as no session.
  }

  return null;
}

export const session = {
  // Citizen
  getCitizenToken(): string | null {
    return localStorage.getItem(SESSION_KEYS.citizenToken);
  },
  setCitizenToken(token: string): void {
    localStorage.setItem(SESSION_KEYS.citizenToken, token);
  },
  clearCitizen(): void {
    localStorage.removeItem(SESSION_KEYS.citizenToken);
  },
  markCitizenSessionExpired(): void {
    localStorage.setItem(SESSION_KEYS.citizenSessionExpired, 'true');
  },
  hasCitizenSessionExpired(): boolean {
    return localStorage.getItem(SESSION_KEYS.citizenSessionExpired) !== null;
  },
  clearCitizenSessionExpired(): void {
    localStorage.removeItem(SESSION_KEYS.citizenSessionExpired);
  },
  isCitizenAuthenticated(): boolean {
    return this.getCitizenToken() !== null;
  },

  // Admin
  getAdminToken(): string | null {
    return localStorage.getItem(SESSION_KEYS.adminToken);
  },
  setAdminSession(token: string, user?: object | null): void {
    localStorage.setItem(SESSION_KEYS.adminToken, token);
    if (user) {
      localStorage.setItem(SESSION_KEYS.adminUser, JSON.stringify(user));
    } else {
      localStorage.removeItem(SESSION_KEYS.adminUser);
    }
  },
  getAdminUser(): AdminSessionUser | null {
    return parseAdminUser(localStorage.getItem(SESSION_KEYS.adminUser));
  },
  clearAdmin(): void {
    localStorage.removeItem(SESSION_KEYS.adminToken);
    localStorage.removeItem(SESSION_KEYS.adminUser);
    localStorage.removeItem(SESSION_KEYS.adminSessionExpired);
  },
  markAdminSessionExpired(): void {
    localStorage.setItem(SESSION_KEYS.adminSessionExpired, 'true');
  },
  isAdminAuthenticated(): boolean {
    return this.getAdminToken() !== null;
  },
  adminHasRole(...roles: string[]): boolean {
    const role = this.getAdminUser()?.role;
    return role !== undefined && roles.includes(role);
  },
} as const;
