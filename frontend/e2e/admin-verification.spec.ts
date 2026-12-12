import { expect, test, type Page } from '@playwright/test'
import { adminBase, loginAsAdmin } from './helpers'

async function openVerification(page: Page, citizenName: string): Promise<void> {
  await loginAsAdmin(page)
  await page.goto(`${adminBase}/verifications`)
  await expect(page.getByRole('heading', { name: /antrean verifikasi/i })).toBeVisible()

  await page.getByPlaceholder(/cari nik atau nama/i).fill(citizenName)

  // Mobile (<md) renders the queue as cards; desktop keeps the table.
  const row =
    (page.viewportSize()?.width ?? 1280) < 768
      ? page.locator('article', { hasText: citizenName })
      : page.locator('tr', { hasText: citizenName })
  await expect(row.first()).toBeVisible()
  await row.first().getByRole('button', { name: 'Detail', exact: true }).click()
}

test.describe('Admin verification', () => {
  test('admin menyetujui pengajuan yang menunggu verifikasi', async ({ page }) => {
    await openVerification(page, 'E2E Warga 2')

    await expect(page.getByText('SBN-E2E-PEND')).toBeVisible()

    // Approve stays disabled until each required document has been zoomed.
    await page.locator('img[alt="ktp"]').click()
    await page.locator('div.fixed.inset-0.z-\\[60\\] button').click()
    await page.getByRole('button', { name: /setujui pengajuan/i }).click()

    await expect(page.getByText(/berhasil disetujui/i)).toBeVisible()
  })

  test('admin menolak pengajuan dengan alasan', async ({ page }) => {
    await openVerification(page, 'E2E Warga 7')

    await page.getByRole('button', { name: 'Tolak', exact: true }).click()
    await page.locator('textarea').first().fill('Dokumen tidak lengkap, silakan lengkapi kembali.')
    await page.getByRole('button', { name: /konfirmasi tolak/i }).click()

    await expect(page.getByText(/berhasil ditolak/i)).toBeVisible()
  })

  test('admin meminta revisi data pendaftar', async ({ page }) => {
    await openVerification(page, 'E2E Warga 8')

    await page.getByRole('button', { name: 'Revisi', exact: true }).click()
    await page.locator('textarea').first().fill('Perbaiki foto KTP yang buram.')
    await page.getByRole('button', { name: /kirim perbaikan/i }).click()

    await expect(page.getByText(/berhasil|revisi/i).first()).toBeVisible()
  })
})
