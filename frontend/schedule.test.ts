import { test } from 'node:test'
import assert from 'node:assert/strict'
import { available, dateLabel, type Machine, type Schedule } from './schedule.ts'

const machine: Machine = { code: 'A', name: 'Router', detail: '', busy: [12], mine: [] }
const board: Schedule = {
  maxHours: 3,
  open: 9,
  close: 18,
  days: [],
  day: '',
  csrf: '',
  machines: [machine],
}

test('duration is bounded by the next booking, daily close and the workshop limit', () => {
  assert.equal(available(machine, 10, board), 2)
  assert.equal(available(machine, 12, board), 0)
  assert.equal(available(machine, 13, board), 3)
  assert.equal(available(machine, 17, board), 1)
})

test('dates use the workshop clock even across a year boundary', () => {
  assert.equal(dateLabel('2027-01-01', { weekday: 'long' }), 'Friday')
})
