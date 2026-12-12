import { expect, type Page } from '@playwright/test'
import { createHmac } from 'node:crypto'

export const citizen = {
  nik: process.env.E2E_CITIZEN_NIK ?? '6301010101010001',
  pin: process.env.E2E_CITIZEN_PIN ?? '123456',
}

export const admin = {
  nip: process.env.E2E_ADMIN_NIP ?? '198001012026000001',
  password: process.env.E2E_ADMIN_PASSWORD ?? 'E2EPass123!',
}

export const regionalAdmin = {
  nip: process.env.E2E_REGIONAL_ADMIN_NIP ?? '198001012026000099',
  password: process.env.E2E_REGIONAL_ADMIN_PASSWORD ?? 'E2ERegional123!',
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

/** RFC 6238 TOTP (SHA-1) for the deterministic E2E admin secret. */
export function totpCode(secret: string, timestampSeconds = Math.floor(Date.now() / 1000)): string {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'
  let bits = 0
  let value = 0
  const keyBytes: number[] = []
  for (const char of secret.toUpperCase()) {
    const index = alphabet.indexOf(char)
    if (index < 0) continue
    value = (value << 5) | index
    bits += 5
    if (bits >= 8) {
      keyBytes.push((value >> (bits - 8)) & 0xff)
      bits -= 8
    }
  }
  const counter = Math.floor(timestampSeconds / 30)
  const counterBuffer = Buffer.alloc(8)
  counterBuffer.writeBigUInt64BE(BigInt(counter))
  const hash = createHmac('sha1', Buffer.from(keyBytes)).update(counterBuffer).digest()
  const offset = hash[19] & 0x0f
  const binary = ((hash[offset] & 0x7f) << 24) | (hash[offset + 1] << 16) | (hash[offset + 2] << 8) | hash[offset + 3]
  return String(binary % 1_000_000).padStart(6, '0')
}

export const adminTotpSecret =
  process.env.E2E_ADMIN_TOTP_SECRET ?? 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'

/**
 * WhatsApp number seeded for E2E citizens (mirrors E2eSeeder::citizenWaNumber).
 * It is the project owner's number so OTP flows can never target a stranger.
 * Keep queue_worker paused during E2E runs (see README) so no OTP is really
 * sent to it either.
 */
export const citizenWaNumber =
  process.env.E2E_CITIZEN_WA_NUMBER ?? '6282158935167'

export async function loginAsAdmin(
  page: Page,
  credentials: { nip: string; password: string } = admin,
): Promise<void> {
  await page.goto(`${adminBase}/login`)
  await page.getByPlaceholder(/18 digit NIP/i).fill(credentials.nip)
  await page.getByPlaceholder(/kata sandi/i).fill(credentials.password)
  await page.getByRole('button', { name: /masuk ke sistem/i }).click()

  // MFA challenge: complete it with the seeded deterministic TOTP secret.
  // The backend rejects replayed timesteps, so a second login inside the
  // same 30s window waits for the next window and retries once.
  const codeInput = page.getByPlaceholder(/masukkan kode 6 digit/i)
  const mfaVisible = await codeInput
    .waitFor({ state: 'visible', timeout: 5_000 })
    .then(() => true)
    .catch(() => false)

  if (mfaVisible) {
    for (let attempt = 0; attempt < 2; attempt++) {
      await codeInput.fill(totpCode(adminTotpSecret))
      await page.getByRole('button', { name: /verifikasi dan masuk/i }).click()
      const reachedDashboard = await page
        .waitForURL(new RegExp(`${adminPrefix}/dashboard$`), { timeout: 4_000 })
        .then(() => true)
        .catch(() => false)
      if (reachedDashboard) break
      const msIntoWindow = Date.now() % 30_000
      await page.waitForTimeout(30_500 - msIntoWindow)
    }
  }

  await expect(page).toHaveURL(new RegExp(`${adminPrefix}/dashboard$`))
  await expect(page.getByRole('heading', { name: /selamat datang/i })).toBeVisible()
}

export async function loginAsRegionalAdmin(page: Page): Promise<void> {
  await loginAsAdmin(page, regionalAdmin)
}
