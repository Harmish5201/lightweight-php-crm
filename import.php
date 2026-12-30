<?php

require_once 'config.php';

$col_stmt = $pdo->query("SHOW COLUMNS FROM kontakte");
$db_columns = $col_stmt->fetchAll(PDO::FETCH_COLUMN);

$sample_stmt = $pdo->query("SELECT * FROM kontakte ORDER BY id DESC LIMIT 5");
$sample_rows = $sample_stmt->fetchAll(PDO::FETCH_ASSOC);

$message_html = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    if (is_uploaded_file($file)) {
        try {
            $handle = fopen($file, "r");
            if ($handle !== FALSE) {
                $firstLine = fgets($handle);
                $separator = (strpos($firstLine, ';') !== false) ? ';' : ',';
                rewind($handle);

                $headers = fgetcsv($handle, 1000, $separator);
                if (!$headers) {
                    throw new Exception("Die CSV-Datei ist leer oder beschädigt.");
                }

                $headers = array_map('trim', $headers);

                $required_cols = ['contact_name', 'email', 'website'];
                $missing_cols = [];

                foreach ($required_cols as $req) {
                    if (!in_array($req, $headers)) {
                        $missing_cols[] = $req;
                    }
                }

                if (!empty($missing_cols)) {
                    throw new Exception("Import abgebrochen. Folgende Pflichtspalten fehlen in der CSV-Kopfzeile: " . implode(', ', $missing_cols));
                }

                $mapped_columns = [];
                $ignored_columns = [];
                foreach ($headers as $index => $header) {
                    if (in_array($header, $db_columns) && $header !== 'id') {
                        $mapped_columns[$index] = $header;
                    } else {
                        $ignored_columns[] = $header;
                    }
                }

                $idx_name = array_search('contact_name', $headers);
                $idx_email = array_search('email', $headers);
                $idx_website = array_search('website', $headers);

                $fields_list = array_values($mapped_columns);
                $placeholders = array_map(function($f) {
                    return ":$f";
                }, $fields_list);
                $sql = "INSERT INTO kontakte (" . implode(', ', $fields_list) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($sql);

                $rowCount = 0;
                $skipped_rows = [];
                $row_num = 1;

                while (($row = fgetcsv($handle, 1000, $separator)) !== FALSE) {
                    $row_num++;

                    $val_name = isset($row[$idx_name]) ? trim($row[$idx_name]) : '';
                    $val_email = isset($row[$idx_email]) ? trim($row[$idx_email]) : '';
                    $val_website = isset($row[$idx_website]) ? trim($row[$idx_website]) : '';

                    if (empty($val_name) && empty($val_email) && empty($val_website)) {
                        $skipped_rows[] = $row_num;
                        continue;
                    }

                    $insert_data = [];
                    foreach ($mapped_columns as $index => $field) {
                        $insert_data[$field] = (isset($row[$index]) && trim($row[$index]) !== '') ? trim($row[$index]) : null;
                    }

                    $stmt->execute($insert_data);
                    $rowCount++;
                }
                fclose($handle);

                $message_html .= '<div class="space-y-3 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm text-left">';
                $message_html .= '<p class="font-bold">✓ Erfolgreich importiert: ' . $rowCount . ' Kontakte.</p>';

                if (!empty($skipped_rows)) {
                    $message_html .= '<p class="text-amber-700">⚠️ <strong>Übersprungene Zeilen (keine Daten in Name, E-Mail & Webseite):</strong> Zeile ' . implode(', ', $skipped_rows) . '</p>';
                }
                if (!empty($ignored_columns)) {
                    $message_html .= '<p class="text-gray-500">ℹ️ <strong>Ignorierte (nicht in Datenbank vorhandene oder ID) Spalten:</strong> ' . implode(', ', $ignored_columns) . '</p>';
                }
                $message_html .= '</div>';

                $sample_stmt = $pdo->query("SELECT * FROM kontakte ORDER BY id DESC LIMIT 5");
                $sample_rows = $sample_stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            $message_html = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm font-medium text-left">' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message_html = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm font-medium text-left">Bitte wählen Sie eine gültige CSV-Datei zum Hochladen aus.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import CSV to CRM</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen p-8 text-gray-800 flex flex-col items-center">

    <div class="w-full max-w-[95%] space-y-6">

        <div class="bg-white p-6 rounded-xl border border-gray-200 flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold">Import Kontakte</h1>
                <p class="text-gray-600 mt-1">Laden Sie Ihre CSV-Datei hoch, um Kontakte in die CRM-Datenbank zu übertragen.</p>
            </div>
            <a href="data.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-5 rounded-lg text-sm shrink-0 transition-colors">
                &larr; Zurück zur Tabelle
            </a>
        </div>

        <?php echo $message_html; ?>

        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm w-full space-y-4">
            <h2 class="text-xl font-bold border-b pb-2">CSV-Datei hochladen</h2>
            <p class="text-sm text-gray-500">Erlaubte Dateiendung: <code>.csv</code>. Der Separator wird automatisch erkannt.</p>

            <form method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row items-center gap-4 pt-2">
                <input type="file" name="csv_file" accept=".csv" required class="block w-full md:w-auto text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-200 rounded-lg p-2 bg-gray-50">
                <button type="submit" class="w-full md:w-48 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg text-sm transition-colors shadow-sm">Upload & Import</button>
            </form>
        </div>

        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm w-full space-y-6">
            <h2 class="text-xl font-bold border-b pb-2">Vorgaben & Real-Time CSV-Beispiel</h2>
            <div class="text-xs text-gray-600 space-y-2">
                <p class="font-bold text-red-600 text-sm">Pflichtspalten in der ersten Zeile (Header):</p>
                <ul class="list-disc pl-5 space-y-0.5 font-semibold text-gray-700">
                    <li><code>contact_name</code> (muss vorhanden sein)</li>
                    <li><code>email</code> (muss vorhanden sein)</li>
                    <li><code>website</code> (muss vorhanden sein)</li>
                </ul>
                <p class="mt-3 text-gray-500 text-xs">
                    <strong>Zusätzliche Spalten:</strong> Die Spalten aus der CSV werden automatisch importiert, sofern der Kopfzeilenname exakt mit einem Feldnamen in der untenstehenden Tabelle übereinstimmt. Nicht übereinstimmende Spalten werden beim Importvorgang sicher ignoriert.
                </p>
                <p class="text-gray-500 text-xs">
                    <strong>Zeilen-Validierung:</strong> Jede Reihe muss mindestens eine Angabe in Name, E-Mail oder Webseite enthalten, andernfalls wird die Reihe übersprungen und im Importbericht protokolliert.
                </p>
            </div>

            <div class="overflow-x-auto border border-gray-200 rounded-lg max-w-full">
                <table class="w-full text-left border-collapse table-auto text-[10px] whitespace-nowrap">
                    <thead>
                        <tr class="bg-gray-50 border-b font-bold text-gray-600 uppercase tracking-wider">
                            <?php foreach ($db_columns as $col): ?>
                                <th class="p-2.5 border-r border-gray-200 text-center"><?php echo htmlspecialchars($col); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-500">
                        <?php if (!empty($sample_rows)): ?>
                            <?php foreach ($sample_rows as $row): ?>
                                <tr class="hover:bg-gray-50">
                                    <?php foreach ($db_columns as $col): ?>
                                        <td class="p-2.5 border-r border-gray-200 text-center">
                                            <?php
                                            if ($col === 'id') {
                                                echo '<span class="font-bold text-gray-700">' . htmlspecialchars($row[$col]) . '</span>';
                                            } elseif ($col === 'notes') {
                                                if (isset($row[$col]) && $row[$col] !== '') {
                                                    $notes_val = $row[$col];
                                                    if (mb_strlen($notes_val, 'UTF-8') > 25) {
                                                        echo htmlspecialchars(mb_substr($notes_val, 0, 25, 'UTF-8')) . '...';
                                                    } else {
                                                        echo htmlspecialchars($notes_val);
                                                    }
                                                } else {
                                                    echo '<span class="text-gray-300 italic">-</span>';
                                                }
                                            } else {
                                                echo (isset($row[$col]) && $row[$col] !== '') ? htmlspecialchars($row[$col]) : '<span class="text-gray-300 italic">-</span>';
                                            }
                                            ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo count($db_columns); ?>" class="p-4 text-center text-gray-400 italic">Noch keine Daten in der Datenbank vorhanden.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>