import { expect, test } from '@playwright/test'

test.describe('Public aspiration form', () => {
  test('form kontak dapat dikirim', async ({ page }) => {
    const request = page.waitForRequest(
      (req) => req.url().includes('/api/v1/kontak') && req.method() === 'POST',
    )

    await page.goto('/')
    await page.locator('#kontak').scrollIntoViewIfNeeded()

    await page.getByLabel('Nama Lengkap', { exact: true }).fill('Warga Aspirasi')
    await page.getByLabel('Alamat Email', { exact: true }).fill('warga@example.com')
    await page.getByLabel('Kategori', { exact: true }).selectOption({ index: 1 })
    await page.getByLabel('Pesan Anda', { exact: true }).fill('Mohon perbaikan layanan bantuan di desa saya.')
    await page.getByRole('button', { name: /kirim aspirasi/i }).click()

    expect(await request).toBeTruthy()
    await expect(page.getByText(/berhasil/i).first()).toBeVisible()
  })
})
