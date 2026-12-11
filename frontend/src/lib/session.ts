/**
 * Single source of truth for authentication state in the browser.
 *
 * Sessions are HttpOnly cookies (Sanctum stateful): JavaScript never sees
 * a bearer token, so XSS cannot exfiltrate credentials. localStorage only
 * keeps non-sensitive presence flags for synchronous route guards; the
 * backend cookie remains authoritative (401 clears the flag).
 *
 * Legacy `sabana_token`/`admin_token` keys are removed on clear.
 */

export const SESSION_KEYS = {
  citizenSession: 'sabana_session',
  citizenToken: 'sabana_token',
  citizenSessionExpired: 'session_expired',
  adminSession: 'admin_session',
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

/**
 * Fetch the Sanctum CSRF cookie so axios can attach X-XSRF-TOKEN to the
 * login POST (and subsequent mutations) from the SPA origin.
 */
export async function primeCsrfCookie(apiOrigin: string): Promise<void> {
  await fetch(`${apiOrigin}/sanctum/csrf-cookie`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
    // Never let priming hang a login: proceed and let the API answer.
    signal: AbortSignal.timeout(3_000),
  });
}

export const session = {
  // Citizen
  /** Presence marker for the HttpOnly citizen session cookie. */
  getCitizenToken(): string | null {
    return localStorage.getItem(SESSION_KEYS.citizenSession);
  },
  setCitizenToken(_token?: string | null): void {
    localStorage.setItem(SESSION_KEYS.citizenSession, '1');
    localStorage.removeItem(SESSION_KEYS.citizenToken);
  },
  clearCitizen(): void {
    localStorage.removeItem(SESSION_KEYS.citizenSession);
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
  /** Presence marker for the HttpOnly admin session cookie. */
  getAdminToken(): string | null {
    return localStorage.getItem(SESSION_KEYS.adminSession);
  },
  setAdminSession(_token: string | null | undefined, user?: object | null): void {
    localStorage.setItem(SESSION_KEYS.adminSession, '1');
    localStorage.removeItem(SESSION_KEYS.adminToken);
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
    localStorage.removeItem(SESSION_KEYS.adminSession);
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
