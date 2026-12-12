import { expect, test } from '@playwright/test'
import { loginAsCitizen } from './helpers'

const tinyPng = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==',
  'base64',
)

async function fillRegion(page: import('@playwright/test').Page): Promise<void> {
  const selects = page.locator('form select')
  await selects.nth(0).selectOption({ index: 1 })
  await expect.poll(async () => (await selects.nth(1).locator('option').count()) > 1).toBe(true)
  await selects.nth(1).selectOption({ index: 1 })
  await expect.poll(async () => (await selects.nth(2).locator('option').count()) > 1).toBe(true)
  await selects.nth(2).selectOption({ index: 1 })
}

test.describe('Citizen assistance journey', () => {
  // CI runs on a slow shared runner behind a single-threaded artisan
  // serve; the full journey (login, cascades, sync submit jobs) needs
  // more than the default 60s test budget there.
  test.setTimeout(180_000)

  test('warga menyelesaikan pengajuan bantuan sampai berhasil', async ({ page }) => {
    await loginAsCitizen(page)
    await page.goto('/assistance')

    await expect(page.getByText('Program Bantuan E2E')).toBeVisible()
    // Seeded program's own card (whole card is clickable).
    await page.getByText('Program Bantuan E2E', { exact: true }).click()

    await expect(page.getByText('Langkah', { exact: false }).first()).toBeVisible()

    await fillRegion(page)
    await page.getByRole('button', { name: /lanjut/i }).click()

    await expect(page.getByRole('heading', { name: /lengkapi data/i })).toBeVisible()
    await page.getByLabel('Usia').fill('35')
    await page.getByRole('button', { name: /lanjut/i }).click()

    await page.getByRole('radio', { name: /tunai melalui balai desa/i }).check()
    await page.getByRole('button', { name: /verifikasi berkas/i }).click()

    await page.locator('input[type="file"]').first().setInputFiles({
      name: 'ktp.png',
      mimeType: 'image/png',
      buffer: tinyPng,
    })

    await page.getByRole('button', { name: /kirim pengajuan/i }).click()

    await expect(page.getByRole('heading', { name: /berhasil terkirim/i })).toBeVisible({ timeout: 30_000 })
    await expect(page.getByText(/SBN-/)).toBeVisible()
  })

  test('warga melihat pesan validasi saat berkas melebihi 2MB', async ({ page }) => {
    await loginAsCitizen(page)
    await page.goto('/assistance')

    await expect(page.getByText('Program Validasi E2E')).toBeVisible()
    await page.getByText('Program Validasi E2E', { exact: true }).click()

    await fillRegion(page)
    await page.getByRole('button', { name: /lanjut/i }).click()
    await expect(page.getByRole('heading', { name: /lengkapi data/i })).toBeVisible()
    await page.getByLabel('Usia').fill('35')
    await page.getByRole('button', { name: /lanjut/i }).click()
    await page.getByRole('button', { name: /verifikasi berkas/i }).click()

    await page.locator('input[type="file"]').first().setInputFiles({
      name: 'besar.png',
      mimeType: 'image/png',
      buffer: Buffer.alloc(2 * 1024 * 1024 + 1),
    })

    await expect(page.getByRole('alert')).toContainText(/maksimal ukuran file 2MB/i)
  })
})
