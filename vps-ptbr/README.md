# Coolify in Brazilian Portuguese on a running server

This branch is the official release `v4.7.13` plus Brazilian Portuguese. It changes texts only: no migration, no new column, no change to the compose files or to the official updater.

## How it works

- The server runs a local image, `coolify-ptbr:<version>`, built from `coollabsio/coolify:<version>` with the translated files on top.
- `server/coolify-ptbr` is installed in `/data/coolify-ptbr`. For each file it merges three versions: the official file of the last translated release, the official file of the new release and the translated file. A file in conflict stays in English, so an update never breaks because of the translation.
- `coolify-ptbr.timer` runs every 10 minutes. It checks the next release for conflicts and applies the translation again after an official update.
- The upgrade window shows the result of the check before the update.
- If the panel is not healthy after a change, the official image comes back automatically.

| Command | Effect |
| --- | --- |
| `coolify-ptbr verificar [version]` | Says if a release conflicts with the translation. Changes nothing. |
| `coolify-ptbr preparar` | Builds and validates the image. The panel keeps running. |
| `coolify-ptbr aplicar` | Builds, validates and starts the translated panel. |
| `coolify-ptbr reverter` | Goes back to the official image. |
| `coolify-ptbr status` | Shows the running image and the last check. |

## Where the texts come from

- `lang/pt-br/*.php` and `lang/pt-br.json`: texts that use translation keys.
- `public/ptbr/ptbr.js`: texts that upstream writes directly in PHP, Blade and JavaScript. The browser replaces them on the page, so those files stay equal to upstream and do not conflict.

`public/ptbr/ptbr.js` is generated. Edit `data/` or `ptbr.src.js`, then run:

```
python vps-ptbr/build_dict.py
```

Add new sentences to `data/frases.txt`, one per line, as `English {} => Português {}`. Set the `PHP` environment variable if `php` is not in the path.

`revisao.py` holds the vocabulary, applied to every text by context, for example "deploy" and not "implantação", "container", "saúde" for a health check, "origem" for a source. `data/revisao.txt` fixes single texts, as `English => Português`, and wins over every other file. After a change there, or after new texts arrive in `lang/pt-br`, run this before `build_dict.py`:

```
python vps-ptbr/revisar_lang.py
```

## Find texts that are still in English

```
php artisan view:cache
php vps-ptbr/audit/extract.php . > texts.json
node vps-ptbr/audit/filter.mjs texts.json untranslated.txt
```

## Name on the screen

The panel shows "Atlas" instead of Coolify, only on the screen. `brand()` in `ptbr.src.js` replaces the visible word, except in "Coolify Cloud". The page title is in `layouts/base.blade.php` and the logos are in `public/atlas`. Containers, images, paths, `APP_NAME` and the updater keep the name Coolify.

## Email alerts

`server/alerta` is a small service, installed in `/data/coolify-alerta`, that covers what Coolify does not detect: a container that starts 3 times in one hour, or that stays unhealthy for 5 minutes. It listens to `docker events` and sends the email through Coolify, with the recipients, the provider and the "status change" switch of the panel. The same alert is sent at most once every 6 hours.

```
install -d /data/coolify-alerta
install -m 644 vigia.py enviar.php /data/coolify-alerta/
install -m 644 coolify-alerta.service /etc/systemd/system/
systemctl enable --now coolify-alerta
```

`/data/coolify-alerta/sob-demanda.json` is optional. It maps `project/environment` to a systemd unit: when a container of that environment starts, the unit is started, and the environment sends no alert. It keeps a test environment off until something is deployed to it.

Tests: `python -m unittest test_vigia`, in `server/alerta`. The email layout is `resources/views/components/emails/layout.blade.php`.

## Daily reboot

`server/reinicio` reboots the VPS every day at 03:00 in Brasília. It waits up to 2 hours for deployments, database backups and package installs to finish, and skips the day if they do not. It also skips it, with an email, when the SSH configuration, the packages or the boot files are broken. After the boot it starts the containers that did not come back, and sends an email only if one still fails.

```
install -m 755 vps-reinicio /usr/local/sbin/
install -m 644 vps-reinicio.service vps-reinicio.timer vps-reinicio-conferir.service /etc/systemd/system/
systemctl daemon-reload
systemctl enable vps-reinicio-conferir.service
systemctl enable --now vps-reinicio.timer
```

`vps-reinicio simular` runs every step except the reboot. Log: `journalctl -u vps-reinicio -u vps-reinicio-conferir`. Turn it off with `systemctl disable --now vps-reinicio.timer`.

## Package

`python vps-ptbr/pack.py v4.7.13 <output folder>` writes `package.tgz` with `base/`, `ptbr/` and the server files. It packs the last commit.
