import adminApi from './axios';
import type { LoginPayload, LoginResponse } from '../types/auth';

export const adminAuthEndpoint = {
  login: (data: LoginPayload) => adminApi.post<LoginResponse>('gate/verify-nip', data),
  logout: () => adminApi.post('auth/logout'),
  ping: () => adminApi.get('profile'),
  // MFA gate calls authenticate with the in-memory challenge token; the
  // adminApi interceptor adds the stored admin token when one exists
  // (profile enrollment), which the backend also accepts.
  verifyMfa: (challengeToken: string, code: string) =>
    adminApi.post('gate/mfa/verify', { code }, { headers: { Authorization: `Bearer ${challengeToken}` } }),
  startMfaEnrollment: (challengeToken?: string | null) =>
    adminApi.post('gate/mfa/enroll/start', {}, challengeToken ? { headers: { Authorization: `Bearer ${challengeToken}` } } : undefined),
  confirmMfaEnrollment: (challengeToken: string | null, code: string) =>
    adminApi.post('gate/mfa/enroll/confirm', { code }, challengeToken ? { headers: { Authorization: `Bearer ${challengeToken}` } } : undefined),
  mfaStatus: () => adminApi.get('profile/mfa'),
  disableMfa: (password: string, code: string) => adminApi.post('profile/mfa/disable', { password, code }),
};