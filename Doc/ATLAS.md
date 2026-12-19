# 🌐 Atlas Framework

**Version:** 1.0 <br>
**Type:** PHP MVC web framework <br>
**PHP:** 8.1+ <br>

## 🗣 Overview

Atlas is a modular PHP framework for backend web development. It provides an MVC architecture, a custom template engine called Flux, a SQL query builder, database schema management, a module system, CSRF protection, logging, a small test runner, and SCSS compilation support.

## 📚 Documentation

The documentation is split into three parts:

| Document | Covers |
| --- | --- |
| [🧱 Core](CORE.md) | Project structure, request lifecycle, configuration, routing, middlewares, controllers, the Flux template engine, CSRF protection and security notes |
| [🗄 Database](DATABASE.md) | Models, the database connection, `QueryBuilder`, `SchemaBuilder`, schema files and the database CLI commands |
| [🧩 Extra](EXTRA.md) | The module system, the `Atlas` CLI tool, testing, logging, SCSS compilation, global helper functions and utility classes |

For setup instructions see the [README](../README.md). Planned features are listed in the [Roadmap](ROADMAP.md).

## ⚡ Quick Start

```bash
composer dumpautoload
npm install
cp .env.example .env     # then fill in your database credentials
php Atlas db             # create the database and run all schemas
php Atlas dev            # start the dev server
npm run dev              # watch and compile SCSS
```

## 📦 Dependencies

**Composer** (`composer.json`):

- PSR-4 autoloading only, no third-party PHP packages required.

**Node** (`package.json`):

- `sass` for SCSS compilation.
