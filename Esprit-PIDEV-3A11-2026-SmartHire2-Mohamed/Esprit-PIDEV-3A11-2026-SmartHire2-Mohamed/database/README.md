# Database reset script

Use this SQL file to force your local MySQL `pidev` database schema to exactly match the expected structure.

## Apply schema

```bash
mysql -u root pidev < database/pidev_recruitment_schema.sql
```

## Optional: verify tables

```bash
mysql -u root -e "USE pidev; SHOW TABLES;"
```
