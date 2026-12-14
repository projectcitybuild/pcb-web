# Docker deployment

## Development setup

Local development uses `.docker/compose.yaml` with `.docker/compose.dev.yaml` as an override. The development file adds source-code mounts and development tools.

CI builds the PHP-FPM and nginx images without source-code mounts and pushes them to `ghcr.io/projectcitybuild/pcb-web`, tagged with the commit SHA (`<sha>-fpm` and `<sha>-nginx`).

## Production deployment

Production is deployed by [pcb-infra](https://github.com/projectcitybuild/pcb-infra), not by this repository. `.github/workflows/deploy-production.yml` runs manually and:

1. Builds the images, or resolves the existing tag's digest when `image-tag` is provided.
2. Creates the version tag and GitHub Release.
3. Dispatches `deploy-web.yml` in `projectcitybuild/pcb-infra` with the digest-pinned PHP-FPM image (`web_fpm_image`), the digest-pinned nginx image (`web_nginx_image`), and the source commit SHA (`source_commit`), then waits for that run. The job fails if the deployment fails.

### Setup

1. Install a GitHub App on `projectcitybuild/pcb-infra` with the Actions permission set to read and write.
2. In the GitHub `production` environment, add the variable `PCB_INFRA_APP_ID` and the secret `PCB_INFRA_APP_PRIVATE_KEY` for that app.
3. Make sure pcb-infra can read the `pcb-web` package in GHCR.
## Healthchecks.io

1. Create a regular heartbeat monitor named `Web - Redis Queue Worker`. Set the period to 5 minutes, the grace period to 2-3 minutes, and the timezone to UTC.
2. Create a regular heartbeat monitor named `Web - Daily Mail Canary`. Set the period to 24 hours, the grace period to 2-4 hours, and the timezone to UTC.
3. In deployment secrets, set `HEALTHCHECK_URL_QUEUE`, `HEALTHCHECK_URL_MAIL`, and `HEALTHCHECK_MAIL_TO`. Use a dedicated monitoring inbox for `HEALTHCHECK_MAIL_TO`.
4. Keep `HEALTHCHECK_MAIL_ENABLED=false` at first. Do not commit ping URLs or credentials.
5. After setup, enable the daily canary by setting `HEALTHCHECK_MAIL_ENABLED=true`.
