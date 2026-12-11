import { expect, test } from '@playwright/test'
import { loginAsCitizen } from './helpers'

test.describe('Citizen assistance history and documents', () => {
  test('riwayat menampilkan pengajuan yang sudah disalurkan', async ({ page }) => {
    await loginAsCitizen(page, '6301010101010010')
    await page.goto('/history')

    await expect(page.getByText('SBN-E2E-CMPL')).toBeVisible()
    await expect(page.getByText(/selesai|disalurkan/i).first()).toBeVisible()
  })

  test('kwitansi penyaluran dapat diunduh dari riwayat', async ({ page }) => {
    await loginAsCitizen(page, '6301010101010010')
    await page.goto('/history')

    await page.getByRole('button', { name: /bukti/i }).first().click()
    await expect(page.getByRole('heading', { name: /bukti penyaluran/i })).toBeVisible()

    const download = page.waitForEvent('download')
    await page.getByRole('button', { name: /download pdf/i }).click()

    expect((await download).suggestedFilename()).toMatch(/\.pdf$/)
  })

  test('warga memperbaiki pengajuan yang diminta revisi', async ({ page }) => {
    await loginAsCitizen(page, '6301010101010005')
    await page.goto('/history')

    await expect(page.getByText('SBN-E2E-REV')).toBeVisible()
    await page.getByText('SBN-E2E-REV').click()

    await expect(page).toHaveURL(/\/assistance\/edit\//)
    await expect(page.getByText(/perbaiki|perbaikan/i).first()).toBeVisible()
  })
})
