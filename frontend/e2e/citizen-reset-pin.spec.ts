import { expect, test } from '@playwright/test'
import { citizen, citizenWaNumber, loginAsCitizen } from './helpers'

const resetCitizen = {
  nik: '6301010101010011',
  wa: citizenWaNumber,
  otp: '123456',
  newPin: '654321',
}

test.describe('Citizen reset PIN penuh (E2E)', () => {
  test('OTP dari seeder mereset PIN lalu login dengan PIN baru', async ({ page }) => {
    await page.goto(`/reset-pin?nik=${resetCitizen.nik}&wa=${resetCitizen.wa}`)
    await expect(page.getByRole('heading', { name: /atur pin baru/i })).toBeVisible()

    await page.getByLabel(/kode otp/i).fill(resetCitizen.otp)
    await page.getByLabel(/pin baru \(6 digit\)/i).fill(resetCitizen.newPin)
    await page.getByLabel(/konfirmasi pin/i).fill(resetCitizen.newPin)

    await page.getByRole('button', { name: /simpan pin baru/i }).click()

    // Success is confirmed via modal, then forwarded to the login page.
    await page.getByRole('button', { name: /lanjut ke login/i }).click()
    await page.waitForURL(/\/login$/)

    await loginAsCitizen(page, resetCitizen.nik, resetCitizen.newPin)
    expect(citizen.pin).toBe('123456')
  })
})
