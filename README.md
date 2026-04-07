<!-- PROJECT SHIELDS -->
<p align="center">
  <img src="https://img.shields.io/github/stars/Gl3diator/DB2ENTITIES?style=for-the-badge">
  <img src="https://img.shields.io/github/forks/Gl3diator/DB2ENTITIES?style=for-the-badge">
  <img src="https://img.shields.io/github/issues/Gl3diator/DB2ENTITIES?style=for-the-badge">
  <img src="https://img.shields.io/badge/License-GPLv3-blue?style=for-the-badge&logo=opensourceinitiative&logoColor=white">
<a href="https://www.linkedin.com/in/ghaithbensalah/">
  <img src="https://img.shields.io/badge/LinkedIn-Ghaith%20Ben%20Salah-blue?style=for-the-badge&logo=linkedin&logoColor=white" />
</a>
</p>

<p align="center">
  <img src="assets/logo.png" width="300" />
</p>

<h1 align="center">DB2ENTITIES</h1>
<p align="center">
  Convert MySQL/MariaDB schemas into Symfony/Doctrine entities
</p>

---
<!-- PROJECT LINKS -->
<p align="center">
  <a href="#overview">Overview</a> •
  <a href="#key-features">Key Features</a> •
  <a href="#installation">Installation</a> •
  <a href="#usage">Usage</a> •
  <a href="#architecture-overview">Architecture</a> •
  <a href="#license">License</a> •
  <a href="#author">Author</a>
</p>

<!-- PROJECT TAGS -->
<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img src="https://img.shields.io/badge/Doctrine-ORM-FF6C37?style=for-the-badge&logo=symfony&logoColor=white">
  <img src="https://img.shields.io/badge/Symfony-Compatible-000000?style=for-the-badge&logo=symfony&logoColor=white">
  <img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img src="https://img.shields.io/badge/MariaDB-003545?style=for-the-badge&logo=mariadb&logoColor=white">
  <img src="https://img.shields.io/badge/CLI-Tool-4CAF50?style=for-the-badge&logo=gnubash&logoColor=white">
 </p>


## Overview

DB2ENTITIES is a standalone CLI tool for generating Doctrine entity classes from existing MySQL/MariaDB database schemas.

It is designed for developers working with Symfony/Doctrine who need to reverse-engineer an existing database into clean, modern PHP entities.

> DB2ENTITIES lets you go from database schema to ready-to-use Doctrine entities in seconds.

---

## Why This Tool Exists

When working with existing databases in Symfony/Doctrine projects, you often need to generate entity classes from the current schema. This tool automates that process by:

- Reading your database schema via `information_schema`
- Generating clean PHP 8.2+ entity classes
- Using Doctrine attributes (not annotations)
- Detecting and properly handling relationships (OneToMany, ManyToOne, ManyToMany)
- Intelligently detecting pure join tables for many-to-many relationships
- Generating synchronized add/remove methods for collections

---

## Key Features

- Generates modern PHP 8.2+ Doctrine entities with attributes
- Detects and generates ManyToOne, OneToMany, and ManyToMany relationships
- Identifies pure join tables automatically
- Handles unique constraints, nullable columns, and indexes
- Smart naming conversion (snake_case → PascalCase/camelCase)
- Preserves MySQL type precision (bigint, decimal, enum, etc.)
- Initializes collections in constructors
- Generates add/remove methods that synchronize inverse relations
- Dry-run mode for preview
- Selective table generation with `--only`
- Reads configuration from `.env` or `.env.local`

---

## Supported Databases

This tool only supports MySQL and MariaDB. It reads schema data through `information_schema`.

Not supported:

- PostgreSQL  
- SQLite  
- SQL Server  
- Oracle  
- Other database systems  

---

## Limitations

- Join tables must be pure (exactly two foreign keys, no additional columns) to be detected as ManyToMany
- The tool generates entities based on the current schema only
- Advanced Doctrine features (repositories, lifecycle callbacks) are not generated
- Some edge-case schemas may require manual adjustments

---

## Installation

For now, install the project directly from GitHub:
### Clone

```bash
git clone https://github.com/Gl3diator/DB2ENTITIES.git
cd DB2ENTITIES
composer install
```

---

## Usage

### Prerequisites

Create a `.env` or `.env.local` file in your project root:

```env
DATABASE_URL="mysql://user:password@127.0.0.1:3306/dbname?charset=utf8mb4"
```

The tool reads `.env.local` first, then `.env`.

---

### Basic Usage

```bash
php bin/reverse-engineer
```

---

### Dry Run

```bash
php bin/reverse-engineer --dry-run
```

---

### Generate Specific Tables

```bash
php bin/reverse-engineer --only=table1,table2
```

---

### Custom Namespace

```bash
php bin/reverse-engineer --namespace="App\\Entity"
```

---

### Custom Output Directory

```bash
php bin/reverse-engineer --output-dir=src/Entity
```

---

### Force Overwrite

```bash
php bin/reverse-engineer --force
```

---

### Combined Example

```bash
php bin/reverse-engineer \
  --namespace="App\\Domain\\Entity" \
  --output-dir=src/Domain/Entity \
  --only=table1,table2
```

---

## Architecture Overview

The tool is structured into focused components:

- ReverseEngineer – orchestrates the full process  
- DatabaseConfigLoader – loads `.env` configuration  
- SchemaReader – reads database schema  
- JoinTableDetector – detects many-to-many join tables  
- TypeMapper – maps SQL types to PHP/Doctrine  
- NamingHelper – handles naming conventions  
- EntityGenerator – generates entity code  

For detailed internals, see `docs/how-it-works.md`.

---

## Examples

See the `examples/` directory for:

- Sample `.env` configuration  
- Example generated entities  

---

## Development

Run locally:

```bash
php bin/reverse-engineer --dry-run
```

Automated tests are planned but not yet implemented.

---

## Roadmap

- Add PHPUnit tests  
- Custom repository support  
- Lifecycle callbacks support  
- Native PHP enum support  
- Improved pluralization rules  
- Immutable entity option  
- Better support for complex schemas  

---

## License

This project is licensed under the GNU General Public License v3.0 (GPL-3.0-or-later).

---

## Author

Ghaith Ben Salah  
GitHub: https://github.com/Gl3diator  
Email: ghaithbensalah@proton.me  

---

This tool is designed specifically for MySQL/MariaDB schema reverse-engineering into Doctrine entities.