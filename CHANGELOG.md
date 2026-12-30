# Changelog

## [1.0.0](https://github.com/clintgalendez/benchspan/releases/tag/v1.0.0) · 2026-12-30

### Added

- Compare five workshop machines across seven dates and preview one to three contiguous hours. [Schedule API](https://github.com/clintgalendez/benchspan/pull/11) · [Board](https://github.com/clintgalendez/benchspan/pull/13)
- Reserve and release time in the originating browser. Competing submissions receive a conflict and an updated board. [Allocation](https://github.com/clintgalendez/benchspan/pull/12) · [Browser flow](https://github.com/clintgalendez/benchspan/pull/14)
- Start a seeded Compose stack, inspect a Kubernetes example and run a two-process contention test. [Packaging](https://github.com/clintgalendez/benchspan/pull/15) · [Verification](https://github.com/clintgalendez/benchspan/pull/16)
- Try a resettable, tab-local [Pages demo](https://github.com/clintgalendez/benchspan/pull/17).

### Known limits

Reservations use whole hours in UTC. Losing a session removes access to cancellation. The hosted preview has no shared database.
