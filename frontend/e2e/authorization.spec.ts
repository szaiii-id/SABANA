import { expect, test } from '@playwright/test'
import { adminBase, adminPrefix, loginAsCitizen } from './helpers'

test.describe('Authorization boundaries', () => {
  test('halaman warga tanpa sesi diarahkan ke login', async ({ page }) => {
    await page.goto('/dashboard')

    await expect(page).toHaveURL(/\/login$/)
  })

  test('portal admin tanpa sesi diarahkan ke login admin', async ({ page }) => {
    await page.goto(`${adminBase}/dashboard`)

    await expect(page).toHaveURL(new RegExp(`${adminPrefix}/login$`))
  })

  test('sesi warga tidak bisa membuka portal admin', async ({ page }) => {
    await loginAsCitizen(page)
    await page.goto(`${adminBase}/dashboard`)

    await expect(page).toHaveURL(new RegExp(`${adminPrefix}/login$`))
    await expect(page.getByPlaceholder(/18 digit NIP/i)).toBeVisible()
  })
})
