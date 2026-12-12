// src/composables/__test__/useIdleTimeout.spec.ts
import { describe, it, expect, vi, beforeEach, afterEach, type Mock } from 'vitest';
import { createApp, type App } from 'vue';
import { useRouter } from 'vue-router';
import { useIdleTimeout } from '../useIdleTimeout';

// ============================================================
// MOCKS
// ============================================================
vi.mock('vue-router', () => ({
  useRouter: vi.fn(),
}));

// ============================================================
// HELPER: Jalankan composable dalam Vue app context
// ============================================================
const mountedApps: App[] = [];

function withSetup(composable: () => ReturnType<typeof useIdleTimeout>) {
  let result!: ReturnType<typeof useIdleTimeout>;
  const app = createApp({
    setup() {
      result = composable();
      return () => {};
    },
  });
  app.mount(document.createElement('div'));
  mountedApps.push(app);
  return { result, app };
}

// ============================================================
// TEST SUITE
// ============================================================
describe('useIdleTimeout - Professional QA Test Suite', () => {
  let onLogoutMock: Mock<() => Promise<void>>;
  let pushMock: Mock<(route: unknown) => Promise<void>>;
  let storageMock: Record<string, string>;

  beforeEach(() => {
    vi.useFakeTimers();

    storageMock = {};
    vi.stubGlobal('localStorage', {
      setItem: vi.fn((key: string, val: string) => {
        storageMock[key] = val;
      }),
      getItem: vi.fn((key: string) => storageMock[key] || null),
      removeItem: vi.fn((key: string) => {
        delete storageMock[key];
      }),
      clear: vi.fn(() => {
        storageMock = {};
      }),
    });

    pushMock = vi.fn<(route: unknown) => Promise<void>>().mockResolvedValue(undefined);
    (useRouter as any).mockReturnValue({ push: pushMock });

    onLogoutMock = vi.fn<() => Promise<void>>().mockResolvedValue(undefined);
  });

  afterEach(() => {
    mountedApps.splice(0).forEach((app) => app.unmount());
    vi.clearAllMocks();
    vi.useRealTimers();
    vi.unstubAllGlobals();
  });

  // ============================================================
  // INISIALISASI
  // ============================================================
  describe('Inisialisasi', () => {
    it('[INIT-01] Timer dimulai saat composable dipanggil', () => {
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

      expect(onLogoutMock).not.toHaveBeenCalled();
      expect(pushMock).not.toHaveBeenCalled();
    });

    it('[INIT-02] Cleanup saat unmount', async () => {
      const { app } = withSetup(() =>
        useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 })
      );

      app.unmount();

      await vi.advanceTimersByTimeAsync(120000);
      expect(onLogoutMock).not.toHaveBeenCalled();
      expect(pushMock).not.toHaveBeenCalled();
    });

    it('[INIT-03] Mengembalikan state warning dengan nilai awal', () => {
      const { result } = withSetup(() =>
        useIdleTimeout(onLogoutMock, {
          timeoutMinutes: 1,
          enableWarning: true,
          warningSeconds: 30,
        })
      );

      expect(result.isWarning.value).toBe(false);
      expect(result.remainingSeconds.value).toBe(30);
    });
  });

  // ============================================================
  // TIMEOUT BEHAVIOR
  // ============================================================
  describe('Timeout Behavior', () => {
    it('[TIMEOUT-01] Memicu logout setelah waktu idle habis', async () => {
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

      await vi.advanceTimersByTimeAsync(59999);
      expect(onLogoutMock).not.toHaveBeenCalled();

      await vi.advanceTimersByTimeAsync(1);
      expect(onLogoutMock).toHaveBeenCalledTimes(1);
    });

    it('[TIMEOUT-02] Default timeout 30 menit', async () => {
      withSetup(() => useIdleTimeout(onLogoutMock));

      await vi.advanceTimersByTimeAsync(1799000);
      expect(onLogoutMock).not.toHaveBeenCalled();

      await vi.advanceTimersByTimeAsync(1000);
      expect(onLogoutMock).toHaveBeenCalledTimes(1);
    });

    it('[TIMEOUT-03] Custom timeout 5 menit', async () => {
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 5 }));

      await vi.advanceTimersByTimeAsync(240000);
      expect(onLogoutMock).not.toHaveBeenCalled();

      await vi.advanceTimersByTimeAsync(60000);
      expect(onLogoutMock).toHaveBeenCalledTimes(1);
    });

    it('[TIMEOUT-04] Tetap redirect walau callback logout tidak diberikan', async () => {
      withSetup(() => useIdleTimeout(undefined, { timeoutMinutes: 1 }));

      await vi.advanceTimersByTimeAsync(60000);

      expect(pushMock).toHaveBeenCalledWith({ name: 'login' });
    });
  });

  // ============================================================
  // RESET TIMER (AKTIVITAS USER)
  // ============================================================
  describe('Reset Timer - User Activity', () => {
    const events = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'];

    events.forEach((event) => {
      it(`[RESET-01] Event "${event}" mereset timer`, async () => {
        withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

        await vi.advanceTimersByTimeAsync(40000);
        window.dispatchEvent(new Event(event));

        await vi.advanceTimersByTimeAsync(40000);
        expect(onLogoutMock).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(20000);
        expect(onLogoutMock).toHaveBeenCalledTimes(1);
      });
    });

    it('[RESET-02] Multiple aktivitas mereset timer berulang kali', async () => {
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

      for (let i = 0; i < 5; i++) {
        await vi.advanceTimersByTimeAsync(30000);
        window.dispatchEvent(new Event('mousemove'));
      }

      expect(onLogoutMock).not.toHaveBeenCalled();

      await vi.advanceTimersByTimeAsync(60000);
      expect(onLogoutMock).toHaveBeenCalledTimes(1);
    });

    it('[RESET-03] Aktivitas saat warning membatalkan countdown', async () => {
      const { result } = withSetup(() =>
        useIdleTimeout(onLogoutMock, {
          timeoutMinutes: 1,
          enableWarning: true,
          warningSeconds: 10,
        })
      );

      await vi.advanceTimersByTimeAsync(50000);
      expect(result.isWarning.value).toBe(true);

      window.dispatchEvent(new Event('mousemove'));
      expect(result.isWarning.value).toBe(false);
      expect(result.remainingSeconds.value).toBe(10);

      await vi.advanceTimersByTimeAsync(10000);
      expect(onLogoutMock).not.toHaveBeenCalled();

      await vi.advanceTimersByTimeAsync(50000);
      expect(onLogoutMock).toHaveBeenCalledTimes(1);
    });
  });

  // ============================================================
  // LOGOUT PROCESS
  // ============================================================
  describe('Logout Process', () => {
    it('[LOGOUT-01] Menandai sesi kedaluwarsa dan menghapus token', async () => {
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

      await vi.advanceTimersByTimeAsync(60000);

      expect(localStorage.setItem).toHaveBeenCalledWith('session_expired', 'true');
      expect(localStorage.removeItem).toHaveBeenCalledWith('sabana_token');
      expect(onLogoutMock).toHaveBeenCalledTimes(1);
    });

    it('[LOGOUT-02] Redirect ke login setelah logout', async () => {
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

      await vi.advanceTimersByTimeAsync(60000);

      expect(pushMock).toHaveBeenCalledTimes(1);
      expect(pushMock).toHaveBeenCalledWith({ name: 'login' });
    });

    it('[LOGOUT-03] Callback logout dipanggil sebelum redirect', async () => {
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

      await vi.advanceTimersByTimeAsync(60000);

      expect(onLogoutMock).toHaveBeenCalledTimes(1);
      expect(pushMock).toHaveBeenCalledTimes(1);
      expect(onLogoutMock.mock.invocationCallOrder[0]).toBeLessThan(
        pushMock.mock.invocationCallOrder[0]
      );
    });

    it('[LOGOUT-04] Redirect tetap terjadi jika callback logout gagal', async () => {
      onLogoutMock.mockRejectedValueOnce(new Error('API logout gagal'));
      withSetup(() => useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 }));

      await vi.advanceTimersByTimeAsync(60000);

      expect(onLogoutMock).toHaveBeenCalledTimes(1);
      expect(pushMock).toHaveBeenCalledWith({ name: 'login' });
    });
  });

  // ============================================================
  // WARNING
  // ============================================================
  describe('Warning Countdown', () => {
    it('[WARN-01] Warning tidak muncul jika enableWarning false', async () => {
      const { result } = withSetup(() =>
        useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 })
      );

      await vi.advanceTimersByTimeAsync(59000);

      expect(result.isWarning.value).toBe(false);
      expect(onLogoutMock).not.toHaveBeenCalled();
    });

    it('[WARN-02] Warning muncul dan countdown berjalan', async () => {
      const { result } = withSetup(() =>
        useIdleTimeout(onLogoutMock, {
          timeoutMinutes: 1,
          enableWarning: true,
          warningSeconds: 10,
        })
      );

      await vi.advanceTimersByTimeAsync(50000);
      expect(result.isWarning.value).toBe(true);
      expect(result.remainingSeconds.value).toBe(10);

      await vi.advanceTimersByTimeAsync(1000);
      expect(result.remainingSeconds.value).toBe(9);

      await vi.advanceTimersByTimeAsync(9000);
      expect(result.isWarning.value).toBe(false);
      expect(onLogoutMock).toHaveBeenCalledTimes(1);
      expect(pushMock).toHaveBeenCalledWith({ name: 'login' });
    });

    it('[WARN-03] warningSeconds custom menentukan awal countdown', async () => {
      const { result } = withSetup(() =>
        useIdleTimeout(onLogoutMock, {
          timeoutMinutes: 1,
          enableWarning: true,
          warningSeconds: 15,
        })
      );

      await vi.advanceTimersByTimeAsync(45000);
      expect(result.isWarning.value).toBe(true);
      expect(result.remainingSeconds.value).toBe(15);
    });

    it('[WARN-04] Logout hanya dipanggil sekali saat countdown habis', async () => {
      withSetup(() =>
        useIdleTimeout(onLogoutMock, {
          timeoutMinutes: 1,
          enableWarning: true,
          warningSeconds: 10,
        })
      );

      await vi.advanceTimersByTimeAsync(60000);

      expect(onLogoutMock).toHaveBeenCalledTimes(1);
      expect(pushMock).toHaveBeenCalledTimes(1);
    });
  });

  // ============================================================
  // CLEANUP
  // ============================================================
  describe('Cleanup', () => {
    it('[CLEAN-01] Timer dibersihkan saat unmount', async () => {
      const { app } = withSetup(() =>
        useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 })
      );

      app.unmount();

      await vi.advanceTimersByTimeAsync(600000);
      expect(onLogoutMock).not.toHaveBeenCalled();
      expect(pushMock).not.toHaveBeenCalled();
    });

    it('[CLEAN-02] Event listener dibersihkan saat unmount', async () => {
      const { app } = withSetup(() =>
        useIdleTimeout(onLogoutMock, { timeoutMinutes: 1 })
      );

      app.unmount();

      window.dispatchEvent(new Event('mousemove'));
      await vi.advanceTimersByTimeAsync(120000);

      expect(onLogoutMock).not.toHaveBeenCalled();
    });

    it('[CLEAN-03] Warning interval dibersihkan saat unmount', async () => {
      const { app } = withSetup(() =>
        useIdleTimeout(onLogoutMock, {
          timeoutMinutes: 1,
          enableWarning: true,
          warningSeconds: 10,
        })
      );

      await vi.advanceTimersByTimeAsync(50000);
      app.unmount();

      await vi.advanceTimersByTimeAsync(60000);
      expect(onLogoutMock).not.toHaveBeenCalled();
      expect(pushMock).not.toHaveBeenCalled();
    });
  });
});
