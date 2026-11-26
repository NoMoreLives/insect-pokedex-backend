# Insect Pokédex server

Identifies insects in users' photos and keeps each user's catalogue. The Android app
uses it for sign-up and login; its insect list is still mock data.

| Folder | What it is | Port |
|---|---|---|
| `api/` | Laravel 13: accounts, the dex, sightings, photo storage (SQLite) | 8000 |
| `identifier/` | FastAPI: photo in, ranked insect labels out | 8001 |
| `data/insects.json` | The dex. Read by both, so labels always match | |

**The identifier is currently a stub. Its answers are fake** and have nothing to do with the photo.

## First-time setup

Needs PHP 8.3+, Composer and Python 3.12.

```sh
# From server/
cd identifier
python3.12 -m venv .venv
.venv/bin/pip install -r requirements-dev.txt
cp .env.example .env

cd ../api
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Put the same random value (`openssl rand -hex 32`) in `IDENTIFIER_TOKEN` in both `.env` files.

## Running

Run `./dev.sh` in the project root to start everything, including the app. Ctrl+C stops it all. Or start each one
yourself:

```sh
# Terminal 1, from server/identifier
.venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8001 --reload

# Terminal 2, from server/api: web server, queue worker and logs
composer dev

# Terminal 3, from ui (the app, in a browser). Open http://localhost:5173
npm run dev
```

Use `composer dev` rather than `php artisan serve`: it runs the queue worker, and it raises PHP's upload limit
(see `api/php/uploads.ini`). Without the worker, sightings stay `pending`. A deployed server needs its own upload
limits and queue worker.

Login and sign-up don't need the identifier, so you can skip terminal 1 for those.

### On an Android phone

The app is the Vue code in `ui/`, packaged by [Capacitor](https://capacitorjs.com/docs) as the Android
project in `ui/android/`.

Once, on the computer:

1. Install Android Studio 2025.2.1 or newer, open it, accept the licences and install SDK Platform 36.
2. Run `brew install openjdk@21`. Android Studio's own Java can be too new for the project's Gradle.
3. Add this to `~/.zshrc` and open a new terminal:

   ```sh
   export ANDROID_HOME="$HOME/Library/Android/sdk"
   export JAVA_HOME="/opt/homebrew/opt/openjdk@21/libexec/openjdk.jdk/Contents/Home"
   export PATH="$PATH:$ANDROID_HOME/platform-tools"
   ```
4. In `ui/`, run `npm install` and `cp .env.example .env`.

Then turn on USB debugging on the phone and plug it in (or start an emulator), run `./dev.sh`, and in
`ui/` run one of:

| Command | What it does |
|---|---|
| `npm run android:dev` | Runs the app from Vite, so edits show up on the phone straight away |
| `npm run android:run` | Builds and installs the real app, which no longer needs Vite |
| `npm run android:ports` | Only connects the phone to the servers. `dev.sh` already does this, so it's for when you start them yourself |

The phone reaches the API through the cable (`adb reverse`), so it needs the computer. `dev.sh` reconnects it within a
few seconds if the cable moves or adb restarts. To use another server, change
`VITE_API_URL` in `ui/.env` and build again. Only debug builds may use plain HTTP, and only for
`localhost` and `127.0.0.1`; anything else must be HTTPS.

## Tests

```sh
cd api && php artisan test
cd identifier && .venv/bin/python -m pytest
```

## API

Register and login return a token next to the user: `{ "data": { … }, "token": "…" }`. Send it with every other
request as `Authorization: Bearer <token>`. A token lasts a year, and logging out ends only that one. The app keeps it
in Android's encrypted storage (`ui/src/native/tokenStorage.js`).

Everything except register and login needs a token, and answers 401 otherwise. Web pages may only call the API from
the addresses in `api/config/cors.php`: `https://localhost` is the Android app, and `http://localhost:5173` is Vite.

When hosting, use HTTPS, set `APP_DEBUG=false`, remove Vite's address from `cors.php`, and decide who may register:
sign-up is open to anyone who can reach the server.

| Method | Path | Notes |
|---|---|---|
| POST | `/api/register` | `email`, `password`, `password_confirmation`. Returns the user and a token |
| POST | `/api/login` | `email`, `password`. Returns the user and a token |
| POST | `/api/logout` | Ends this token |
| GET | `/api/me` | User (`name` is null for now), plus found and total counts |
| GET | `/api/dex` | All slots: `uuid`, `dex_number`, `name`, `found` |
| GET | `/api/dex/{uuid}` | `details` is `null` until found |
| GET | `/api/sightings` | Your sightings, 20 per page |
| POST | `/api/sightings` | Multipart `photo`: JPEG, PNG or WebP, up to 10 MB. Answers 202 |
| GET | `/api/sightings/{uuid}` | Poll this until it is no longer `pending` |
| GET | `/api/sightings/{uuid}/photo` | Owner only. Needs the token, so fetch it and show it as a blob: a plain `<img src>` gets 401 |

A sighting's `status` is one of:

- `pending`: waiting to be identified
- `identified`: matched a dex entry, which now counts as found
- `unidentified`: confidence was below `DEX_MIN_CONFIDENCE`, or it isn't in the dex
- `failed`: the identifier was down after 3 tries, or could not read the photo. The photo is kept

## Adding an insect

Add an entry to `data/insects.json`, run `php artisan db:seed` in `api/`, and restart the identifier. Don't change an
existing `label`: it is how the seeder recognises an entry.

## Adding a real model

1. Add `identifier/app/classifiers/<name>.py` with a class matching `Classifier` in `base.py`.
2. Return it from `build_classifier()` in `identifier/app/classifiers/__init__.py`.
3. Set `CLASSIFIER=<name>` in `identifier/.env`.

Laravel doesn't change. [BioCLIP 2](https://huggingface.co/imageomics/bioclip-2) is a good first candidate: it matches
a photo against a list of species names, so it suits a fixed dex without any training. Pass it `scientific_name` from
`insects.json`. A model forced to choose from a short list always chooses something, so add extra
"not in the dex" options and retune `DEX_MIN_CONFIDENCE` on real photos.
