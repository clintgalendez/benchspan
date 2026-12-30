# 1. One workshop and one deployable application

Accepted for v1

A shared workshop has a small, concrete coordination problem. Someone looking at an open machine can lose it before pressing Reserve. This gives us a meaningful database invariant and an interaction that must recover from stale information.

Keep Laravel and a Vue client on one origin so ordinary session cookies and CSRF protection work. Use strict TypeScript for the JavaScript client and Node for compilation and browser tests. MySQL owns the schedule. Redis stores transient state shared across web processes. A queue or a separate API service would add an operational dependency without shortening this synchronous flow.

Prioritize web correctness and the database invariant, then interaction design and repeatable reviews. Keep orchestration as a deployment example. SQLite supports quick isolated tests. The required integration check uses MySQL and Redis because SQLite alone cannot establish the behavior of either service.
