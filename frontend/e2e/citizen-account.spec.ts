import { expect, test } from '@playwright/test'
import { citizenWaNumber, loginAsCitizen } from './helpers'

test.describe('Citizen account', () => {
  test('registrasi menolak NIK kurang dari 16 digit', async ({ page }) => {
    await page.goto('/register')

    await page.getByLabel('NIK (16 Digit)', { exact: true }).fill('1234')
    await page.getByLabel('Nomor KK', { exact: true }).fill('6301010101019999')
    await page.getByLabel('Nama Lengkap (Sesuai KTP)', { exact: true }).fill('Warga Uji')
    await page.getByLabel('Nomor WhatsApp Aktif', { exact: true }).fill('6281234567890')
    await page.getByLabel('Buat PIN (6 Digit)', { exact: true }).fill('123456')
    await page.getByLabel('Konfirmasi PIN', { exact: true }).fill('123456')
    await page.locator('#agree-terms').check()

    await page.getByRole('button', { name: /daftar sekarang/i }).click()

    await expect(page.getByRole('alert').first()).toBeVisible()
    await expect(page).toHaveURL(/\/register/)
  })

  test('lupa PIN mengirim permintaan OTP', async ({ page }) => {
    const request = page.waitForRequest(
      (req) => req.url().includes('/api/v1/auth/forgot-pin') && req.method() === 'POST',
    )

    await page.goto('/forgot-pin')
    await page.getByLabel('NIK Terdaftar', { exact: true }).fill('6301010101010006')
    await page.getByLabel('No WhatsApp (Aktif)', { exact: true }).fill(citizenWaNumber)
    await page.getByRole('button', { name: /kirim pin sementara/i }).click()

    expect(await request).toBeTruthy()
  })

  test('warga memperbarui data profil', async ({ page }) => {
    await loginAsCitizen(page)
    await page.goto('/profile')

    const nameInput = page.getByLabel('Nama Lengkap (Sesuai KTP)', { exact: true })
    // The form is populated asynchronously from the API; wait for it before editing.
    await expect(nameInput).not.toHaveValue('')
    await nameInput.fill('Budi Santoso')
    await page.getByRole('button', { name: /simpan data diri/i }).click()
    await page.getByRole('button', { name: /ya, simpan data/i }).click()

    await expect(page.getByText(/berhasil diperbarui/i)).toBeVisible()
  })

  test('warga mengganti PIN lalu login dengan PIN baru', async ({ page }) => {
    await loginAsCitizen(page, '6301010101010006')
    await page.goto('/security')

    await page.getByLabel('PIN Saat Ini', { exact: true }).fill('123456')
    await page.getByLabel('PIN Baru', { exact: true }).fill('654321')
    await page.getByLabel('Konfirmasi PIN', { exact: true }).fill('654321')
    await page.getByRole('button', { name: /perbarui pin/i }).click()

    await expect(page).toHaveURL(/\/login/)
    await expect(page.getByText(/PIN berhasil diperbarui/i)).toBeVisible()

    await loginAsCitizen(page, '6301010101010006', '654321')
  })
})
