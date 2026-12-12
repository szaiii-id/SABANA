import { expect, test, type Page } from '@playwright/test'
import { adminBase, loginAsAdmin, loginAsRegionalAdmin } from './helpers'

// NOTE: the verification queue is Elasticsearch-backed. After seeding, flush
// the paused queue once (php artisan queue:work --stop-when-empty) so the
// regional submissions are indexed before these assertions run.

async function searchVerification(page: Page, query: string): Promise<void> {
  await page.goto(`${adminBase}/verifications`)
  await expect(page.getByRole('heading', { name: /antrean verifikasi/i })).toBeVisible()
  await page.getByPlaceholder(/cari nik atau nama/i).fill(query)
}

// Mobile (<md) renders the queue as cards; desktop keeps the table.
function queueRow(page: Page, text: string) {
  return (page.viewportSize()?.width ?? 1280) < 768
    ? page.locator('article', { hasText: text })
    : page.locator('tr', { hasText: text })
}

// ES-backed search can lag behind the debounced input on shared CI runners;
// poll for the row instead of relying on the default assertion timeout.
async function expectQueueRowVisible(page: Page, text: string): Promise<void> {
  await expect
    .poll(async () => queueRow(page, text).count(), { timeout: 30_000, intervals: [500, 1000, 2000] })
    .toBeGreaterThan(0)
  await expect(queueRow(page, text).first()).toBeVisible()
}

// Search by NIK, not name: the ES name match is tokenized/fuzzy, so a
// name query matches every "E2E Warga ..." document. NIK is unique.
const TANAH_LAUT_NIK = '6301010101010002'
const KOTABARU_NIK = '6301010101010012'

test.describe('Admin regional scope (E2E)', () => {
  test.setTimeout(180_000)

  test('admin kabupaten Tanah Laut hanya melihat pengajuan wilayahnya', async ({ page }) => {
    await loginAsRegionalAdmin(page)
    await searchVerification(page, TANAH_LAUT_NIK)

    await expectQueueRowVisible(page, 'E2E Warga 2')

    await page.getByPlaceholder(/cari nik atau nama/i).fill(KOTABARU_NIK)
    // Empty state exists in both the mobile card list and the desktop table
    // markup (one of them is CSS-hidden) — scope to the active layout.
    const emptyState =
      (page.viewportSize()?.width ?? 1280) < 768
        ? page.locator('div.md\\:hidden').getByText(/tidak ada antrean verifikasi/i)
        : page.locator('tbody').getByText(/tidak ada antrean verifikasi/i)
    await expect(emptyState.first()).toBeVisible()
    await expect(queueRow(page, 'E2E Warga Kotabaru')).toHaveCount(0)
  })

  test('super admin melihat pengajuan Kotabaru', async ({ page }) => {
    await loginAsAdmin(page)
    await searchVerification(page, KOTABARU_NIK)

    await expectQueueRowVisible(page, 'E2E Warga Kotabaru')
  })
})
