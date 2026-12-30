import { test, expect } from '@playwright/test'

test('the Pages build runs under a subpath and stores changes only in this tab', async ({
  page,
  context,
}) => {
  const url = 'http://127.0.0.1:8714/benchspan/'
  const calls: string[] = []
  context.on('request', (request) => calls.push(request.url()))
  await page.goto(url)
  await expect(page.getByText('Interactive demo')).toBeVisible()
  await page.getByRole('button', { name: 'Reserve machine' }).click()
  await expect(page.getByText('Reservation saved.')).toBeVisible()
  await page.reload()
  const cancel = page.getByRole('button', { name: /Cancel 3D printer/ })
  await expect(cancel).toBeVisible()
  const other = await context.newPage()
  await other.goto(url)
  await expect(other.getByRole('button', { name: '3D printer, 09:00, open' })).toBeEnabled()
  await page.getByRole('button', { name: 'Reset demo' }).click()
  await expect(cancel).toHaveCount(0)
  await expect(page.getByRole('button', { name: '3D printer, 09:00, open' })).toBeEnabled()
  expect(calls.every((call) => call.startsWith(url))).toBe(true)
})
