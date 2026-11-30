# TODO

## Authentication (match Sonarr/Radarr)

- API key in Settings → General → Security, shown and regenerable; needed for webhooks.
- OIDC as an authentication method.
- Hide "Log out" when the request was let in without logging in (local address or External).

## Development environment

- Sandbox Sonarr and Radarr in the dev compose project.
- GPU passthrough (`/dev/dri`) for hardware encoding.
- Test clip generator (`testdata/gen.sh`).
- CI: the kit's `tests.yml` runs on the host runner and its `composer setup` script still expects `.env`; run CI inside the dev image instead.

## Logging (match Sonarr/Radarr)

- System → Events: log entries in a separate SQLite file (`/config/logs.sqlite`) via a small Monolog handler, pruned on a schedule.
- System → Log Files: list, view and download the daily files in `/config/log/`.
- Log level as a setting under Settings → General (default Info).
- Encode output (ffmpeg command, progress, stderr) stored per job, not in the app log.

## Open decisions

- Encodes through the Laravel queue or a dedicated daemon.
