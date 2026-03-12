# Docker-Only Development (recommended)

This repository is configured for Docker-based development. To ensure consistent environments and avoid host PHP/tooling mismatches, use Docker for all development, testing and installs.

1. Copy the example environment file and adjust values if needed:

```bash
cp .env.example .env
```

2. Start the development environment (builds the web image and runs the setup script):

```bash
make up
```

3. Useful commands:

```bash
make down        # stop containers
make logs        # follow container logs
make shell       # open a shell in the web container
make composer-install  # run composer inside the container
```

Notes:

- Plugins are mounted into the container from `./moodle-plugins` (read-only by default). Keep your custom plugins in that folder so the container copies them into the Moodle tree on startup.
- `setup_moodle.sh` performs a non-interactive install when `AUTO_INSTALL=1` (the override and `.env.example` enable this for dev).
- Avoid running `php`/`composer` directly on your host; use the `make` targets which execute those tools inside the container.
