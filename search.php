<?php

if ($_SERVER['REQUEST_METHOD'] !== "GET" || !isset($_GET['keyword'])) {
    header("Location: index.php");
    exit;
}

$search = trim($_GET['keyword']);
$selectedLang = trim($_GET['lang'] ?? 'all');
$results = [];
$languages = [];
$elapsed = 0;

require __DIR__ . '/config.php';

$dbPath = syarch_db_path();
if (!is_file($dbPath)) {
    http_response_code(500);
    exit('Database not found. Run Spyder and Xendex first, or set DB_PATH in .env.');
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$languages = $pdo->query("
    SELECT DISTINCT language 
    FROM pages 
    WHERE language IS NOT NULL AND language != '' 
    ORDER BY language ASC
")->fetchAll(PDO::FETCH_COLUMN);

if ($search !== '') {
    $startTime = microtime(true);

    preg_match_all('/[\p{L}\p{N}_]+/u', mb_strtolower($search, 'UTF-8'), $m);
    $words = array_slice(array_values(array_unique($m[0])), 0, 10);

    if ($words) {
        $marks = implode(',', array_fill(0, count($words), '?'));
        $params = $words;
        $langFilter = '';

        if ($selectedLang !== 'all' && $selectedLang !== '') {
            $langFilter = 'AND pg.language = ?';
            $params[] = $selectedLang;
        }

        $params[] = '%' . $search . '%'; // for the title boost

        $stmt = $pdo->prepare("
            SELECT pg.url, pg.title, pg.language,
                   substr(pg.body, 1, 180) AS snippet
            FROM postings p
            JOIN pages pg ON pg.url = p.url
            WHERE p.word IN ($marks)
              $langFilter
              AND (pg.url LIKE 'http://%' OR pg.url LIKE 'https://%')
            GROUP BY pg.url
            ORDER BY SUM(p.count) DESC,
            (pg.title LIKE ?) DESC
            LIMIT 50
        ");
        $stmt->execute($params);
        $results = $stmt->fetchAll();
    }

    $elapsed = microtime(true) - $startTime;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($search) ?> - syarch</title>
    <style>
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            font-family: sans-serif;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }

        header {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .logo {
            margin: 0;
            font-size: 2.25rem;
            font-weight: 700;
            letter-spacing: -0.05em;
            line-height: 1;
            color: #0f172a;
            text-decoration: none;
        }

        .search-form {
            display: flex;
            gap: 0.5rem;
            flex: 1;
            max-width: 650px;
        }

        .search-form input[type="text"],
        .search-form select,
        .search-form input[type="submit"] {
            font-family: inherit;
            font-size: 1.15rem;
        }

        .search-form input[type="text"] {
            flex: 1;
            box-sizing: border-box;
        }

        main {
            flex: 1;
            width: 100%;
            max-width: 680px;
            margin: 0;
            padding: 2rem 2rem;
            box-sizing: border-box;
        }

        .stats {
            font-size: 0.95rem;
            color: #94a3b8;
            margin: 0 0 2rem 0;
        }

        .result-item {
            margin-bottom: 2rem;
        }

        .result-meta {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.2rem;
        }

        .result-url {
            font-size: 0.875rem;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .lang-badge {
            font-size: 0.75rem;
            color: #475569;
            background: #f1f5f9;
            padding: 0.1rem 0.4rem;
            border-radius: 3px;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .result-title {
            display: inline-block;
            font-size: 1.35rem;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: #0f172a;
            text-decoration: underline;
            text-underline-offset: 3px;
            margin-bottom: 0.35rem;
        }

        .result-title:visited {
            color: #475569;
        }

        .result-title:hover {
            color: #334155;
        }

        .result-snippet {
            margin: 0;
            font-size: 1rem;
            line-height: 1.5;
            color: #475569;
        }

        .no-results {
            color: #475569;
            font-size: 1.25rem;
            margin-top: 2rem;
        }

        .site-footer {
            text-align: left;
            padding: 1rem 2rem;
        }

        .site-footer p {
            margin: 0;
            font-size: 1rem;
            color: #94a3b8;
        }

        @media (max-width: 640px) {
            header {
                flex-direction: column;
                align-items: stretch;
                gap: 1rem;
                padding: 1.25rem;
            }

            .search-form {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>
    <header>
        <a href="index.php" class="logo">syarch</a>
        <form class="search-form" action="search.php" method="GET">
            <input type="text" name="keyword" value="<?= htmlspecialchars($search) ?>"
                placeholder="interrogate the spider" required>
            <select name="lang" onchange="this.form.submit()">
                <option value="all" <?= $selectedLang === 'all' ? 'selected' : '' ?>>all languages</option>
                <?php foreach ($languages as $lang): ?>
                    <option value="<?= htmlspecialchars($lang) ?>" <?= $selectedLang === $lang ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lang) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="submit" value="enter">
        </form>
    </header>

    <main>
        <?php if (empty($results)): ?>
            <p class="no-results">
                nothing crawled matching <strong><?= htmlspecialchars($search) ?></strong>
                <?= $selectedLang !== 'all' ? 'in <strong>' . htmlspecialchars($selectedLang) . '</strong>' : '' ?>.
            </p>
        <?php else: ?>
            <p class="stats">
                <?= count($results) ?> result<?= count($results) === 1 ? '' : 's' ?>
                (<?= number_format($elapsed, 4) ?> seconds)
            </p>

            <?php foreach ($results as $row): ?>
                <?php
                $displayTitle = !empty(trim($row['title'])) ? $row['title'] : $row['url'];
                ?>
                <article class="result-item">
                    <div class="result-meta">
                        <?php if (!empty($row['language']) && $row['language'] !== 'unknown'): ?>
                            <span class="lang-badge"><?= htmlspecialchars($row['language']) ?></span>
                        <?php endif; ?>
                        <span class="result-url"><?= htmlspecialchars($row['url']) ?></span>
                    </div>
                    <a class="result-title" href="<?= htmlspecialchars($row['url']) ?>" target="_blank"
                        rel="noopener noreferrer">
                        <?= htmlspecialchars($displayTitle) ?>
                    </a>
                    <?php if (!empty($row['snippet'])): ?>
                        <p class="result-snippet"><?= htmlspecialchars(trim($row['snippet'])) ?>...</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <p>&copy; <?= date('Y') ?> syarch</p>
    </footer>
</body>

</html>