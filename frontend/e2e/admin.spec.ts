import { expect, test } from '@playwright/test'
import { adminBase, loginAsAdmin } from './helpers'

test.describe('Admin portal', () => {
  test('admin bisa login dan melihat dashboard', async ({ page }) => {
    await loginAsAdmin(page)

    // HttpOnly cookie session: JS sees only the presence flag, never a token.
    expect(await page.evaluate(() => localStorage.getItem('admin_session'))).toBeTruthy()
    expect(await page.evaluate(() => localStorage.getItem('admin_token'))).toBeNull()
    await expect(page.getByRole('heading', { name: /selamat datang/i })).toBeVisible()
  })

  test('admin bisa membuka halaman Manajemen Program', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/programs`)

    await expect(page.getByRole('heading', { name: /manajemen program/i })).toBeVisible()
    await expect(page.getByRole('button', { name: /tambah program/i })).toBeVisible()
  })
})
