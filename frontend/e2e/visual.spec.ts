import { expect, test } from '@playwright/test'

test.describe('Visual regression', () => {
  test.beforeEach(async ({ page }, testInfo) => {
    test.skip(
      !['chromium', 'mobile-chrome'].includes(testInfo.project.name),
      'Visual baselines are maintained for Chromium desktop + mobile-chrome only.',
    )
    await page.emulateMedia({ reducedMotion: 'reduce' })
  })

  test('beranda publik', async ({ page }) => {
    await page.goto('/')
    await page.waitForLoadState('networkidle')
    // 0.15: font rendering differs between local and CI runners (~8-14% of
    // pixels), which swamps the 0.05 used for the form pages below.
    await expect(page).toHaveScreenshot('home.png', { animations: 'disabled', maxDiffPixelRatio: 0.15 })
  })

  test('halaman login warga', async ({ page }) => {
    await page.goto('/login')
    await page.waitForLoadState('networkidle')
    await expect(page).toHaveScreenshot('citizen-login.png', { animations: 'disabled', maxDiffPixelRatio: 0.05 })
  })

  test('halaman registrasi warga', async ({ page }) => {
    await page.goto('/register')
    await page.waitForLoadState('networkidle')
    await expect(page).toHaveScreenshot('citizen-register.png', { animations: 'disabled', maxDiffPixelRatio: 0.05 })
  })
})
