# YII3-CMS-ADMIN-BOOTSTRAP5

This package provides the administrative part of the [Yii3 CMS](https://github.com/klsoft-web/yii3-cms), which is built using the [Bootstrap 5](https://getbootstrap.com/docs/5.3/getting-started/introduction/) framework.

## Requirement

 - PHP 8.2 or higher.

## Installation

```bash
composer require klsoft/yii3-cms-admin-bootstrap5
```

## The following the Doctrine console commands are currently available:

- doctrine:orm:schema-tool:create
- doctrine:orm:schema-tool:drop
- doctrine:orm:schema-tool:update
- doctrine:orm:validate-schema
- doctrine:orm:mapping-describe
- doctrine:orm:generate-proxies
- doctrine:orm:run-dql
- doctrine:orm:info
- doctrine:orm:clear-cache:metadata
- doctrine:orm:clear-cache:query
- doctrine:orm:clear-cache:result
- doctrine:dbal:run-sql

Display help for a command:
```bash
./yii <command> --help
```

## Documentation

- [Internals](docs/internals.md)
