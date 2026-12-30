import fixtures from '../database/workshop.json'
import { available, type Reservation, type Schedule } from './schedule'
import { BookingError, type Draft } from './api'

const key = 'benchspan.demo.v1'
type LocalReservation = Reservation & { day: string }

function bookings(): LocalReservation[] {
  return JSON.parse(sessionStorage.getItem(key) ?? '[]')
}

export async function load(requested?: string): Promise<Schedule> {
  const today = new Date()
  const anchorKey = key + '.start'
  const anchor = sessionStorage.getItem(anchorKey)
  const first = anchor ? new Date(anchor) : today
  if (!anchor) sessionStorage.setItem(anchorKey, first.toISOString())
  const days = Array.from({ length: 7 }, (_, i) =>
    new Date(first.getTime() + (i + 1) * 86400000).toISOString().slice(0, 10),
  )
  const day = requested ?? days[0]!
  if (!days.includes(day)) throw new BookingError(422)
  const open = 9,
    close = 18
  const local = bookings()
  const machines = fixtures
    .map(({ hours, ...machine }) => {
      const mine = local.filter((b) => b.machine === machine.code && b.day === day)
      const occupied = hours.flatMap((block) =>
        Array.from({ length: block[1]! }, (_, i) => block[0]! + i),
      )
      const busy = occupied.map((h) => (days.indexOf(day) % 2 === 0 ? h : close - 1 - (h - open)))
      for (const item of mine) {
        for (let i = 0; i < item.hours; i++) busy.push(item.start + i)
      }
      return { ...machine, busy, mine }
    })
    .sort((a, b) => a.name.localeCompare(b.name))
  return { day, days, open, close, maxHours: 3, machines, csrf: '' }
}

export async function save(_csrf: string, change: Draft | string): Promise<void> {
  const saved = bookings()
  if (typeof change === 'string') {
    sessionStorage.setItem(key, JSON.stringify(saved.filter((b) => b.booking !== change)))
    return
  }
  const board = await load(change.day)
  const machine = board.machines.find((m) => m.code === change.machine)
  if (!machine || available(machine, change.start, board) < change.hours)
    throw new BookingError(409)
  saved.push({ ...change, booking: crypto.randomUUID() })
  sessionStorage.setItem(key, JSON.stringify(saved))
}

export function reset() {
  sessionStorage.removeItem(key)
  sessionStorage.removeItem(key + '.start')
}
