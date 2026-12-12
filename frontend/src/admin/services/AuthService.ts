import { adminAuthEndpoint } from '../api/authApi';
import type { LoginPayload } from '../types/auth';

const AuthService = {
  async loginAdmin(payload: LoginPayload) {
    const response = await adminAuthEndpoint.login(payload);
    return response.data;
  },

  async logoutAdmin() {
    const response = await adminAuthEndpoint.logout();
    return response.data;
  },

  async refreshSession() {
    const response = await adminAuthEndpoint.ping();
    return response.data;
  },

  async verifyMfa(challengeToken: string, code: string) {
    const response = await adminAuthEndpoint.verifyMfa(challengeToken, code);
    return response.data;
  },

  async startMfaEnrollment(challengeToken?: string | null) {
    const response = await adminAuthEndpoint.startMfaEnrollment(challengeToken);
    return response.data;
  },

  async confirmMfaEnrollment(challengeToken: string | null, code: string) {
    const response = await adminAuthEndpoint.confirmMfaEnrollment(challengeToken, code);
    return response.data;
  },

  async mfaStatus() {
    const response = await adminAuthEndpoint.mfaStatus();
    return response.data;
  },

  async disableMfa(password: string, code: string) {
    const response = await adminAuthEndpoint.disableMfa(password, code);
    return response.data;
  },
};

export default AuthService;