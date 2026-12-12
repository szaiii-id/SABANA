import { expect, test } from '@playwright/test'
import { adminBase, loginAsAdmin } from './helpers'

test.describe('Admin operations', () => {
  test('penyaluran bantuan dapat dikonfirmasi', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/disbursements`)

    const card = page.locator('div').filter({ hasText: '6301010101010003' }).filter({
      has: page.getByRole('button', { name: /salurkan/i }),
    }).last()
    await card.getByRole('button', { name: /salurkan/i }).first().click()
    await page.getByRole('button', { name: /ya, salurkan/i }).click()

    await expect(page.getByText(/berhasil disalurkan/i)).toBeVisible()
  })

  test('admin menghentikan evaluasi yang masih pending', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/evaluations`)

    const card = page.locator('div').filter({ hasText: 'E2E Warga 4' }).filter({
      has: page.getByRole('button', { name: /hentikan/i }),
    }).last()

    await card.getByRole('button', { name: /hentikan/i }).click()
    await page.locator('textarea').first().fill('Data rumah sudah berubah, bantuan dihentikan.')
    await page.getByRole('button', { name: 'Hentikan', exact: true }).last().click()

    await expect(page.getByText(/evaluasi ditolak|dihentikan|berhasil/i).first()).toBeVisible()
  })

  test('halaman evaluasi memuat daftar evaluasi', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/evaluations`)

    await expect(page.getByText(/evaluasi|evaluation/i).first()).toBeVisible()
  })

  test('admin mencari warga terdaftar', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/citizen-registration`)

    // Search by NIK, not name: the ES name match is tokenized/fuzzy and
    // intermittently returns nothing (same reason as admin-regional.spec).
    await page.getByPlaceholder(/cari|nik|nama/i).first().fill('6301010101010002')
    // The row exists twice in the DOM (mobile card + desktop table, one
    // CSS-hidden) — scope by viewport so .first() is the visible copy.
    const resultRow =
      (page.viewportSize()?.width ?? 1280) < 768
        ? page.locator('article', { hasText: 'E2E Warga 2' })
        : page.locator('tr', { hasText: 'E2E Warga 2' })
    await expect
      .poll(async () => resultRow.count(), { timeout: 30_000, intervals: [500, 1000, 2000] })
      .toBeGreaterThan(0)
    await expect(resultRow.first()).toBeVisible()
  })

  test('admin membuka modal tambah akun dan program', async ({ page }) => {
    await loginAsAdmin(page)

    await page.goto(`${adminBase}/accounts`)
    await page.getByRole('button', { name: /tambah pegawai/i }).click()
    await expect(page.getByText(/tambah pegawai/i).first()).toBeVisible()

    await page.goto(`${adminBase}/programs`)
    await page.getByRole('button', { name: /tambah program/i }).click()
    await expect(page.getByText(/tambah program|program baru/i).first()).toBeVisible()
  })

  test('laporan PDF dapat diunduh', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/reports`)

    // The UI previews the PDF from a blob URL; assert the delivered PDF
    // response instead of download-event filenames, which differ between
    // Chromium (guesses from URL) and WebKit (empty for blob previews).
    const pdfResponse = page.waitForResponse(
      (res) =>
        res.url().includes('/api/v1/') &&
        res.url().includes('/reports/') &&
        res.request().method() === 'GET',
    )
    await page.getByRole('button', { name: /unduh|download|cetak/i }).first().click()

    const response = await pdfResponse
    expect(response.status()).toBe(200)
    expect(response.headers()['content-type']).toContain('application/pdf')
  })

  test('modul SPK, aktivitas, dan profil dapat dibuka', async ({ page }) => {
    await loginAsAdmin(page)

    await page.goto(`${adminBase}/spk`)
    await expect(page.getByText(/spk|smart/i).first()).toBeVisible()

    await page.goto(`${adminBase}/activity-logs`)
    await expect(page.getByText(/aktivitas|activity/i).first()).toBeVisible()

    await page.goto(`${adminBase}/profile`)
    await expect(page.getByText(/profil|profile/i).first()).toBeVisible()
  })
})
