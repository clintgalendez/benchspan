# 3. Session ownership for a shared workshop

Accepted for v1

Only the browser session that reserved an interval can release it. Store a one-way digest of the session ID on its hours and return a booking UUID only to that session. A missing booking and someone else's booking both yield 404. Seeded hours have no owner. The session cookie stays HTTP-only. Laravel's web middleware checks writes, the schedule supplies a CSRF token and its personalized response is private and uncacheable.

Use Redis for sessions and write throttling. Limit writes per IP to reduce accidental repetition. A shared network can hit this limit, and it does not prevent deliberate hoarding. Structured events carry scheduling fields without a cookie, token or owner digest.

This design needs no email or directory. Losing the cookie or the Redis session loses cancellation access, even though the reservation persists. A public service would need authenticated members, recovery and staff controls before accepting real bookings.
