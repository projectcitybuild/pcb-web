// Runs on the host before the containers start (devcontainer.json "initializeCommand").
// Fallback for Windows hosts, where the `ln` in initializeCommand is unavailable.
// Docker Compose reads .docker/.env for variable substitution, so point it at the root .env.
// Uses a symlink where possible; falls back to a copy on Windows without symlink permission.
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const dst = path.join(root, '.docker', '.env');

fs.rmSync(dst, { force: true });
try {
    fs.symlinkSync('../.env', dst);
} catch {
    fs.copyFileSync(path.join(root, '.env'), dst);
}
