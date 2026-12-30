import type { Schedule } from './schedule'

export async function load(day?: string): Promise<Schedule> {
  const result = await fetch('/api/schedule' + (day ? '?day=' + encodeURIComponent(day) : ''), {
    headers: { Accept: 'application/json' },
  })
  if (!result.ok) throw new Error('Schedule unavailable')
  return result.json()
}
