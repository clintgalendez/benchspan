<script setup lang="ts">
import { computed, onMounted, ref, nextTick } from 'vue'
import { Blocks, RefreshCw, Clock3, Plus, Check, CalendarDays, ArrowUp } from '@lucide/vue'
import MachineDrawing from './MachineDrawing.vue'
import { available, dateLabel, time, type Machine, type Schedule } from './schedule'
import * as api from './api'
import * as demo from './demo'

import './font.css'
import './style.css'

const isDemo = import.meta.env.MODE === 'demo'
const { load, save } = isDemo ? demo : api

const schedule = ref<Schedule>()
const selected = ref<Machine>()
const start = ref(9)
const duration = ref(1)
const pending = ref(false)
const error = ref('')
const inspector = ref<HTMLElement>()
const origin = ref<HTMLButtonElement | null>(null)
function firstSlot() {
  return document.querySelector<HTMLButtonElement>('.slot:enabled')
}
const hours = computed(() => {
  const board = schedule.value
  return board ? Array.from({ length: board.close - board.open }, (_, i) => i + board.open) : []
})
const maximum = computed(() =>
  selected.value && schedule.value ? available(selected.value, start.value, schedule.value) : 0,
)

function preview(machine: Machine, hour: number) {
  return (
    selected.value?.code === machine.code &&
    hour >= start.value &&
    hour < start.value + duration.value
  )
}

function choose(machine: Machine, hour: number, event?: MouseEvent) {
  selected.value = machine
  start.value = hour
  duration.value = 1
  origin.value = event?.currentTarget as HTMLButtonElement | null
  if (event && window.matchMedia('(max-width: 960px)').matches) {
    nextTick(() => inspector.value?.focus())
  }
}

const message = ref('')
const confirming = ref('')
const notice = ref<HTMLElement>()
const mine = computed(
  () =>
    schedule.value?.machines.flatMap((machine) =>
      machine.mine.map((item) => ({ ...item, name: machine.name })),
    ) ?? [],
)

async function submit(booking?: string) {
  const board = schedule.value
  if (!board || pending.value || (!booking && !selected.value)) return
  pending.value = true
  error.value = ''
  message.value = ''
  confirming.value = ''
  try {
    await save(
      board.csrf,
      booking ?? {
        machine: selected.value!.code,
        day: board.day,
        start: start.value,
        hours: duration.value,
      },
    )
    pending.value = false
    await refresh(board.day)
    message.value = booking ? 'Reservation released.' : 'Reservation saved.'
  } catch (e) {
    pending.value = false
    if (e instanceof api.BookingError && e.status === 409) await refresh(board.day)
    error.value =
      e instanceof api.BookingError
        ? e.message
        : 'Could not confirm the change. Refresh to check your bookings.'
  }
  await nextTick()
  notice.value?.focus()
}

async function refresh(day?: string) {
  if (pending.value) return
  pending.value = true
  confirming.value = ''
  message.value = ''
  error.value = ''
  try {
    const data = await load(day)
    schedule.value = data
    const previous = data.machines.find((m) => m.code === selected.value?.code)
    selected.value = undefined
    if (previous && !previous.busy.includes(start.value)) {
      choose(previous, start.value)
    } else {
      for (const machine of data.machines) {
        const first = hours.value.find((hour) => !machine.busy.includes(hour))
        if (first !== undefined) {
          choose(machine, first)
          break
        }
      }
    }
  } catch {
    error.value = 'Could not load the schedule. Check your connection and refresh.'
  } finally {
    pending.value = false
  }
}

function resetDemo() {
  demo.reset()
  selected.value = undefined
  refresh()
}

onMounted(() => refresh())
</script>

<template>
  <header>
    <div class="wrap mast">
      <strong class="brand"><Blocks :size="29" aria-hidden="true" /> Benchspan</strong>
      <div class="zone"><Clock3 :size="17" aria-hidden="true" /> Workshop time <b>UTC</b></div>
    </div>
  </header>
  <main class="wrap">
    <div v-if="isDemo" class="demo">
      <span><b>Interactive demo</b> · Bookings stay in this tab.</span>
      <button :disabled="pending" @click="resetDemo">Reset demo</button>
    </div>
    <div class="heading">
      <div>
        <h1>Workshop schedule</h1>
        <p>Pick an open hour to reserve a machine.</p>
      </div>
      <button class="refresh" :disabled="pending" @click="refresh(schedule?.day)">
        <RefreshCw :size="16" aria-hidden="true" /> Refresh
      </button>
    </div>
    <div ref="notice" tabindex="-1" class="notice">
      <div v-if="message" role="status" class="success">{{ message }}</div>
      <div v-if="error" role="alert">
        {{ error }} <button @click="refresh()">Reload week</button>
      </div>
    </div>
    <p v-if="!schedule && pending" role="status">Loading the workshop…</p>
    <div v-if="schedule" class="workspace" :aria-busy="pending">
      <section aria-label="Availability">
        <nav aria-label="Reservation dates">
          <button
            v-for="day in schedule.days"
            :key="day"
            :aria-pressed="schedule.day === day"
            :disabled="pending"
            :aria-label="dateLabel(day, { dateStyle: 'full' })"
            @click="refresh(day)"
          >
            {{ dateLabel(day, { weekday: 'short' }) }}
            <strong>{{ dateLabel(day, { day: 'numeric', month: 'short' }) }}</strong>
          </button>
        </nav>
        <section v-if="mine.length" class="reservations" aria-label="Your reservations">
          <h2>
            Your reservations for {{ dateLabel(schedule.day, { day: 'numeric', month: 'short' }) }}
          </h2>
          <div v-for="item in mine" :key="item.booking" class="reservation">
            <div>
              <strong>{{ item.name }}</strong> {{ time(item.start) }} –
              {{ time(item.start + item.hours) }} UTC
            </div>
            <div v-if="confirming === item.booking">
              <button :disabled="pending" @click="confirming = ''">Keep</button>
              <button class="cancel" :disabled="pending" @click="submit(item.booking)">
                Release time
              </button>
            </div>
            <button
              v-else
              :aria-label="'Cancel ' + item.name + ' at ' + time(item.start)"
              :disabled="pending"
              @click="confirming = item.booking"
            >
              Cancel
            </button>
          </div>
        </section>
        <div class="board">
          <div class="row ruler" aria-hidden="true">
            <span>Equipment</span><span v-for="h in hours" :key="h">{{ time(h) }}</span>
          </div>
          <div
            v-for="machine in schedule.machines"
            :key="machine.code"
            class="row"
            :class="{ active: selected?.code === machine.code }"
            role="group"
            :aria-label="machine.name"
          >
            <div class="label">
              <MachineDrawing :code="machine.code" />
              <div>
                <h2>{{ machine.name }}</h2>
                <small>{{ machine.detail }}</small>
              </div>
            </div>
            <button
              v-for="h in hours"
              :key="h"
              class="slot"
              :class="{ busy: machine.busy.includes(h) }"
              :disabled="pending || machine.busy.includes(h)"
              :aria-label="
                machine.name + ', ' + time(h) + (machine.busy.includes(h) ? ', booked' : ', open')
              "
              :aria-pressed="preview(machine, h)"
              @click="choose(machine, h, $event)"
            >
              <template v-if="!machine.busy.includes(h)">
                <Check v-if="preview(machine, h)" :size="18" aria-hidden="true" />
                <Plus v-else :size="15" aria-hidden="true" />
              </template>
              <span>{{ time(h).slice(0, 2) }}</span>
            </button>
          </div>
          <div class="legend">
            <span><i /> Open</span><span><i class="busy" /> Booked</span
            ><span><i class="chosen" /> Selected</span>
          </div>
        </div>
      </section>
      <aside ref="inspector" tabindex="-1" aria-label="Reservation preview">
        <template v-if="selected">
          <div class="blueprint">
            <span>{{ selected.code }}</span><MachineDrawing :code="selected.code" />
          </div>
          <div class="details">
            <h2>{{ selected.name }}</h2>
            <p>{{ selected.detail }}</p>
            <div class="summary" aria-live="polite">
              <div>
                <CalendarDays :size="18" aria-hidden="true" />{{
                  dateLabel(schedule.day, { dateStyle: 'full' })
                }}
              </div>
              <div>
                <Clock3 :size="18" aria-hidden="true" />{{ time(start) }} –
                {{ time(start + duration) }} UTC
              </div>
            </div>
            <fieldset>
              <legend>Duration</legend>
              <button
                v-for="n in schedule.maxHours"
                :key="n"
                :aria-pressed="duration === n"
                :disabled="n > maximum || pending"
                @click="duration = n"
              >
                {{ n }} {{ n === 1 ? 'hour' : 'hours' }}
              </button>
            </fieldset>
            <button class="ts-button" :disabled="pending" @click="submit()">Reserve machine</button>
            <p class="note">Manage bookings in this browser session.</p>
            <button class="back" @click="(origin ?? firstSlot())?.focus()">
              <ArrowUp :size="16" aria-hidden="true" /> Back to schedule
            </button>
          </div>
        </template>
        <p v-else class="details">No hours left on this date. Try another day.</p>
      </aside>
    </div>
  </main>
</template>
