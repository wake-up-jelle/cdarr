# TODO

## Authentication (match Sonarr/Radarr)

- Authentication modes in the UI: none, disabled for local addresses, and enabled (forms login with username and password).
- No open registration: the first-run setup creates the single user.
- Drop email verification and password reset by mail; cdarr doesn't send mail. Recover via the CLI or config instead.
- Drop the password-confirmation step in front of the Security page; changing the password already asks for the current one.

## Development environment

- Decide where Claude Code runs. The Boost MCP server only works inside the dev container.
- Sandbox Sonarr and Radarr in the dev compose project.
- GPU passthrough (`/dev/dri`) for hardware encoding.
- Test clip generator (`testdata/gen.sh`).
- CI: the kit's `tests.yml` runs on the host runner and its `composer setup` script still expects `.env`; run CI inside the dev image instead.

## Open decisions

- Logging.
- Encodes through the Laravel queue or a dedicated daemon.
