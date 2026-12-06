import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { ref } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import History from '../History.vue';
import { useAssistance } from '../../../composables/useAssistance';

const localStorageMock = {
  getItem: vi.fn(),
  setItem: vi.fn(),
  removeItem: vi.fn(),
  clear: vi.fn(),
};
Object.defineProperty(window, 'localStorage', { value: localStorageMock });

vi.mock('../../../composables/useAssistance', () => ({
  useAssistance: vi.fn(),
}));

const STATUS_LABELS: Record<string, string> = {
  pending: 'Diajukan',
  needs_revision: 'Perlu Revisi',
  validated: 'Disetujui',
  approved: 'Disetujui',
  rejected: 'Ditolak',
  completed: 'Disalurkan',
  evaluation_pending: 'Evaluasi 6 Bulan',
};

function createSubmission(overrides: Record<string, unknown> = {}) {
  const status = (overrides.current_status as string) ?? 'pending';

  return {
    program_id: 'program-001',
    program_name: 'BLT Dana Desa',
    registration_number: 'SBN-TEST001',
    current_status: status,
    current_status_label: STATUS_LABELS[status] ?? status,
    is_evaluation: status === 'evaluation_pending',
    latest_submission_id: 'submission-001',
    revision_items: [],
    admin_note: null,
    timeline: [
      { id: 'tl-1', status, label: STATUS_LABELS[status] ?? status, date: '2024-01-15', color: 'blue' },
    ],
    ...overrides,
  };
}

function mockAssistance(overrides: Record<string, unknown> = {}) {
  return {
    fetchMySubmissions: vi.fn().mockResolvedValue({
      success: true,
      data: [],
      meta: { current_page: 1, last_page: 1, total: 0 },
    }),
    deleteAssistance: vi.fn(),
    isLoading: ref(false),
    fetchDisbursementReceipt: vi.fn(),
    downloadDisbursementPdf: vi.fn(),
    ...overrides,
  };
}

describe('History.vue', () => {
  let router: any;

  beforeEach(() => {
    vi.clearAllMocks();
    (useAssistance as any).mockReturnValue(mockAssistance());

    router = createRouter({
      history: createWebHistory(),
      routes: [
        { path: '/history', name: 'history', component: History },
        { path: '/assistance/edit/:id', name: 'assistance.edit', component: { template: '<div/>' } },
        { path: '/assistance/detail/:id', name: 'assistance.detail', component: { template: '<div/>' } },
      ],
    });
  });

  function mountComponent() {
    return mount(History, {
      global: {
        plugins: [router],
        stubs: {
          ChevronRightIcon: { template: '<div/>' },
          ExclamationTriangleIcon: { template: '<div/>' },
          TrashIcon: { template: '<div/>' },
          ExclamationCircleIcon: { template: '<div/>' },
          FingerPrintIcon: { template: '<div/>' },
          InboxStackIcon: { template: '<div/>' },
          AcademicCapIcon: { template: '<div/>' },
          HomeModernIcon: { template: '<div/>' },
          ArrowPathIcon: { template: '<div/>' },
          CheckBadgeIcon: { template: '<div/>' },
          DisbursementReceiptModal: { template: '<div/>', props: ['visible', 'data', 'submissionId'] },
        },
      },
    });
  }

  // =============================================
  // RENDERING — 3 TEST
  // =============================================

  it('test_menampilkan_heading_riwayat_pendaftaran', async () => {
    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('Riwayat Pendaftaran');
  });

  it('test_menampilkan_pesan_kosong_saat_tidak_ada_data', async () => {
    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    await wrapper.vm.$nextTick();
    const vm = wrapper.vm as any;
    expect(vm.submissions.length).toBe(0);
    expect(wrapper.text()).toContain('Belum ada pendaftaran yang terekam');
  });

  it('test_menampilkan_total_berkas', async () => {
    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('Total Program');
  });

  // =============================================
  // DATA — 1 TEST
  // =============================================

  it('test_menampilkan_data_submission', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission()],
        meta: { current_page: 1, last_page: 1, total: 1 },
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('SBN-TEST001');
    expect(wrapper.text()).toContain('BLT Dana Desa');
  });

  // =============================================
  // LOADING — 1 TEST
  // =============================================

  it('test_menampilkan_loading_skeleton', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockReturnValue(new Promise(() => {})),
      isLoading: ref(true),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.html()).toContain('animate-pulse');
  });

  // =============================================
  // META — 1 TEST
  // =============================================

  it('test_menyimpan_meta_dari_response', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission()],
        meta: { current_page: 2, last_page: 3, total: 25 },
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    const vm = wrapper.vm as any;
    expect(vm.meta.current_page).toBe(2);
    expect(vm.meta.total).toBe(25);
  });

  // =============================================
  // CONDITIONAL STATUS — 5 TEST
  // =============================================

  it('test_menampilkan_banner_revisi_untuk_status_needs_revision', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission({
          current_status: 'needs_revision',
          revision_items: ['foto_ktp'],
          admin_note: 'Foto kurang jelas',
        })],
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('Perlu Perbaikan');
    expect(wrapper.text()).toContain('Foto kurang jelas');
  });

  it('test_menampilkan_banner_evaluasi_untuk_status_evaluation_pending', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission({ current_status: 'evaluation_pending', program_name: 'PKH' })],
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('Evaluasi 6 Bulan');
  });

  it('test_menampilkan_tombol_hapus_untuk_status_pending', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission({ current_status: 'pending' })],
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.find('.bg-red-50').exists()).toBe(true);
  });

  it('test_tidak_menampilkan_tombol_hapus_untuk_status_validated', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission({ current_status: 'validated' })],
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.find('.bg-red-50').exists()).toBe(false);
  });

  // =============================================
  // COMPLETED STATUS — 3 TEST
  // =============================================

  it('test_menampilkan_badge_disalurkan_untuk_status_completed', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission({ current_status: 'completed' })],
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('Disalurkan');
  });

  it('test_menampilkan_banner_completed', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission({
          current_status: 'completed',
          disbursement: { reference_number: 'REF-002' },
        })],
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('Bantuan Disalurkan');
    expect(wrapper.text()).toContain('REF-002');
  });

  it('test_menampilkan_tombol_bukti_penyaluran_untuk_status_completed', async () => {
    (useAssistance as any).mockReturnValue(mockAssistance({
      fetchMySubmissions: vi.fn().mockResolvedValue({
        success: true,
        data: [createSubmission({
          current_status: 'completed',
          disbursement: { reference_number: 'REF-003' },
        })],
      }),
    }));

    await router.push({ name: 'history' });
    await router.isReady();
    const wrapper = mountComponent();
    await flushPromises();
    expect(wrapper.text()).toContain('Bukti');
  });
});
