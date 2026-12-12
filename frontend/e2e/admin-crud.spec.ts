import { expect, test, type Page } from '@playwright/test'
import { adminBase, loginAsAdmin } from './helpers'

/** Dismiss the "Berhasil!" success modal when present (it overlays the page).
 *  The modal animates in after the save call, so wait for it briefly instead
 *  of checking visibility once. */
async function dismissSuccessModal(page: Page): Promise<void> {
  const close = page.getByRole('dialog').getByRole('button', { name: 'Tutup' })
  try {
    await close.waitFor({ state: 'visible', timeout: 8_000 })
    await close.click()
  } catch {
    // No success modal for this action (toast-only flow) — nothing to dismiss.
  }
}

function programCard(page: Page, name: string) {
  return page
    .locator('div.rounded-3xl')
    .filter({ has: page.getByRole('heading', { name }) })
    .last()
}

test.describe('Admin CRUD penuh (E2E)', () => {
  test.setTimeout(240_000)
  test('program: buat, edit, tutup, buka kembali, duplikat', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/programs`)
    await expect(page.getByRole('heading', { name: /manajemen program|program bantuan/i }).first()).toBeVisible()

    // Unique per run: reseeding does not delete UI-created programs.
    const stamp = String(Date.now()).slice(-6)
    const programName = `Program E2E ${stamp}`
    const editedName = `Program E2E Diubah ${stamp}`

    await page.getByRole('button', { name: /tambah program/i }).first().click()
    await page.getByLabel('Nama program').fill(programName)
    await page.getByLabel('Status program').selectOption('active')
    await page.getByLabel('Kuota total penerima').fill('25')
    await page.getByLabel('Deskripsi program').fill('Deskripsi program E2E untuk pengujian CRUD penuh di browser.')
    await page.getByLabel('Tanggal mulai program').fill('2026-12-01')
    await page.getByLabel('Tanggal selesai program').fill('2027-01-31')
    await page.getByLabel('Nilai bantuan per penerima').fill('150000')
    await page.getByRole('button', { name: /simpan program/i }).click()
    await dismissSuccessModal(page)

    await expect(page.getByText(programName).first()).toBeVisible()

    // Edit nama program.
    await programCard(page, programName).getByRole('button', { name: 'Edit' }).click()
    const nameInput = page.getByLabel('Nama program')
    await nameInput.fill(editedName)
    await page.getByRole('button', { name: /simpan program/i }).click()
    await dismissSuccessModal(page)
    await expect(page.getByText(editedName).first()).toBeVisible()

    // Tutup lalu buka kembali.
    await programCard(page, editedName).getByRole('button', { name: 'Tutup' }).click()
    await page.getByRole('button', { name: /ya, nonaktifkan/i }).click()
    await expect(page.getByText(/program berhasil ditutup/i)).toBeVisible()
    await dismissSuccessModal(page)

    await programCard(page, editedName).getByRole('button', { name: 'Buka' }).click()
    await expect(page.getByText(/program berhasil dibuka kembali/i)).toBeVisible()
    await dismissSuccessModal(page)

    // Duplikat.
    await programCard(page, editedName).getByRole('button', { name: 'Duplikat' }).click()
    await expect(page.getByText(/program berhasil diduplikasi/i)).toBeVisible()
    await dismissSuccessModal(page)
  })

  test('akun: buat pegawai kabupaten, nonaktifkan, aktifkan kembali', async ({ page }) => {
    await loginAsAdmin(page)
    await page.goto(`${adminBase}/accounts`)
    await expect(page.getByRole('heading', { name: /manajemen akun/i })).toBeVisible()

    await page.getByRole('button', { name: /tambah pegawai/i }).click()

    // Unique per run: reseeding does not delete UI-created accounts.
    const suffix = String(Date.now()).slice(-6)
    const uniqueName = `E2E Pegawai ${suffix}`
    await page.getByPlaceholder('198501012010011001').fill(`198501012010${suffix}`)
    await page.getByPlaceholder('Nama lengkap pegawai').fill(uniqueName)
    await page.getByPlaceholder(/minimal 8 karakter/i).fill('E2EPegawai123!')

    // Selects have no aria-labels: the modal renders role first, then the
    // cascading region selects (regency for role=regency_admin).
    const dialog = page.getByRole('dialog')
    await dialog.locator('select').nth(0).selectOption('regency_admin')
    await dialog.locator('select').nth(1).selectOption('6301')

    await page.getByRole('button', { name: /simpan akun/i }).click()
    await dismissSuccessModal(page)
    // Mobile (<md) renders accounts as cards with aria-labelled buttons;
    // desktop keeps the table with title-only icon buttons.
    const isMobile = (page.viewportSize()?.width ?? 1280) < 768
    const row = isMobile
      ? page.locator('article', { hasText: uniqueName }).first()
      : page.locator('tr', { hasText: uniqueName }).first()
    const byAction = (label: string) =>
      isMobile ? row.getByRole('button', { name: new RegExp(label, 'i') }) : row.getByTitle(label)
    await expect(row).toBeVisible()

    await byAction('Nonaktifkan').click()
    await page.getByRole('button', { name: /ya, nonaktifkan/i }).click()
    await expect(byAction('Aktifkan')).toBeVisible()

    // A success modal overlays the page after each account action.
    await dismissSuccessModal(page)

    await byAction('Aktifkan').click()
    await expect(byAction('Nonaktifkan')).toBeVisible()
    await dismissSuccessModal(page)
  })
})
