# TODO

## Authentication (match Sonarr/Radarr)

- Authentication modes in the UI: none, disabled for local addresses, and enabled (forms login with username and password).
- No open registration: the first-run setup creates the single user.
- Drop email verification and password reset by mail; cdarr doesn't send mail. Recover via the CLI or config instead.
- Drop the password-confirmation step in front of the Security page; changing the password already asks for the current one.

## Development environment

- Sandbox Sonarr and Radarr in the dev compose project.
- GPU passthrough (`/dev/dri`) for hardware encoding.
- Test clip generator (`testdata/gen.sh`).
- CI: the kit's `tests.yml` runs on the host runner and its `composer setup` script still expects `.env`; run CI inside the dev image instead.

## Logging (match Sonarr/Radarr)

- System → Events: log entries in a separate SQLite file (`/config/logs.sqlite`) via a small Monolog handler, pruned on a schedule.
- System → Log Files: list, view and download the daily files in `/config/log/cdarr/`.
- Log level as a setting under Settings → General (default Info).
- Encode output (ffmpeg command, progress, stderr) stored per job, not in the app log.

## Open decisions

- Encodes through the Laravel queue or a dedicated daemon.
