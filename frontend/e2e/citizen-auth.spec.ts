import { expect, test } from '@playwright/test'
import { loginAsCitizen } from './helpers'

test.describe('Citizen authentication', () => {
  test('warga bisa login dengan NIK dan PIN lalu masuk dashboard', async ({ page }) => {
    await loginAsCitizen(page)

    await expect(page).toHaveURL(/\/dashboard$/)
    // HttpOnly cookie session: JS sees only the presence flag, never a token.
    expect(await page.evaluate(() => localStorage.getItem('sabana_session'))).toBeTruthy()
    expect(await page.evaluate(() => localStorage.getItem('sabana_token'))).toBeNull()
  })

  test('kredensial salah menampilkan pesan kesalahan', async ({ page }) => {
    await page.goto('/login')
    await page.locator('#nik-input').fill('6301999999999999')
    await page.locator('#pin-input').fill('000000')
    await page.getByRole('button', { name: /masuk ke layanan/i }).click()

    await expect(page.getByText(/NIK atau PIN yang Anda masukkan salah/i)).toBeVisible()
    await expect(page).toHaveURL(/\/login$/)
  })
})
