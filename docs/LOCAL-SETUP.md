# Run NEXUS WMS on your computer

The local demo includes the PHP website, MySQL and phpMyAdmin. Each computer has its own copy of the sample data. The [English presentation script](demo/Full-System-EN.pdf) follows one product through the website and shows how to trace it in MySQL. The [editable script](demo/Full-System-EN.md) includes links to the code.

## Prompt for a coding assistant

Use an assistant that can open a terminal on your computer. Paste the following prompt.

> Set up https://github.com/yves20716/ntou-warehouse-system on my computer. Follow docs/LOCAL-SETUP.md on main. Use the local Docker Compose demo profile. Keep existing projects, data volumes and credentials intact. Use free loopback ports. Verify both login pages and the 11 tables, then give me the URLs, demo accounts and stop/start commands. Keep the demo running locally.

## First launch

Install Git and Docker with Compose v2 or later. Start Docker Desktop on macOS or Windows, or Docker Engine on Linux. Windows users should select Linux containers. Run `docker info --format "{{.ServerVersion}}"` and `docker compose version` to check that Docker is ready.

Use a new directory for the first launch. If a practice copy already exists, see [Returning to a practice copy](#returning-to-a-practice-copy).

```sh
git clone --branch main https://github.com/yves20716/ntou-warehouse-system.git nexus-wms-practice
cd nexus-wms-practice
docker compose --profile demo up -d --build --wait
docker compose --profile demo ps
```

If you downloaded the ZIP, open the extracted folder containing `compose.yaml` and run the two Docker commands there. Docker creates the tables and loads sample data the first time it starts with an empty volume.

| Open | Username | Default demo password |
| --- | --- | --- |
| [Website](http://127.0.0.1:8080/) | `client` or `client2` for the two clients, `employee` for warehouse staff, `hr` for the administrator | `WarehouseDemo!26` |
| [phpMyAdmin](http://127.0.0.1:8081/) | `warehouse` | `warehouse-local-demo` |

In phpMyAdmin, select **warehouse** in the left sidebar. The web app and phpMyAdmin connect to the same MySQL service, `db`. If you set `WAREHOUSE_DB_PASSWORD` when the volume was created, use that password privately. Keep the demo on your computer. The [HTTPS deployment guide](DEPLOYMENT.md) covers public hosting.

## Verify the installation

Check that `db` and `phpmyadmin` are healthy and `web` is running. Open both URLs. From the project directory, run this read-only check through the website’s database connection. The expected result is `11`.

```sh
docker compose exec -T web php -r "require 'app/bootstrap.php'; echo count(rows('SHOW TABLES')), PHP_EOL;"
```

## Rehearse the presentation

Use separate browser sessions for `client` and `employee`. In the staff window, create one unused item called `Draft-17` for 海岬選物. Follow the [script](demo/Full-System-EN.md) to receive ten boxes of Blue Mugs-17 and ship three. Check for seven boxes, one batch and two movements. Only delete the unused draft. Use a new number in all three names for each rehearsal.

In phpMyAdmin, select **warehouse** and open **Structure** for `goods` and `inventory`. The [normalization Q&A](demo/Normalization-EN.pdf) also covers `account_tokens`.

| Table | What to show |
| --- | --- |
| `goods` | The unique index on `client_id` and `name` identifies one item for a client. |
| `inventory` | `goods_id` links each batch to its item. Join the two tables to find the owner. |
| `movements` | Both rows have the same `stock_id`. The type distinguishes ten boxes in from three boxes out. |
| `account_tokens` | `created_at` records when a token was issued. The [PHP validation query](../app/accounts.php) adds 30 minutes when the user submits a password. This table can be empty. |

## Returning to a practice copy

Run these commands from the same directory. Stopping the services preserves the database.

```sh
docker compose --profile demo stop
```

To start again, run `docker compose --profile demo up -d --wait`. To find the current URLs, run `docker compose --profile demo port web 8080` and `docker compose --profile demo port phpmyadmin 80`.

## If setup stops

- **Port in use.** Pick two unused ports. Add `WAREHOUSE_PORT=18080` and `WAREHOUSE_PMA_PORT=18081` on separate lines in the project’s `.env`, preserving other settings. Run the launch command again. Use `http://127.0.0.1:18080/` and `http://127.0.0.1:18081/` for this example.
- **Existing installation.** Check the current directory, Git status and Compose project name before starting. To keep a previous installation untouched, clone into a new, uniquely named directory and choose unused ports. Use a distinct Compose project name if `COMPOSE_PROJECT_NAME` is already set. For an in-place upgrade, follow the [backup and migration instructions](../README.md#更新已有的本機安裝).
- **Database login fails or tables are missing.** Check the project name, the volume and the database credentials used at first launch. Do not reset a volume, reimport sample data, display private credentials or stop another project to fix a conflict.
