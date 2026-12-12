import { ref, onUnmounted } from 'vue';
import AuthService from '../services/AuthService';
import { primeCsrfCookie, session } from '../../lib/session';
import type { LoginPayload, LoginResponse } from '../types/auth';

interface ApiError {
  response?: {
    status: number;
    headers?: Record<string, string>;
    data?: {
      message?: string;
      errors?: Record<string, string[]>;
    };
  };
  message?: string;
}

export function useAuth() {
  const isSubmitting = ref(false);
  const authError = ref('');
  const isRateLimited = ref(false);
  const retryAfter = ref(0);
  let countdownTimer: ReturnType<typeof setInterval> | null = null;
  let refreshTimer: ReturnType<typeof setInterval> | null = null;

  // MFA challenge token lives only in memory for the login handshake —
  // never in localStorage, so it cannot unlock the admin area by itself.
  let challengeToken: string | null = null;

  const applyFullSession = (token: string, admin: LoginResponse['data']['admin'] | null) => {
    session.setAdminSession(token, admin || session.getAdminUser());
    startSessionRefresh();
  };

  const extractError = (error: unknown): { success: false } => {
    const err = error as ApiError;

    if (err.response?.status === 429) {
      const retryAfterHeader = err.response.headers?.['retry-after'];
      const seconds = retryAfterHeader ? parseInt(retryAfterHeader) : 300;
      startRateLimit(seconds);
      return { success: false };
    }

    const fieldError = err.response?.data?.errors
      ? Object.values(err.response.data.errors).flat()[0]
      : undefined;
    authError.value = fieldError || err.response?.data?.message || err.message || 'Gagal terhubung ke server SABANA Center.';
    return { success: false };
  };

  const submitLogin = async (payload: LoginPayload) => {
    isSubmitting.value = true;
    authError.value = '';

    try {
      // Awaited: fast form fills must not race the CSRF-cookie priming.
      if (import.meta.env.VITE_API_URL) {
        await primeCsrfCookie(new URL(import.meta.env.VITE_API_URL).origin).catch(() => undefined);
      }

      const response: LoginResponse = await AuthService.loginAdmin(payload);
      const data = response.data || response;
      const token = data?.token || response.token || '';
      const admin = data?.admin || response.admin || null;

      if (!token && data?.challenge_token) {
        challengeToken = data.challenge_token;
        return {
          success: true,
          next: (data.mfa_enrollment_required ? 'enroll' : 'mfa') as 'enroll' | 'mfa',
        };
      }

      if (!token || !admin) {
        throw new Error('Format data dari server tidak sesuai.');
      }

      applyFullSession(token, admin);

      return { success: true, next: 'dashboard' as const };
    } catch (error: unknown) {
      return extractError(error);
    } finally {
      isSubmitting.value = false;
    }
  };

  const cancelMfaChallenge = () => {
    challengeToken = null;
    authError.value = '';
  };

  const verifyMfaCode = async (code: string) => {
    if (!challengeToken) {
      authError.value = 'Sesi verifikasi berakhir. Silakan masuk kembali.';
      return { success: false };
    }

    isSubmitting.value = true;
    authError.value = '';

    try {
      const data = await AuthService.verifyMfa(challengeToken, code);
      const payload = data?.data || data;
      challengeToken = null;
      applyFullSession(payload.token, payload.admin || null);
      return { success: true };
    } catch (error: unknown) {
      return extractError(error);
    } finally {
      isSubmitting.value = false;
    }
  };

  const startMfaEnrollment = async () => {
    try {
      const data = await AuthService.startMfaEnrollment(challengeToken);
      const payload = data?.data || data;
      return { success: true, secret: payload.secret as string, uri: payload.uri as string };
    } catch (error: unknown) {
      extractError(error);
      return { success: false, secret: '', uri: '' };
    }
  };

  const confirmMfaEnrollment = async (code: string) => {
    if (!challengeToken && !session.getAdminToken()) {
      authError.value = 'Sesi pendaftaran berakhir. Silakan masuk kembali.';
      return { success: false, recoveryCodes: [] as string[] };
    }

    isSubmitting.value = true;
    authError.value = '';

    try {
      const data = await AuthService.confirmMfaEnrollment(challengeToken, code);
      const payload = data?.data || data;
      const recoveryCodes = (payload.recovery_codes || []) as string[];

      if (payload.token) {
        challengeToken = null;
        applyFullSession(payload.token, payload.admin || null);
      }

      return { success: true, recoveryCodes };
    } catch (error: unknown) {
      const result = extractError(error);
      return { ...result, recoveryCodes: [] as string[] };
    } finally {
      isSubmitting.value = false;
    }
  };

  const startSessionRefresh = () => {
    if (refreshTimer) clearInterval(refreshTimer);

    refreshTimer = setInterval(async () => {
      const token = session.getAdminToken();
      if (!token) {
        clearSessionRefresh();
        return;
      }

      try {
        await AuthService.refreshSession();
      } catch (error: unknown) {
        const err = error as ApiError;

        if (err.response?.status === 401) {
          session.markAdminSessionExpired();
          handleLogout();
        }
      }
    }, 30 * 60 * 1000);
  };

  const startRateLimit = (seconds: number) => {
    isRateLimited.value = true;
    retryAfter.value = seconds;
    
    if (countdownTimer) clearInterval(countdownTimer);
    
    countdownTimer = setInterval(() => {
      retryAfter.value--;
      
      if (retryAfter.value <= 0) {
        clearCountdown();
        isRateLimited.value = false;
        authError.value = '';
      } else {
        const minutes = Math.ceil(retryAfter.value / 60);
        authError.value = `Terlalu banyak percobaan. Silakan coba lagi dalam ${minutes} menit.`;
      }
    }, 1000);
  };

  const clearCountdown = () => {
    if (countdownTimer) {
      clearInterval(countdownTimer);
      countdownTimer = null;
    }
  };

  const clearSessionRefresh = () => {
    if (refreshTimer) {
      clearInterval(refreshTimer);
      refreshTimer = null;
    }
  };

  const handleLogout = async () => {
    isSubmitting.value = true;
    try {
      await AuthService.logoutAdmin();
    } catch (error: unknown) {
      console.error('API logout error, clearing local session anyway.');
    } finally {
      session.clearAdmin();
      
      clearCountdown();
      clearSessionRefresh();
      
      isSubmitting.value = false;
      const adminPrefix = import.meta.env.VITE_ADMIN_PORTAL_PREFIX || 'sabana-center-63';
      window.location.href = `/${adminPrefix}/login`;
    }
  };

  onUnmounted(() => {
    clearCountdown();
    clearSessionRefresh();
  });

  return {
    isSubmitting,
    authError,
    isRateLimited,
    retryAfter,
    submitLogin,
    verifyMfaCode,
    startMfaEnrollment,
    confirmMfaEnrollment,
    cancelMfaChallenge,
    handleLogout
  };
}