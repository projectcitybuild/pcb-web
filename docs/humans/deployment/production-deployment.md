# Docker deployment

Web runs as two containers, PHP-FPM and nginx, built from the same repository. This page covers how they're built locally, how production deploys them, and how the scheduled jobs report that they're still alive.

## Development setup

For local work, `.docker/compose.yaml` defines the services and `.docker/compose.dev.yaml` layers on top of it. The dev override mounts your source code into the containers and adds the development tools, so edits show up without rebuilding.

CI builds the same two images without the source mounts. It pushes them to `ghcr.io/projectcitybuild/pcb-web`, tagged with the commit SHA as `<sha>-fpm` and `<sha>-nginx`.

## Production deployment

Production isn't deployed from this repository. The [pcb-infra](https://github.com/projectcitybuild/pcb-infra) repo owns the deployment, and this repo only hands it the images to run.

`deploy-production.yml` is triggered manually and does four things:

1. Resolves the commit to deploy (the newest commit of `main`, or the one you pass as `image-tag`) and checks that it passed its tests. The later steps all use this commit, even if `main` moves in the meantime.
2. Builds the images from that commit, or reuses the existing images if you passed `image-tag`. Builds are pinned by digest, so pcb-infra always deploys exact images.
3. Creates a version tag and a GitHub Release, with release notes generated from the commits since the last tag.
4. Dispatches `deploy-web.yml` in pcb-infra with the two image digests and the source commit SHA, then waits for that run. If the deployment fails, this job fails too.

Passing `image-tag` is the way to promote an image that's already been built, for example to redeploy a known-good build without rebuilding it.

### Required checks

A deploy only continues if both of these runs succeeded:

- **Unit Tests** (`test.yml`): the run for the push of this exact commit to `main`. If you push several commits at once, GitHub only runs the tests for the last one, so only that commit can be deployed.
- **OpenAPI** (`test-openapi.yml`): the latest run for a push to `main` at or before this commit. This workflow only runs when a push changes a file that can affect the API, so a commit without its own run has the same API as the commit of that latest run.

If a run is still in progress, the deploy waits for up to 30 minutes. If a run failed, was cancelled or doesn't exist, the deploy stops before anything is built, tagged or released. The run summary shows the result of each check and links to its run. When a failure has nothing to do with the commit, re-run the failed jobs and deploy again.

In an emergency, tick `ignore-checks` to deploy anyway. The deploy then doesn't wait for the checks. The run summary records who used it and the state of each check at that moment.

### Cached configuration

The production PHP-FPM image also runs the queue workers and the scheduler. Each of these containers caches its configuration, routes and events when it starts, then runs its command. This has two effects:

- If the configuration is invalid, the container doesn't start, so the deploy fails and the previous release stays live. The container log shows the reason.
- A change to an environment variable only takes effect when the containers are recreated. Variables that you pass to `docker exec -e` don't change the configuration.

The development containers don't cache anything, so changes to `.env` and `config/` work immediately there.

### Setup

The dispatch step authenticates as a GitHub App, so the app has to exist before the first production deploy.

1. Install a GitHub App on `projectcitybuild/pcb-infra` with the Actions permission set to read and write.
2. In the `production` GitHub environment, add the variable `PCB_INFRA_GH_APP_CLIENT_ID` and the secret `PCB_INFRA_GH_APP_PRIVATE_KEY` for that app.
3. Make sure pcb-infra can read the `pcb-web` package in GHCR, since it pulls the images from there.

## Healthchecks.io

The scheduler and queue worker report to [Healthchecks.io](https://healthchecks.io) on a fixed cadence. If a ping stops arriving, Healthchecks alerts you, so a stalled scheduler or worker is noticed without anyone watching logs. The ping URLs are read from `HEALTHCHECK_URL_*` variables, defined in `config/healthcheck.php`.

| Monitor | Period | Pinged by | Variable |
| --- | --- | --- | --- |
| Scheduler | 15 minutes | `healthcheck:scheduler` | `HEALTHCHECK_URL_SCHEDULER` |
| Queue worker | 5 minutes | `QueueWorkerHeartbeatJob` | `HEALTHCHECK_URL_QUEUE` |
| Mail canary | 24 hours | `MailCanaryJob` | `HEALTHCHECK_URL_MAIL` |

The queue worker monitor covers every queue. Workers record that they're alive each time they look for a job, and the ping is only sent if all of them were seen recently. If one is missing, the ping is held back and the application log names the queue. You're alerted within about 15 minutes of a worker stopping, or about 75 minutes for the long-running queue, because its jobs can take an hour.

Each heartbeat monitor needs a grace period a little longer than its cadence, so a single slow run doesn't page you.

### Setup

1. Create a regular heartbeat monitor for each row in the table. Use UTC as the timezone. Set the grace period to 2 to 3 minutes for the 5 and 15 minute monitors, and 2 to 4 hours for the daily mail canary.
2. Put the ping URLs in the deployment secrets as `HEALTHCHECK_URL_SCHEDULER`, `HEALTHCHECK_URL_QUEUE`, and `HEALTHCHECK_URL_MAIL`. Keep them out of the repository.
3. The mail canary sends a real email, so set `HEALTHCHECK_MAIL_TO` to a monitoring inbox you control. Leave `HEALTHCHECK_MAIL_ENABLED=false` at first, then set it to `true` once you're happy with the monitor.
