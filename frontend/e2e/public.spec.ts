import { expect, test } from '@playwright/test'

test.describe('Public site', () => {
  test('beranda publik tampil tanpa error', async ({ page }) => {
    const response = await page.goto('/')

    expect(response?.ok()).toBeTruthy()
    await expect(page).toHaveTitle(/sabana/i)
    await expect(page.locator('body')).toContainText(/sabana/i)
  })
})
