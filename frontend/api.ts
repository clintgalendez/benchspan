import type { Schedule } from './schedule'

export async function load(day?: string): Promise<Schedule> {
  const result = await fetch('/api/schedule' + (day ? '?day=' + encodeURIComponent(day) : ''), {
    headers: { Accept: 'application/json' },
  })
  if (!result.ok) throw new Error('Schedule unavailable')
  return result.json()
}

export interface Draft {
  machine: string
  start: number
  hours: number
  day: string
}

export class BookingError extends Error {
  readonly status: number

  constructor(status: number) {
    super(
      status === 409
        ? 'That time was already booked. Select another opening.'
        : status === 429
          ? 'Too many requests. Wait a minute and try again.'
          : status === 419
            ? 'Your session expired. Refresh before reserving again.'
            : status === 422
              ? 'This time is outside the booking window. Reload the week.'
              : 'Could not confirm the change. Refresh to check your bookings.',
    )
    this.status = status
  }
}

export async function save(csrf: string, change: Draft | string): Promise<void> {
  const cancel = typeof change === 'string'
  const result = await fetch('/api/bookings' + (cancel ? '/' + change : ''), {
    method: cancel ? 'DELETE' : 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrf,
    },
    body: cancel ? undefined : JSON.stringify(change),
  })
  if (!result.ok) throw new BookingError(result.status)
}
