import { describe, it, expect } from 'vitest';

/**
 * Regression guard for the Section-9 design-token rules:
 * - no text below the 12px floor in any component template;
 * - no light-gold (#D4A373) body text (2.26:1 on white) — the darker
 *   `--color-gold-text` token is for text on light surfaces, light gold
 *   stays available via `text-gold` only on dark surfaces.
 */

const modules = import.meta.glob<string>('../**/*.vue', {
  query: '?raw',
  import: 'default',
  eager: true,
});

const files = Object.entries(modules).filter(([path]) =>
  !path.includes('__test__') && !path.includes('__tests__'),
);

describe('design tokens (Section 9)', () => {
  it('tidak ada teks di bawah lantai 12px di template komponen', () => {
    const offenders: string[] = [];
    const pattern = /text-\[(\d+)px\]/g;

    for (const [file, content] of files) {
      for (const match of content.matchAll(pattern)) {
        if (Number(match[1]) < 12) offenders.push(`${file}: text-[${match[1]}px]`);
      }
    }

    expect(offenders).toEqual([]);
  });

  it('palet inti memakai token semantik @theme, bukan hex arbitrer', () => {
    const corePalette = ['#1B4332', '#2D6A4F', '#E8D5C4', '#6B705C', '#FAF6F0', '#D4A373', '#8B5E3C', '#F3E5D8'];
    const offenders: string[] = [];

    for (const [file, content] of files) {
      for (const hex of corePalette) {
        if (content.includes(`[${hex}]`)) offenders.push(`${file}: ${hex}`);
      }
    }

    expect(offenders).toEqual([]);
  });

  it('tidak ada teks emas terang #D4A373 (kontras gagal di permukaan terang)', () => {
    const offenders = files
      .filter(([, content]) => /text-\[#D4A373\]/.test(content))
      .map(([file]) => file);

    expect(offenders).toEqual([]);
  });
});
