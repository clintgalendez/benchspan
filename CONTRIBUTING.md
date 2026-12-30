# Contributing to Benchspan

Use synthetic examples and reproduce a problem with the smallest possible schedule. For a timing bug, include the machine, UTC date, hour ranges and response codes. Keep cookies, tokens, credentials and logs containing private data out of public issues.

1. Open an issue with a specific outcome and acceptance criteria.
2. Branch from current main using a name such as `fix/42-closing-hour`. Keep each PR focused on one issue.
3. Start the [seeded environment](README.md#quick-start). Run `./bin/verify` before opening a PR. The script uses its own databases. Never point database tests at application data.
4. Format PHP with `vendor/bin/pint` and client code with `npx prettier --write frontend e2e playwright.config.ts`. Include lockfile changes with any dependency update.
5. Write Conventional Commits. Explain a changed invariant in [the decisions directory](docs/decisions/) and document user-visible changes in the changelog.
6. Include `Closes #N` in the PR and record the commands run. Inspect the diff for private data, unintended generated files and unrelated changes. Wait for the required check, squash merge and delete the branch.

For scheduling changes, exercise adjacent and overlapping requests, a block ending at closing time and a cancellation from another session. For interface changes, try a phone width and the keyboard. Keep the demo banner explicit and check that the demo still works under a project subpath.
