import { expect, test } from '@playwright/test'

test('two visitors see different ownership and recover from stale availability', async ({
  page,
  browser,
}) => {
  const visitor = await browser.newPage()
  await Promise.all([page.goto('/'), visitor.goto('/')])
  for (const client of [page, visitor]) {
    await client.getByRole('button', { name: 'Laser cutter, 11:00, open' }).click()
    await client.getByRole('button', { name: '2 hours' }).click()
    await expect(client.getByText('11:00 – 13:00 UTC')).toBeVisible()
  }
  await page.getByRole('button', { name: 'Reserve machine' }).click()
  await expect(page.getByText('Reservation saved.')).toBeVisible()
  await page.reload()
  await expect(page.getByRole('button', { name: 'Cancel Laser cutter at 11:00' })).toBeVisible()
  await visitor.getByRole('button', { name: 'Reserve machine' }).click()
  await expect(visitor.getByRole('alert')).toContainText('already booked')
  await expect(visitor.getByRole('button', { name: /Cancel Laser/ })).toHaveCount(0)
  await expect(visitor.getByRole('button', { name: 'Laser cutter, 11:00, booked' })).toBeDisabled()
  await visitor.close()
  await page.getByRole('button', { name: 'Cancel Laser cutter at 11:00' }).click()
  await page.getByRole('button', { name: 'Release time' }).click()
  await expect(page.getByRole('button', { name: 'Laser cutter, 12:00, open' })).toBeEnabled()
})

test('a phone keyboard can select and return to the same time', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 780 })
  await page.goto('/')
  const slot = page.getByRole('button', { name: 'CNC router, 17:00, open' })
  await slot.press('Enter')
  await expect(page.getByRole('complementary')).toBeFocused()
  await expect(page.getByRole('button', { name: '2 hours' })).toBeDisabled()
  await page.getByRole('button', { name: 'Back to schedule' }).press('Enter')
  await expect(slot).toBeFocused()
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(375)
  const second = page.getByRole('navigation').getByRole('button').nth(1)
  await second.click()
  await expect(second).toHaveAttribute('aria-pressed', 'true')
  await expect(page.getByRole('button', { name: 'Laser cutter, 09:00, open' })).toBeEnabled()
})

test('an untrusted write without a CSRF token fails before validation', async ({ request }) => {
  const response = await request.post('/api/bookings', {
    data: {},
    headers: { Accept: 'application/json' },
  })
  expect(response.status()).toBe(419)
})

test('a failed load offers a working retry', async ({ page }) => {
  await page.route('**/api/schedule', (route) => route.abort(), { times: 1 })
  await page.goto('/')
  await expect(page.getByRole('alert')).toContainText('Could not load')
  await page.getByRole('button', { name: 'Reload week' }).click()
  await expect(page.getByRole('navigation').getByRole('button')).toHaveCount(7)
})
