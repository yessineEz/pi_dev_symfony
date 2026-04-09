# SmartHire Pro — Aligned with your existing `pidev` schema

This version does **not** create or alter tables. It works directly with your provided schema.

## Main tables supported

- `candidat` (dedicated CRUD module)
- `offre`, `recrutement`, `reunion`, `candidat_workflow` (dynamic CRUD from table explorer)
- and any other table via `/admin/tables`

## Routes

- `/` welcome dashboard with shortcuts to your real tables
- `/candidat` dedicated CRUD aligned with columns: `idCandidat`, `nom`, `prenom`, `CIN`, `tel`, `email`, `adresse`, `CV`, `ai_analyse`, `ai_score`, `statut`
- `/admin/tables` generic CRUD for all tables

## Run

```bash
composer install --no-scripts
php -d max_execution_time=-1 bin/console cache:clear --no-warmup
symfony serve
```


## Force database schema

If your MySQL schema is wrong, import:

```bash
mysql -u root pidev < database/pidev_recruitment_schema.sql
```

Then restart Symfony server.


## Delete behavior

When deleting a parent row (e.g. `offre` or `candidat`), the app now deletes dependent child rows first in tables like `recrutement`/`reunion` to avoid MySQL FK RESTRICT errors in the UI.
