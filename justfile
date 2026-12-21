docs_image := "zensical"
docs_dockerfile := ".docker/images/zensical/zensical.Dockerfile"
docs_context := ".docker/images/zensical"
compose := "docker compose --env-file .env -f .docker/compose.yaml -f .docker/compose.dev.yaml"

# List available recipes
default:
    @just --list

# Build the Zensical docs image
[group('docs')]
docs-image:
    docker build -t {{docs_image}} -f {{docs_dockerfile}} {{docs_context}}

# Build the docs site into site/
[group('docs')]
docs-build: docs-image
    docker run --rm -v "{{justfile_directory()}}":/docs {{docs_image}} build

# Serve the docs with live reload on http://localhost:8000, restarting if the server exits
[group('docs')]
docs-watch: docs-image
    docker run --rm -it -p 127.0.0.1:8000:8000 -v "{{justfile_directory()}}":/docs --entrypoint sh {{docs_image}} -c 'while true; do zensical serve --dev-addr 0.0.0.0:8000; sleep 1; done'

# Run the visual regression tests (extra args go to Playwright)
[group('testing')]
test-visual *args:
    {{compose}} up --detach --wait playwright
    {{compose}} exec cli npm run test:visual -- {{args}}

# Re-record visual baselines after an intended UI change (extra args narrow it to some tests)
[group('testing')]
test-visual-update *args:
    {{compose}} up --detach --wait playwright
    {{compose}} exec cli npm run test:visual:update -- {{args}}

# Open the last visual test report, with expected/actual/diff views for each failure
[group('testing')]
test-visual-report:
    {{ if os() == "macos" { "open" } else { "xdg-open" } }} storage/playwright/report/index.html

# Run the end-to-end tests against the local app and Stripe test mode (extra args go to Playwright)
[group('testing')]
test-e2e *args:
    {{compose}} up --detach --wait playwright stripe-cli
    {{compose}} exec cli npm run test:e2e -- {{args}}
