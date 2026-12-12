# Menu Chef
## Description
The goal of the project is to create a web app that allows users to create recipes with their own ingredients.
The user can select several recipes to view their ingredients and modify them according to what the user already has.
It is also possible to record the ingredients in your refrigerator to automatically detect missing products.

## Status
The project is being rebuilt from scratch.
The target is a Symfony API with API Platform and a Vue 3 front, in the same repository.

## Technologies used
![PHP](https://img.shields.io/badge/php-%23777BB4.svg?&logo=php&logoColor=white) ![Symfony](https://img.shields.io/badge/symfony-%23000000.svg?&logo=symfony&logoColor=white) ![Docker](https://img.shields.io/badge/docker-%230db7ed.svg?&logo=docker&logoColor=white) ![API Platform](https://img.shields.io/badge/api%20platform-%2338A9B4.svg) ![PostgreSQL](https://img.shields.io/badge/postgresql-%234169E1.svg?&logo=postgresql&logoColor=white)

## Documentation
The documentation starts at [docs/index.md](docs/index.md).
Read it from the top down: that index, then a folder's index, then one note.

## Deployment
A tag puts MenuChef online: `vX.Y.Z-rc.N` on `release/X.Y.Z` goes to preproduction, `vX.Y.Z` on the commit of the last `rc` goes to production.
The procedure is in [docs/deployment/](docs/deployment/index.md).

## Tasks
The common commands are [Castor](https://castor.jolicode.com) tasks, so Castor must be installed.
Run them from the repository root, `castor install` then `castor start` on a fresh clone.

| Task                        | What it runs                                                      |
|-----------------------------|-------------------------------------------------------------------|
| `castor start [service]`    | Starts and waits for the stack, or a service and its dependencies |
| `castor stop [service]`     | Stops the stack or one service, keeping containers and data       |
| `castor restart [service]`  | Restarts the stack or one service                                 |
| `castor terminal [service]` | Opens a shell in a service container, `api` without argument      |
| `castor install`            | Builds the images, installs the PHP and npm dependencies          |
| `castor test`               | Runs PHPUnit, then Vitest                                         |
| `castor lint`               | Runs PHP-CS-Fixer, PHPStan, ESLint, Prettier, vue-tsc, docs check |

`service` is a service of `compose.yaml`: `api`, `frontend`, `database`, `mailpit` or `meilisearch`.

## License
This project is licensed under GNU AGPL v3.0 - see the [LICENSE](LICENSE) file for details.
