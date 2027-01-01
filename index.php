<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>syarch</title>

    <style>
        body {
            display: flex;
            flex-direction: column;
            min-height: 75vh;
            margin: 0;
            font-family: sans-serif;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }

        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #main {
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            flex-direction: column;
            gap: 1.5rem;
        }

        #main h1 {
            margin: 0;
            font-size: clamp(4.5rem, 10vw, 7.5rem);
            /* Big, responsive display title */
            font-weight: 700;
            letter-spacing: -0.05em;
            line-height: 0.95;
        }

        #main p {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 400;
            color: #475569;
            letter-spacing: -0.02em;
        }

        #main input[type="text"],
        #main input[type="submit"] {
            font-family: inherit;
            font-size: 1.25rem;
            /* Keeps input & button text big instead of tiny default 13px */
        }

        #main input[type="text"] {
            width: 100%;
            box-sizing: border-box;
        }

        .site-footer {
            text-align: center;
            padding: 1rem;
        }

        .site-footer p {
            margin: 0;
            font-size: 1rem;
            color: #94a3b8;
        }
    </style>
</head>

<body>
    <main>
        <div id="main">
            <h1>syarch</h1>
            <p>the unopinionated search engine</p>
            <form action="search.php" method="GET">
                <input type="text" name="keyword" id="keyword" placeholder="interrogate the spider" required>
                <input type="submit" value="enter" style="margin-top: 1rem; width: 50%">
            </form>
        </div>
    </main>

    <footer class="site-footer">
        <p>&copy; <?= date('Y') ?> syarch</p>
    </footer>
</body>

</html>