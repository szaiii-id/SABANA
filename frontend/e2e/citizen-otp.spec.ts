import { expect, test } from '@playwright/test'
import { citizenWaNumber } from './helpers'

test.describe('Citizen OTP verification', () => {
  test.setTimeout(180_000)
  test('OTP salah menampilkan pesan kesalahan', async ({ page }) => {
    await page.goto(`/verify-otp?nik=6301010101010009&wa=${citizenWaNumber}`)

    const inputs = page.locator('input[maxlength="1"]')
    for (const [index, digit] of ['9', '9', '9', '9', '9', '9'].entries()) {
      await inputs.nth(index).fill(digit)
    }

    await page.getByRole('button', { name: /aktifkan akun/i }).click()

    await expect(page.getByText(/kode otp salah|tidak valid/i)).toBeVisible()
  })

  test('warga memverifikasi OTP lalu diarahkan ke login', async ({ page }) => {
    await page.goto(`/verify-otp?nik=6301010101010009&wa=${citizenWaNumber}`)

    await expect(page.getByRole('heading', { name: /verifikasi otp/i })).toBeVisible()

    const inputs = page.locator('input[maxlength="1"]')
    await expect(inputs).toHaveCount(6)

    for (const [index, digit] of ['1', '2', '3', '4', '5', '6'].entries()) {
      await inputs.nth(index).fill(digit)
    }

    await page.getByRole('button', { name: /aktifkan akun/i }).click()

    await page.getByRole('button', { name: /lanjut ke login/i }).click()
    await expect(page).toHaveURL(/\/login$/)
  })
})
