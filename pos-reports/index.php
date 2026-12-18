<?php
$host = getenv('MYSQLHOST');
$port = getenv('MYSQLPORT');
$database = getenv('MYSQLDATABASE');
$username = getenv('MYSQLUSER');
$password = getenv('MYSQLPASSWORD');

$firstProblem = 50;
$lastProblem = 105;
$reportLimit = 30;

$reportTitles = [
    50 => 'Average Transaction by Employee',
    51 => 'Product Movement in Sales',
    52 => 'Units Sold by Department',
    53 => 'Money Paid by Customer',
    54 => 'Never-Sold Products',
    63 => 'Customers with Unusually High Spending',
    64 => 'Second-Highest Product Price',
    65 => 'Sales Unusually High for Their Date',
    66 => 'Customers with No Transaction History',
    67 => 'Products with Recorded Sales',
    68 => 'High-Revenue Products',
    69 => 'Top Ten Customers',
    70 => 'Transaction Size Categories',
    80 => 'Recent Transaction Average',
    81 => 'Previous Transaction Comparison',
    82 => 'Next Transaction Comparison',
    83 => 'Top Three Priced Products per Department',
    84 => 'Chronological Customer History',
    85 => 'Share of Completed Revenue',
    86 => 'Employee Revenue Leaderboard',
    87 => 'Accumulated Units by Product',
    88 => 'Month-over-Month Revenue Difference',
    98 => 'Frequent Returning Customers',
    99 => 'Employee Completion Rate',
    100 => 'Completed Sales Report',
    101 => 'Date-Range Sales Report',
    102 => 'Safe Transaction Recording',
    103 => 'Date-and-Status Search Index',
    104 => 'Query Performance Analysis',
    105 => 'Monthly Management Report',
];

$statusClasses = [
    'completed' => 'status-completed',
    'pending' => 'status-pending',
    'cancelled' => 'status-cancelled',
    'canceled' => 'status-cancelled',
];

function escapeHtml($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$problem = filter_input(INPUT_GET, 'problem', FILTER_VALIDATE_INT, [
    'options' => [
        'min_range' => $firstProblem,
        'max_range' => $lastProblem,
    ],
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
    $views->closeCursor();

    for ($number = $firstProblem; $number <= $lastProblem && count($reports) < $reportLimit; $number++) {
        $viewName = sprintf('answer_%03d', $number);

        if (!isset($availableViews[$viewName])) {
            continue;
        }

        try {
            $check = $connection->query("SELECT 1 FROM `$viewName` LIMIT 1");
            $hasRows = $check->fetchColumn() !== false;
            $check->closeCursor();

            if ($hasRows) {
                $label = "Problem $number";

                if (isset($reportTitles[$number])) {
                    $label .= ' — ' . $reportTitles[$number];
                }

                $reports[$number] = ['view' => $viewName, 'label' => $label];
            }
        } catch (PDOException $error) {
            error_log("POS Reports 2: $viewName: " . $error->getMessage());
        }
    }

    if (!$reports) {
        $message = 'No available reports returned records for Problems 50–105.';
    } elseif (is_int($problem) && isset($reports[$problem])) {
        $viewName = $reports[$problem]['view'];
        $result = $connection->query("SELECT * FROM `$viewName`");
        $rows = $result->fetchAll(PDO::FETCH_NUM);

        if ($rows) {
            for ($index = 0; $index < $result->columnCount(); $index++) {
                $metadata = $result->getColumnMeta($index);
                $columnName = $metadata['name'];

                $columns[] = [
                    'name' => $columnName,
                    'isStatus' => preg_match('/(?:^|[_\s])status$/i', trim($columnName)) === 1,
                ];
            }
        } else {
            unset($reports[$problem]);
            $message = 'This report has no records. Please select another report.';
        }
    } elseif ($problem !== null) {
        $message = 'Please select an available report from the dropdown.';
    }
} catch (PDOException $error) {
    error_log('POS Reports 2: ' . $error->getMessage());
    $errorCode = $error->errorInfo[1] ?? $error->getCode();

    $message = (string) $errorCode === '1045'
        ? 'MySQL rejected the login. Check the username and password in index.php.'
        : "The report could not load. Database error code: $errorCode.";
}

$hasResults = $rows && $columns;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POS Reports 2</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #f5efff, #edf8f7);
            color: #251b39;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        main {
            width: min(1120px, calc(100% - 32px));
            margin: 36px auto;
            background: #ffffff;
            border: 1px solid #e6dff0;
            border-radius: 18px;
            box-shadow: 0 14px 36px #3319511c;
        }

        header {
            padding: 24px 28px;
            background: linear-gradient(115deg, #321855, #61419b);
            color: #ffffff;
            border-radius: 17px 17px 0 0;
        }

        h1, h2 {
            margin: 0;
        }

        h1 {
            font-size: 1.7rem;
        }

        header p {
            margin: 6px 0 0;
            color: #eee4ff;
        }

        h2 {
            font-size: 1.2rem;
        }

        .content {
            padding: clamp(16px, 4vw, 28px);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .controls, .report-heading {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        select, button {
            max-width: 100%;
            padding: 11px 14px;
            border: 1px solid #a38abf;
            border-radius: 9px;
            font: inherit;
        }

        select {
            width: min(100%, 500px);
            background: #faf7ff;
            color: inherit;
        }

        button {
            background: #086761;
            border-color: #086761;
            color: #ffffff;
            cursor: pointer;
            font-weight: 600;
        }

        button:hover {
            background: #064e49;
        }

        :focus-visible {
            outline: 3px solid #7545c1;
            outline-offset: 3px;
        }

        .message {
            margin-top: 20px;
            padding: 12px 14px;
            background: #fff4dc;
            border-left: 4px solid #985500;
            border-radius: 6px;
            color: #593600;
        }

        .report {
            margin-top: 28px;
        }

        .report-heading {
            justify-content: space-between;
            margin-bottom: 12px;
        }

        .row-count {
            padding: 5px 10px;
            background: #def5ef;
            border-radius: 999px;
            color: #075650;
            font-size: .875rem;
            font-weight: 600;
        }

        .table-wrap {
            max-height: min(520px, 65vh);
            overflow: auto;
            border: 1px solid #e6dff0;
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        th, td {
            padding: 12px 16px;
            text-align: left;
        }

        th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #4b2877;
            color: #ffffff;
            white-space: nowrap;
        }

        td {
            border-bottom: 1px solid #ece6f3;
        }

        tbody tr:nth-child(even) {
            background: #f7f2fc;
        }

        tbody tr:hover {
            background: #e7f6f3;
        }

        .status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: .875rem;
            font-weight: 600;
        }

        .status-completed {
            background: #dcfce7;
            color: #166534;
        }

        .status-pending {
            background: #fef3c7;
            color: #854d0e;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>
    <main>
        <header>
            <h1>POS Reports 2</h1>
            <p>Problems 50–105</p>
        </header>

        <div class="content">
            <?php if ($reports): ?>
                <form method="get">
                    <label for="problem">Select a report</label>

                    <div class="controls">
                        <select id="problem" name="problem" required>
                            <option value="">Choose a report</option>

                            <?php foreach ($reports as $number => $report): ?>
                                <option value="<?= $number ?>" <?= $problem === $number ? 'selected' : '' ?>>
                                    <?= escapeHtml($report['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit">View Report</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($message !== ''): ?>
                <p class="message" role="status"><?= escapeHtml($message) ?></p>
            <?php endif; ?>

            <?php if ($hasResults): ?>
                <section class="report" aria-labelledby="report-title">
                    <div class="report-heading">
                        <h2 id="report-title"><?= escapeHtml($reports[$problem]['label']) ?></h2>

                        <span class="row-count">
                            <?= number_format(count($rows)) ?> <?= count($rows) === 1 ? 'record' : 'records' ?>
                        </span>
                    </div>

                    <div class="table-wrap" tabindex="0" role="region" aria-label="Report results">
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach ($columns as $column): ?>
                                        <th scope="col"><?= escapeHtml($column['name']) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <?php foreach ($row as $index => $value): ?>
                                            <?php
                                            $statusClass = '';

                                            if ($columns[$index]['isStatus'] && $value !== null) {
                                                $status = strtolower(trim((string) $value));
                                                $statusClass = $statusClasses[$status] ?? '';
                                            }
                                            ?>
                                            <td>
                                                <?php if ($statusClass !== ''): ?>
                                                    <span class="status <?= escapeHtml($statusClass) ?>">
                                                        <?= escapeHtml($value) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <?= escapeHtml($value ?? 'NULL') ?>
                                                <?php endif; ?>
                                            </td>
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
