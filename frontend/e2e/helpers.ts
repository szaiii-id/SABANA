import { expect, type Page } from '@playwright/test'

export const citizen = {
  nik: process.env.E2E_CITIZEN_NIK ?? '6301010101010001',
  pin: process.env.E2E_CITIZEN_PIN ?? '123456',
}

export const admin = {
  nip: process.env.E2E_ADMIN_NIP ?? '198001012026000001',
  password: process.env.E2E_ADMIN_PASSWORD ?? 'E2EPass123!',
}

export const adminPrefix =
  process.env.E2E_ADMIN_PREFIX ??
  process.env.VITE_ADMIN_PORTAL_PREFIX ??
  'sabana-center-63'

export const adminBase = `/${adminPrefix}`

export async function loginAsCitizen(
  page: Page,
  nik = citizen.nik,
  pin = citizen.pin,
): Promise<void> {
  await page.goto('/login')
  await page.locator('#nik-input').fill(nik)
  await page.locator('#pin-input').fill(pin)
  await page.getByRole('button', { name: /masuk ke layanan/i }).click()

  await expect(page).toHaveURL(/\/dashboard$/)
  await expect(page.getByRole('heading', { name: /selamat datang/i })).toBeVisible()
}

export async function loginAsAdmin(page: Page): Promise<void> {
  await page.goto(`${adminBase}/login`)
  await page.getByPlaceholder(/18 digit NIP/i).fill(admin.nip)
  await page.getByPlaceholder(/kata sandi/i).fill(admin.password)
  await page.getByRole('button', { name: /masuk ke sistem/i }).click()

  await expect(page).toHaveURL(new RegExp(`${adminPrefix}/dashboard$`))
  await expect(page.getByRole('heading', { name: /selamat datang/i })).toBeVisible()
}
