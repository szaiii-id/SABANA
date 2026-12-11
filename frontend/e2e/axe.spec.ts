import { expect, test, type Page } from '@playwright/test'
import AxeBuilder from '@axe-core/playwright'
import { adminBase, loginAsCitizen } from './helpers'

/**
 * Automated axe audits (WCAG 2.2 AA) for the key public surfaces.
 * Critical/serious violations fail the suite; moderate/minor findings are
 * reported in the test output as a tracked backlog, not hidden.
 */
async function expectNoSeriousViolations(page: Page, label: string) {
  // Let entrance animations settle at full opacity; contrast is judged at rest.
  await page.waitForTimeout(1_200)
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
    .analyze()

  const serious = results.violations.filter(
    (v) => v.impact === 'critical' || v.impact === 'serious',
  )
  const other = results.violations.filter(
    (v) => v.impact !== 'critical' && v.impact !== 'serious',
  )

  if (other.length > 0) {
    console.log(
      `[axe:${label}] ${other.length} moderate/minor violation type(s) (backlog, non-blocking): ` +
        other.map((v) => `${v.id} (${v.impact}, ${v.nodes.length} node(s))`).join(', '),
    )
  }

  expect(
    serious,
    `Serious/critical axe violations on ${label}: ` +
      serious.map((v) => `${v.id} (${v.impact}, ${v.nodes.length} node(s))`).join(', '),
  ).toEqual([])
}

test.describe('Axe WCAG 2.2 AA audits', () => {
  test('beranda publik', async ({ page }) => {
    await page.goto('/')
    await expect(page.getByRole('heading', { name: /keadilan/i }).first()).toBeVisible()
    await expectNoSeriousViolations(page, 'beranda')
  })

  test('login warga', async ({ page }) => {
    await page.goto('/login')
    await expectNoSeriousViolations(page, 'login warga')
  })

  test('registrasi warga', async ({ page }) => {
    await page.goto('/register')
    await expectNoSeriousViolations(page, 'registrasi')
  })

  test('login admin', async ({ page }) => {
    await page.goto(`${adminBase}/login`)
    await expectNoSeriousViolations(page, 'login admin')
  })

  test('dashboard warga setelah login', async ({ page }) => {
    await loginAsCitizen(page)
    await expectNoSeriousViolations(page, 'dashboard warga')
  })
})
