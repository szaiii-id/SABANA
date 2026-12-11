import { expect, test, type Page } from '@playwright/test'
import { citizen } from './helpers'

async function expectNoUnnamedControls(page: Page): Promise<void> {
  const report = await page.evaluate(() => {
    const controls = Array.from(
      document.querySelectorAll('button, input, select, textarea, a[href]'),
    )

    return controls
      .filter((element) => {
        const ariaLabel = element.getAttribute('aria-label')?.trim()
        const title = element.getAttribute('title')?.trim()
        const text = (element.textContent ?? '').trim()
        const labelled =
          element instanceof HTMLInputElement ||
          element instanceof HTMLSelectElement ||
          element instanceof HTMLTextAreaElement
            ? Boolean(
                element.labels?.length ||
                  element.getAttribute('aria-labelledby') ||
                  ariaLabel,
              )
            : true

        return !labelled && !ariaLabel && !title && !text
      })
      .map((element) => element.outerHTML.slice(0, 160))
  })

  expect(report, `Kontrol tanpa nama aksesibel: ${report.join('\n')}`).toEqual([])
}

test.describe('Accessibility', () => {
  test('bahasa dokumen sesuai konten dan kontrol punya nama aksesibel', async ({ page }) => {
    await page.goto('/login')

    await expect(page.locator('html')).toHaveAttribute('lang', 'id')
    await expectNoUnnamedControls(page)

    await expect(page.locator('#nik-input')).toBeVisible()
    await expect(page.locator('#pin-input')).toBeVisible()
  })

  test('form login dapat disubmit hanya dengan keyboard', async ({ page }) => {
    await page.goto('/login')

    await page.locator('#nik-input').fill(citizen.nik)
    await page.locator('#pin-input').fill(citizen.pin)
    await page.locator('#pin-input').press('Enter')

    await expect(page).toHaveURL(/\/dashboard$/)
  })

  test('gambar dekoratif tidak mengganggu pembaca layar', async ({ page }) => {
    await page.goto('/')

    const imagesWithoutAlt = await page.evaluate(() =>
      Array.from(document.querySelectorAll('img'))
        .filter((image) => !image.hasAttribute('alt'))
        .map((image) => image.getAttribute('src') ?? ''),
    )

    expect(imagesWithoutAlt).toEqual([])
  })
})
