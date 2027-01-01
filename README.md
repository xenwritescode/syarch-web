<div align="center">

# Syarch

Search frontend for the Syarch project.

[![PHP 8+](https://img.shields.io/badge/php-8%2B-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/license-MIT-2ea44f.svg)](LICENSE)

</div>

> **Status:** work in progress. Syarch is the PHP search frontend that queries the index built by Xendex from pages crawled by Spyder.

---

## Pipeline

```text
Spyder (crawler) ──▶ pages ──▶ Xendex (indexer) ──▶ postings ──▶ Syarch (search.php)
```

Syarch has no crawler or indexer of its own. It reads the `pages` and `postings` tables from a SQLite database, looks up the user's query terms, and renders results ranked by the BM25 scores stored in `postings.count`.

## Features

- Search by one or more words (up to 10 query terms)
- Filter results by page language
- Results ranked by summed BM25 score, with a title-match boost
- No build step or Composer dependencies

## Requirements

- PHP 8.0+ with `pdo_sqlite` enabled
- A SQLite database containing `pages` and `postings`, built with Spyder and Xendex
- Apache/XAMPP, or PHP's built-in server

## Setup

1. Copy the Syarch files into your web root (for XAMPP: `htdocs/Syarch`).

2. Create the environment file:

   ```bash
   cp .env.example .env
   ```

3. Set `DB_PATH` in `.env` to the database built by Spyder and Xendex. Relative paths are resolved from the Syarch directory.

4. Serve the directory:

   ```bash
   php -S localhost:8000
   ```

   Or with XAMPP, open `http://localhost/Syarch/`.

## Configuration

| Variable  | Default   | Description                                      |
| --------- | --------- | ------------------------------------------------ |
| `DB_PATH` | `data.db` | SQLite database with `pages` and `postings`      |

`DB_PATH` is read from the environment first, then `.env`, then falls back to `data.db` next to the PHP files.

## Usage

Open `index.php` and enter a query, or navigate directly to:

```text
search.php?keyword=artificial+intelligence
search.php?keyword=artificial+intelligence&lang=en
```

## How search works

1. The query is tokenized with the same pattern used by Xendex: `/[\p{L}\p{N}_]+/u`, lowercased and deduplicated.
2. Matching rows are fetched from `postings` and joined to `pages` on `url`.
3. Results are grouped per URL and ordered by `SUM(postings.count)` descending, then by a title substring boost.
4. The language dropdown is populated from distinct non-empty values in `pages.language`.
5. Up to 50 results are returned.

## Files

| File           | Purpose                                                   |
| -------------- | --------------------------------------------------------- |
| `index.php`    | Landing page and search form                              |
| `search.php`   | Query handling, SQL lookup, and result rendering          |
| `config.php`   | `.env` reader and database path resolution                |
| `.env.example` | Example environment configuration                         |

## Related

- Spyder — crawler that fills `pages`
- Xendex — indexer that builds `postings` with BM25 scores

## License

MIT. See [LICENSE](LICENSE).
