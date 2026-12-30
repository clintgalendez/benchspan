export interface Reservation {
  booking: string
  machine: string
  start: number
  hours: number
}

export interface Machine {
  code: string
  name: string
  detail: string
  busy: number[]
  mine: Reservation[]
}

export interface Schedule {
  day: string
  days: string[]
  open: number
  close: number
  maxHours: number
  csrf: string
  machines: Machine[]
}

export function time(hour: number): string {
  return String(hour).padStart(2, '0') + ':00'
}

export function dateLabel(day: string, format: Intl.DateTimeFormatOptions): string {
  return new Date(day + 'T00:00:00Z').toLocaleDateString('en-GB', { ...format, timeZone: 'UTC' })
}

export function available(machine: Machine, start: number, schedule: Schedule): number {
  let hours = 0
  while (
    hours < schedule.maxHours &&
    start + hours < schedule.close &&
    !machine.busy.includes(start + hours)
  ) {
    hours++
  }
  return hours
}
