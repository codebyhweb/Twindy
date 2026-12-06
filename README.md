# DuoPlay

> A private two-player game arcade. Two people, one world.

`PHP 8.3` · `JavaScript` · `SQLite / MySQL`

---

## Overview

DuoPlay is a deliberately small multiplayer arcade for exactly two people. There is no sign-up, no room
codes and no lobby — the platform already knows both players. When one starts a match the other sees a
live join prompt, and every result is recorded in a permanent head-to-head ledger.

## Features

- Zero-friction pairing (no accounts, no room codes)
- Asynchronous and realtime match support
- Persistent head-to-head scores and history
- Built-in chat between the two players
- Multiple arcade games on one shell

## Tech Stack

- PHP 8.3
- JavaScript
- SQLite / MySQL

## Project Structure

```
duoplay/
├── `games/` — individual game modules
├── `api/` — match and state endpoints
├── `assets/` — front-end scripts and styles
├── `database/` — schema
```

## Getting Started

```bash
git clone https://github.com/codebyhweb/duoplay
```

```
cp .env.example .env && php migrations.php
```

```
php -S localhost:8000
```

## Configuration

Secrets are never committed. Copy `.env.example` to `.env` and supply your own values.



## License

MIT — see [LICENSE](LICENSE).

---

Built by [CodeByHWeb](https://github.com/codebyhweb).
