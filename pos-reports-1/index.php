<?php
$host = getenv('MYSQLHOST');
$port = getenv('MYSQLPORT');
$database = getenv('MYSQLDATABASE');
$username = getenv('MYSQLUSER');
$password = getenv('MYSQLPASSWORD');

function escapeHtml($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$problem = filter_input(INPUT_GET, 'problem', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 105]
]);

$reports = [];
$columns = [];
$rows = [];
$message = '';

try {
    $connection = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $views = $connection->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'");
    $availableViews = array_fill_keys($views->fetchAll(PDO::FETCH_COLUMN), true);

    for ($number = 1; $number <= 105 && count($reports) < 30; $number++) {
        $viewName = sprintf('answer_%03d', $number);

        if (!isset($availableViews[$viewName])) {
            continue;
        }

        try {
            // Isang row lang ang kailangan para ma-check kung may output.
            $check = $connection->query("SELECT 1 FROM `$viewName` LIMIT 1");
            $hasRows = $check->fetchColumn() !== false;
            $check->closeCursor();

            if ($hasRows) {
                $reports[$number] = $viewName;
            }
        } catch (PDOException $error) {
            error_log("Could not check $viewName: " . $error->getMessage());
        }
    }

    if (!$reports) {
        $message = 'No reports found.';
    } elseif (is_int($problem) && isset($reports[$problem])) {
        $viewName = $reports[$problem];
        $result = $connection->query("SELECT * FROM `$viewName`");
        $rows = $result->fetchAll(PDO::FETCH_NUM);

        if ($rows) {
            for ($index = 0; $index < $result->columnCount(); $index++) {
                $column = $result->getColumnMeta($index);
                $columns[] = $column['name'];
            }
        } else {
            unset($reports[$problem]);
            $message = 'there is no records in this report.';
        }
    } elseif ($problem !== null) {
        $message = 'Choose available report on the dropdown.';
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    $message = 'there is an error. Check the MySQL connection.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS Reports</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #eef3f8;
            color: #172b42;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        main {
            width: min(1100px, calc(100% - 32px));
            margin: 36px auto;
            background: white;
            border: 1px solid #d9e3ee;
            border-radius: 16px;
            box-shadow: 0 12px 30px #18345112;
        }

        header {
            padding: 22px 24px;
            background: #142d46;
            color: white;
            border-radius: 15px 15px 0 0;
        }

        h1, h2 { margin: 0; }
        h1 { font-size: 1.6rem; }
        h2 { font-size: 1.2rem; }

        .content { padding: clamp(16px, 4vw, 28px); }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .controls {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        select, button {
            padding: 10px 14px;
            border: 1px solid #8095a9;
            border-radius: 8px;
            font: inherit;
        }

        select {
            width: min(100%, 260px);
            background: white;
            color: inherit;
        }

        button {
            background: #146481;
            color: white;
            border-color: #146481;
            cursor: pointer;
        }

        button:hover { background: #0e5069; }

        :focus-visible {
            outline: 3px solid #0088b5;
            outline-offset: 3px;
        }

        .message {
            padding: 12px 14px;
            background: #edf6fa;
            border-left: 4px solid #146481;
        }

        .report { margin-top: 24px; }
        .row-count { color: #465e75; }

        .table-wrap {
            overflow-x: auto;
            border: 1px solid #d9e3ee;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 16px;
            text-align: left;
        }

        th {
            background: #1d526e;
            color: white;
            white-space: nowrap;
        }

        td { border-top: 1px solid #d9e3ee; }
        tbody tr:nth-child(even) { background: #f3f7fb; }
        tbody tr:hover { background: #e3f3fa; }
    </style>
</head>

<body>
    <main>
        <header>
            <h1>POS Reports</h1>
        </header>

        <div class="content">
            <?php if ($reports): ?>
                <form method="get">
                    <label for="problem">Select a problem</label>

                    <div class="controls">
                        <select id="problem" name="problem" required>
                            <option value="">Choose a report</option>

                            <?php foreach ($reports as $number => $viewName): ?>
                                <option
                                    value="<?= $number ?>"
                                    <?= $problem === $number ? 'selected' : '' ?>
                                >
                                    Problem <?= $number ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit">View Report</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <p class="message"><?= escapeHtml($message) ?></p>
            <?php endif; ?>

            <?php if ($columns): ?>
                <section class="report" aria-labelledby="report-title">
                    <h2 id="report-title">Problem <?= $problem ?> Results</h2>
                    <p class="row-count"><?= count($rows) ?> record(s)</p>

                    <div class="table-wrap" tabindex="0" aria-label="Report results">
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach ($columns as $column): ?>
                                        <th scope="col"><?= escapeHtml($column) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <?php foreach ($row as $value): ?>
                                            <td><?= escapeHtml($value ?? 'NULL') ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
