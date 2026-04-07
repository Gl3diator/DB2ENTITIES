# How It Works

This document explains the internal mechanics of the MySQL Doctrine Entity Generator.

## Overview

The tool follows a pipeline approach:

1. Load database configuration
2. Connect to MySQL/MariaDB
3. Read schema metadata
4. Detect join tables
5. Generate entity code
6. Write files or display output

## Environment Loading

### Configuration Sources

The tool reads the `DATABASE_URL` environment variable from:

1. `.env.local` (highest priority)
2. `.env` (fallback)

### Parsing DATABASE_URL

The URL format expected:

```
mysql://username:password@host:port/database?charset=utf8mb4
```

Components extracted:
- **scheme**: Must be `mysql` (enforced)
- **host**: Database server hostname
- **port**: Database server port (default: 3306)
- **database**: Database name
- **username**: Database user
- **password**: Database password (URL-decoded)
- **charset**: Character set (default: utf8mb4)

The `DatabaseConfigLoader` class handles this parsing and throws exceptions if the URL is missing or malformed.

## Database Connection

The `SchemaReader` class creates a PDO connection using:

```php
$dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset={$charset}";
$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
```

This ensures:
- Exceptions are thrown on errors (not silent failures)
- Results are returned as associative arrays

## Schema Introspection

### Fetching Tables

Uses `SHOW TABLES` to list all tables in the database.

### Skipping Internal Tables

Tables are skipped if their names contain:
- `migration`
- `doctrine`
- Start with underscore (`_`)

### Fetching Columns

Queries `information_schema.COLUMNS` to retrieve:
- Column name
- Data type and column type
- Nullable status
- Default value
- Character/numeric precision
- Primary key status
- Auto-increment flag

### Fetching Foreign Keys

Queries `information_schema.KEY_COLUMN_USAGE` to find foreign key relationships:
- Source column
- Referenced table
- Referenced column

### Fetching Indexes

Queries `information_schema.STATISTICS` to read index definitions.

### Single-Column Unique Constraints

Parses indexes to identify single-column unique constraints (excluding primary keys).

## Table Metadata Assembly

For each table, the tool builds a metadata array containing:

```php
[
    'table' => 'user_roles',
    'className' => 'UserRole',
    'columns' => [...],
    'foreignKeys' => [...],
    'indexes' => [...],
    'primaryKeyColumns' => ['id'],
    'uniqueColumns' => ['email'],
]
```

## Pure Join Table Detection

### Criteria for Join Tables

A table is considered a "pure join table" if:

1. It has **exactly two foreign keys**
2. It has **no other columns** besides the foreign key columns
3. Its **primary key consists of exactly the foreign key columns** (composite PK)

### Owning Side Determination

When a join table is detected, the tool determines the "owning side" of the ManyToMany relationship by examining the join table name:

- If both table names appear in the join table name, the one appearing first is the owning side
- If only one appears, that table is the owning side
- Otherwise, the left table is chosen as owning side

Example:
- Join table: `user_role` → owning side: `user`
- Join table: `role_user` → owning side: `role`

## Type Mapping

The `TypeMapper` class converts MySQL types to PHP and Doctrine types:

| MySQL Type       | PHP Type            | Doctrine Type | Notes                          |
|------------------|---------------------|---------------|--------------------------------|
| `bigint`         | `string`            | `bigint`      | Prevents integer overflow      |
| `tinyint(1)`     | `bool`              | `boolean`     | Boolean convention             |
| `tinyint`        | `int`               | `smallint`    |                                |
| `smallint`       | `int`               | `smallint`    |                                |
| `int, integer`   | `int`               | `integer`     |                                |
| `decimal`        | `string`            | `decimal`     | Preserves precision/scale      |
| `float, double`  | `float`             | `float`       |                                |
| `datetime`       | `\DateTimeInterface`| `datetime`    |                                |
| `date`           | `\DateTimeInterface`| `date`        |                                |
| `time`           | `\DateTimeInterface`| `time`        |                                |
| `text, longtext` | `string`            | `text`        |                                |
| `enum`           | `string`            | `string`      | With `columnDefinition`        |
| `char, varchar`  | `string`            | `string`      | With length                    |

## Naming Conversions

The `NamingHelper` class handles all naming transformations:

### snake_case → PascalCase

Used for class names:
- `user_role` → `UserRole`
- `product_category` → `ProductCategory`

### snake_case → camelCase

Used for property names:
- `created_at` → `createdAt`
- `user_id` → `userId`

### Relation Property Names

Foreign key columns like `category_id` become relation properties by removing the `_id` suffix:
- `category_id` → `category` (property name for the relation)

### Pluralization

Collections use simple pluralization rules:
- Add `s` by default: `user` → `users`
- Add `es` for words ending in s, x, z, ch, sh: `class` → `classes`
- Replace `y` with `ies`: `category` → `categories`

### Boolean Getters

Boolean properties use `is` prefix instead of `get`:
- `active` → `isActive()`
- `enabled` → `isEnabled()`

## Entity Code Generation

The `EntityGenerator` class produces complete entity classes with:

### Header

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
// ... other uses
```

### Class Declaration

```php
#[ORM\Entity]
#[ORM\Table(name: 'user')]
class User
{
```

### Properties

Each column becomes a property with:
- Doctrine `#[ORM\Column]` attribute
- `#[ORM\Id]` and `#[ORM\GeneratedValue]` for auto-increment primary keys
- Typed property declarations
- Nullable types where appropriate

### Relationships

#### ManyToOne (Owning Side)

Foreign key columns generate ManyToOne relationships:

```php
#[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'products')]
#[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: false)]
private ?Category $category = null;
```

#### OneToMany (Inverse Side)

For each foreign key referencing this entity, a OneToMany is generated:

```php
#[ORM\OneToMany(targetEntity: Product::class, mappedBy: 'category')]
private Collection $products;
```

#### ManyToMany

Pure join tables generate ManyToMany on both sides:

**Owning side:**
```php
#[ORM\ManyToMany(targetEntity: Role::class, inversedBy: 'users')]
#[ORM\JoinTable(name: 'user_role')]
#[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id')]
#[ORM\InverseJoinColumn(name: 'role_id', referencedColumnName: 'id')]
private Collection $roles;
```

**Inverse side:**
```php
#[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'roles')]
private Collection $users;
```

### Constructor

If collections are present, a constructor initializes them:

```php
public function __construct()
{
    $this->products = new ArrayCollection();
}
```

### Getters and Setters

Standard getters and setters are generated for all properties, except:
- Auto-generated primary keys don't get setters
- Boolean properties use `isX()` instead of `getX()`

### Add/Remove Methods

For collections, synchronized add/remove methods:

```php
public function addProduct(Product $product): static
{
    if (!$this->products->contains($product)) {
        $this->products->add($product);
        $product->setCategory($this);
    }
    return $this;
}

public function removeProduct(Product $product): static
{
    if ($this->products->removeElement($product)) {
        if ($product->getCategory() === $this) {
            $product->setCategory(null);
        }
    }
    return $this;
}
```

## Current Assumptions and Limitations

### Assumptions

- Database is MySQL or MariaDB
- `DATABASE_URL` is available in `.env` or `.env.local`
- Tables follow reasonably consistent naming conventions
- Foreign keys are properly defined in the database schema
- Join tables follow the "pure" pattern (no extra columns)

### Known Limitations

- Composite primary keys in join tables are not fully supported
- Self-referencing foreign keys may generate awkward property names
- Complex unique constraints (multi-column) are not fully represented
- Enum types use `columnDefinition` (not PHP 8.1 native enums)
- No support for Doctrine lifecycle callbacks
- No custom repository class generation
- Pluralization is simplistic (no irregular plurals like "person" → "people")

## Error Handling

The tool fails fast with clear error messages when:
- `DATABASE_URL` is missing or invalid
- Database scheme is not `mysql`
- Database connection fails
- Schema queries fail
- Output directory cannot be created

All exceptions propagate to the CLI entry point and exit with code 1.

## Dry-Run Mode

In dry-run mode:
- No files are written
- Generated entity code is printed to stdout
- Each entity is labeled with its table name
- Useful for previewing changes before committing

## File Writing

In normal mode:
- One file per entity in the output directory
- Files are named `{ClassName}.php`
- Existing files are skipped unless `--force` is used
- Success/skip messages are printed for each file
