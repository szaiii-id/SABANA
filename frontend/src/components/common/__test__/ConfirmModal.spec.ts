import { describe, it, expect, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import ConfirmModal from '../ConfirmModal.vue';

describe('ConfirmModal.vue focus trap', () => {
  afterEach(() => {
    document.body.innerHTML = '';
  });

  function mountOpen() {
    const host = document.createElement('div');
    document.body.appendChild(host);
    const wrapper = mount(ConfirmModal, {
      attachTo: host,
      props: { open: true, title: 'Hapus?', message: 'Tindakan ini tidak bisa dibatalkan.' },
    });
    return wrapper;
  }

  it('memindahkan fokus ke dalam modal saat dibuka', async () => {
    mountOpen();
    await flushPromises();

    const panel = document.querySelector('[role="dialog"]');
    expect(panel).toBeTruthy();
    expect(panel?.contains(document.activeElement)).toBe(true);
  });

  it('menutup dengan Escape', async () => {
    const wrapper = mountOpen();
    await flushPromises();

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    await flushPromises();

    expect(wrapper.emitted('close')).toBeTruthy();
  });

  it('menjaga Tab tetap di dalam modal', async () => {
    mountOpen();
    await flushPromises();

    const buttons = Array.from(document.querySelectorAll('[role="dialog"] button'));
    const last = buttons[buttons.length - 1] as HTMLElement;
    last.focus();

    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab', bubbles: true }));
    await flushPromises();

    const panel = document.querySelector('[role="dialog"]');
    expect(panel?.contains(document.activeElement)).toBe(true);
  });
});
