Local Docker scaffold

I added a minimal Docker Compose scaffold and a setup script to help run Moodle locally and mount plugins from this repository.

Files added:

- `docker-compose.yml` — MariaDB + PHP/Apache service, mounts `./moodle` and `./moodle-plugins`.
- `setup_moodle.sh` — script run in the `web` container to download Moodle and copy plugins into the code tree.

Quick start

1. Create a `moodle-plugins` directory next to this README and copy your plugins/themes there following the Moodle layout (e.g. `blocks/`, `theme/`, `local/`, `mod/`).

2. Start the stack:

```bash
docker compose up -d
```

3. Open http://localhost:8080 in your browser and follow the web installer. Use these DB settings from `docker-compose.yml`:

- Host: `db`
- Database: `moodle`
- User: `moodle`
- Password: `moodle`

Notes

- This scaffold is intentionally minimal. Moodle requires several PHP extensions (gd, intl, mysqli, xmlrpc, zip, soap, etc.). For a fully automated containerized install, use a prepared image such as Bitnami's `bitnami/moodle` or create a `Dockerfile` that installs and enables the required PHP extensions via `docker-php-ext-install` and related packages.
- To integrate your theme/plugins from this workspace, place them under `moodle-plugins/` then restart the `web` service; `setup_moodle.sh` will copy them into the Moodle code tree.
- If you want the container to perform a complete CLI install, update `setup_moodle.sh` to run `php admin/cli/install.php` with the appropriate flags after Moodle is in place and the DB is ready.

Next steps

- Option A: Replace `web` service with `bitnami/moodle` and add a `Dockerfile` to copy plugins at build time.
- Option B: Add a `Dockerfile` for `php:8.1-apache` that installs required PHP extensions and performs an automated CLI install.

Tell me which option you prefer and I'll implement it next.
