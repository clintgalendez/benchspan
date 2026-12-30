# 2. Discrete hours and a seven-day window

Accepted for v1

The workshop takes advance reservations for tomorrow through seven days from today in UTC. Visitors choose one to three consecutive whole hours within 09:00–18:00. A single clock and no same-day scheduling avoid ambiguous daylight-saving times and partially elapsed slots. A local calendar would require a workshop time zone and explicit DST rules.

Use a row per occupied hour. The primary key on day, machine and hour makes overlap a database constraint, even for writers on different servers. One booking UUID ties adjacent hours together for cancellation. Transactions make a multi-hour insert atomic. This costs up to three rows per booking and rules out arbitrary minute ranges. A free interval has no rows.

Keep fixtures synthetic and seed only an empty workshop. Restarting the application must never restore a booking someone released or change the schedule underneath a session.
