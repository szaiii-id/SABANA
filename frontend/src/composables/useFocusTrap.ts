import { nextTick, onUnmounted, watch, type Ref } from 'vue';

const FOCUSABLE_SELECTOR = [
  'a[href]',
  'button:not([disabled])',
  'textarea:not([disabled])',
  'input:not([disabled])',
  'select:not([disabled])',
  '[tabindex]:not([tabindex="-1"])',
].join(', ');

/**
 * Keeps keyboard focus inside an open modal (WCAG 2.4.3 / 2.1.2):
 * - moves focus into the panel when it opens and restores the previously
 *   focused element when it closes;
 * - traps Tab/Shift+Tab within the panel;
 * - closes on Escape via the supplied callback.
 *
 * Usage: give the panel `ref="panelRef" tabindex="-1" role="dialog"
 * aria-modal="true"`, then `useFocusTrap(panelRef, () => props.open, () => emit('close'))`.
 */
export function useFocusTrap(
  panelRef: Ref<HTMLElement | null>,
  isOpen: () => boolean,
  onEscape: () => void,
): void {
  let previouslyFocused: HTMLElement | null = null;
  let active = false;

  const focusableElements = (): HTMLElement[] => {
    const panel = panelRef.value;
    if (!panel) return [];
    return Array.from(panel.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR)).filter(
      (el) => el.getClientRects().length > 0,
    );
  };

  const onKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
      event.preventDefault();
      onEscape();
      return;
    }

    if (event.key !== 'Tab') return;

    const elements = focusableElements();
    if (elements.length === 0) {
      event.preventDefault();
      panelRef.value?.focus();
      return;
    }

    const first = elements[0];
    const last = elements[elements.length - 1];
    const current = document.activeElement as HTMLElement | null;

    if (event.shiftKey && (current === first || current === panelRef.value || !panelRef.value?.contains(current))) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && current === last) {
      event.preventDefault();
      first.focus();
    }
  };

  const activate = async () => {
    previouslyFocused = document.activeElement as HTMLElement | null;
    active = true;
    document.addEventListener('keydown', onKeydown, true);
    await nextTick();

    const elements = focusableElements();
    (elements[0] ?? panelRef.value)?.focus();
  };

  const deactivate = () => {
    if (!active) return;
    active = false;
    document.removeEventListener('keydown', onKeydown, true);

    if (previouslyFocused && document.contains(previouslyFocused)) {
      previouslyFocused.focus();
    }
    previouslyFocused = null;
  };

  watch(
    isOpen,
    (open) => {
      if (open) {
        void activate();
      } else {
        deactivate();
      }
    },
    { immediate: true },
  );

  onUnmounted(deactivate);
}
