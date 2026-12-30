import { expect, test, type APIRequestContext } from '@playwright/test'
import type { Schedule } from '../frontend/schedule'

async function snapshot(client: APIRequestContext): Promise<Schedule> {
  const response = await client.get('/api/schedule')
  expect(response.status()).toBe(200)
  return response.json()
}

test('overlapping writes on independent servers commit exactly one complete interval', async ({
  playwright,
}) => {
  const clients = await Promise.all(
    [8712, 8713].map((port) =>
      playwright.request.newContext({ baseURL: 'http://127.0.0.1:' + port }),
    ),
  )
  const machine = 'DP-04'
  const before = await Promise.all(clients.map(snapshot))
  const original = before[0]!.machines.find((m) => m.code === machine)!.busy
  expect(original).toEqual([13, 14])
  const responses = await Promise.all(
    clients.map((client, index) =>
      client.post('/api/bookings', {
        headers: { 'X-CSRF-TOKEN': before[index]!.csrf, Accept: 'application/json' },
        data: { machine, day: before[index]!.day, start: 9 + index, hours: 2 },
      }),
    ),
  )
  expect(responses.map((r) => r.status()).sort()).toEqual([201, 409])
  const winner = responses.findIndex((response) => response.status() === 201)
  const { booking } = await responses[winner]!.json()
  const after = await Promise.all(clients.map(snapshot))
  for (const [index, board] of after.entries()) {
    const drill = board.machines.find((m) => m.code === machine)!
    expect(drill.busy).toEqual([9 + winner, 10 + winner, ...original])
    expect(drill.mine).toEqual(
      index === winner ? [{ machine, booking, start: 9 + winner, hours: 2 }] : [],
    )
  }

  const cancel = await clients[winner]!.delete('/api/bookings/' + booking, {
    headers: { 'X-CSRF-TOKEN': before[winner]!.csrf },
  })
  expect(cancel.status()).toBe(204)
  const restored = await snapshot(clients[1 - winner]!)
  expect(restored.machines.find((m) => m.code === machine)!.busy).toEqual(original)
  await Promise.all(clients.map((client) => client.dispose()))
})
