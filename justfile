docs_image := "zensical"
docs_dockerfile := ".docker/images/zensical/zensical.Dockerfile"
docs_context := ".docker/images/zensical"

# List available recipes
default:
    @just --list

# Build the Zensical docs image
docs-image:
    docker build -t {{docs_image}} -f {{docs_dockerfile}} {{docs_context}}

# Build the docs site into site/
docs-build: docs-image
    docker run --rm -v "{{justfile_directory()}}":/docs {{docs_image}} build

# Serve the docs with live reload on http://localhost:8000, restarting if the server exits
docs-watch: docs-image
    docker run --rm -it -p 127.0.0.1:8000:8000 -v "{{justfile_directory()}}":/docs --entrypoint sh {{docs_image}} -c 'while true; do zensical serve --dev-addr 0.0.0.0:8000; sleep 1; done'
