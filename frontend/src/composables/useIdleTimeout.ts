import { ref, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { session } from '../lib/session';

// ===== TYPES =====
interface IdleTimeoutOptions {
  timeoutMinutes?: number;
  enableWarning?: boolean;
  warningSeconds?: number;
  debug?: boolean;
}

// ===== COMPOSABLE =====
export function useIdleTimeout(
  onLogout?: () => Promise<void>,
  options: IdleTimeoutOptions = {}
) {
  const {
    timeoutMinutes = 30,
    enableWarning = false,
    warningSeconds = 60,
    debug = false,
  } = options;

  const router = useRouter();
  const isWarning = ref(false);
  const remainingSeconds = ref(warningSeconds);

  let timeoutId: ReturnType<typeof setTimeout>;
  let warningIntervalId: ReturnType<typeof setInterval>;
  let warningTimeoutId: ReturnType<typeof setTimeout>;
  let isLoggingOut = false;

  const timeoutMs = timeoutMinutes * 60 * 1000;
  const warningMs = (timeoutMinutes * 60 - warningSeconds) * 1000;

  // ===== AUTO LOGOUT =====
  const triggerAutoLogout = async (): Promise<void> => {
    // The warning countdown and its fallback timeout can fire together.
    // Only run the logout flow once.
    if (isLoggingOut) return;
    isLoggingOut = true;

    clearTimeout(timeoutId);
    clearInterval(warningIntervalId);
    clearTimeout(warningTimeoutId);
    isWarning.value = false;

    if (debug) console.log('[IdleTimeout] Auto-logout triggered');

    session.markCitizenSessionExpired();
    session.clearCitizen();

    try {
      if (onLogout) {
        await onLogout();
      }
    } catch (error) {
      // Logout callback failure must not prevent the redirect.
      if (debug) console.error('[IdleTimeout] Logout callback failed:', error);
    } finally {
      await router.push({ name: 'login' });
    }
  };

  // ===== WARNING =====
  const startWarning = (): void => {
    if (isLoggingOut) return;

    if (!enableWarning) {
      triggerAutoLogout();
      return;
    }

    if (debug) console.log('[IdleTimeout] Warning started');

    isWarning.value = true;
    remainingSeconds.value = warningSeconds;

    warningIntervalId = setInterval(() => {
      remainingSeconds.value--;

      if (remainingSeconds.value <= 0) {
        clearInterval(warningIntervalId);
        isWarning.value = false;
        triggerAutoLogout();
      }
    }, 1000);

    warningTimeoutId = setTimeout(() => {
      triggerAutoLogout();
    }, warningSeconds * 1000);
  };

  // ===== RESET =====
  const resetTimer = (): void => {
    if (isLoggingOut) return;

    clearTimeout(timeoutId);

    if (enableWarning) {
      isWarning.value = false;
      remainingSeconds.value = warningSeconds;
      clearInterval(warningIntervalId);
      clearTimeout(warningTimeoutId);
    }

    if (enableWarning) {
      timeoutId = setTimeout(startWarning, warningMs);
    } else {
      timeoutId = setTimeout(triggerAutoLogout, timeoutMs);
    }
  };

  // ===== LISTENERS =====
  const setupListeners = (): void => {
    const events = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'];
    events.forEach(event => window.addEventListener(event, resetTimer));
    resetTimer();
  };

  const cleanupListeners = (): void => {
    const events = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'];
    events.forEach(event => window.removeEventListener(event, resetTimer));
    clearTimeout(timeoutId);
    clearInterval(warningIntervalId);
    clearTimeout(warningTimeoutId);
  };

  // ===== LIFECYCLE =====
  onMounted(() => setupListeners());
  onUnmounted(() => cleanupListeners());

  return {
    isWarning,
    remainingSeconds,
  };
}