<?php
// Increase memory and safety limits for large imports
ini_set('memory_limit', '256M');
set_time_limit(120);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config.php';

// 1. Fetch DB Columns (excluding 'id' and 'created_at')
$col_stmt = $pdo->query("SHOW COLUMNS FROM kontakte");
$db_columns = array_diff($col_stmt->fetchAll(PDO::FETCH_COLUMN), ['id', 'created_at']);

$sample_stmt = $pdo->query("SELECT * FROM kontakte ORDER BY id DESC LIMIT 5");
$sample_rows = $sample_stmt->fetchAll(PDO::FETCH_ASSOC);

$message_html = '';
$step = 1; // Default step: Upload Form

// Helper: Ensure clean UTF-8 encoding for Excel/Windows exports
function clean_import_string($str) {
    if ($str === null) return null;
    $str = trim((string)$str);
    if ($str === '') return null;
    return mb_convert_encoding($str, 'UTF-8', 'UTF-8, ISO-8859-1, WINDOWS-1252');
}

// Handle Cancel / Reset
if (isset($_GET['action']) && $_GET['action'] === 'cancel') {
    if (isset($_SESSION['csv_temp_path']) && file_exists($_SESSION['csv_temp_path'])) {
        @unlink($_SESSION['csv_temp_path']);
    }
    unset($_SESSION['csv_temp_path'], $_SESSION['csv_headers'], $_SESSION['csv_separator']);
    header("Location: import2.php");
    exit;
}

// -------------------------------------------------------------
// STEP 1: HANDLE CSV FILE UPLOAD & EXTRACT HEADERS
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    if (is_uploaded_file($file)) {
        try {
            $temp_dir = sys_get_temp_dir();
            $temp_file = $temp_dir . '/csv_import_' . uniqid() . '.csv';
            
            if (!move_uploaded_file($file, $temp_file)) {
                throw new Exception("Fehler beim Speichern der temporären CSV-Datei.");
            }

            $handle = fopen($temp_file, "r");
            if ($handle !== FALSE) {
                $firstLine = fgets($handle);
                
                // Robust separator detection by occurrence count
                $semicolons = substr_count($firstLine, ';');
                $commas     = substr_count($firstLine, ',');
                $tabs       = substr_count($firstLine, "\t");
                $separator  = ($semicolons >= $commas && $semicolons >= $tabs) ? ';' : (($tabs > $commas) ? "\t" : ',');
                
                rewind($handle);

                $headers = fgetcsv($handle, 3000, $separator);
                fclose($handle);

                if (!$headers || empty(array_filter($headers))) {
                    @unlink($temp_file);
                    throw new Exception("Die CSV-Datei ist leer oder hat eine ungültige Kopfzeile.");
                }

                // Strip UTF-8 BOM if present on first header
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

                $_SESSION['csv_temp_path'] = $temp_file;
                $_SESSION['csv_headers']   = array_map('clean_import_string', $headers);
                $_SESSION['csv_separator'] = $separator;
                $step = 2; // Move to Mapping Step
            }
        } catch (Exception $e) {
            $message_html = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm font-medium">' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    } else {
        $message_html = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm font-medium">Bitte wählen Sie eine gültige CSV-Datei aus.</div>';
    }
}

// Check if currently in Step 2 (Mapping)
if (isset($_SESSION['csv_temp_path']) && file_exists($_SESSION['csv_temp_path']) && isset($_SESSION['csv_headers'])) {
    $step = 2;
}

// -------------------------------------------------------------
// STEP 2: PROCESS MAPPING & UPSERT (UPDATE OR INSERT)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_mapping'])) {
    try {
        if (!isset($_SESSION['csv_temp_path']) || !file_exists($_SESSION['csv_temp_path'])) {
            throw new Exception("Die hochgeladene Datei ist abgelaufen. Bitte laden Sie die Datei erneut hoch.");
        }

        $user_mapping = $_POST['mapping'] ?? [];
        
        // Filter out unmapped/ignored columns
        $mapped_fields = array_filter($user_mapping, function($val) {
            return !empty($val);
        });

        if (empty($mapped_fields)) {
            throw new Exception("Bitte weisen Sie mindestens einer CSV-Spalte ein Datenbank-Feld zu.");
        }

        $handle = fopen($_SESSION['csv_temp_path'], "r");
        if ($handle === FALSE) {
            throw new Exception("Fehler beim Öffnen der CSV-Datei.");
        }

        // Skip header row
        fgetcsv($handle, 3000, $_SESSION['csv_separator']);

        $pdo->beginTransaction();

        $insertedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $row_num = 1;

        // Prepared statement to check if exact contact name exists
        $stmt_find = $pdo->prepare("SELECT id FROM kontakte WHERE LOWER(TRIM(contact_name)) = LOWER(TRIM(:contact_name)) LIMIT 1");

        while (($row = fgetcsv($handle, 3000, $_SESSION['csv_separator'])) !== FALSE) {
            $row_num++;

            // Extract mapped row data with clean encoding
            $row_has_data = false;
            $row_data = [];
            foreach ($mapped_fields as $csv_idx => $db_field) {
                $val = isset($row[$csv_idx]) ? clean_import_string($row[$csv_idx]) : null;
                $row_data[$db_field] = $val;
                if ($val !== null) {
                    $row_has_data = true;
                }
            }

            // If row is 100% empty across all mapped columns, skip
            if (!$row_has_data) {
                $skippedCount++;
                continue;
            }

            $name_val = $row_data['contact_name'] ?? null;
            $existing_id = null;

            // Check for exact name match if contact_name was mapped & non-empty
            if (!empty($name_val)) {
                $stmt_find->execute([':contact_name' => $name_val]);
                $existing_id = $stmt_find->fetchColumn();
            }

            if ($existing_id) {
                // -------------------------------------------------------------
                // CASE 1: EXACT NAME EXISTS -> UPDATE & ENRICH EXISTING ROW
                // -------------------------------------------------------------
                $update_cols = [];
                $update_vals = [':id' => $existing_id];

                foreach ($row_data as $col => $val) {
                    // Update field if new CSV value is provided
                    if ($val !== null && $col !== 'id') {
                        $update_cols[] = "`$col` = :$col";
                        $update_vals[':' . $col] = $val;
                    }
                }

                if (!empty($update_cols)) {
                    $sql_update = "UPDATE kontakte SET " . implode(', ', $update_cols) . " WHERE id = :id";
                    $stmt_up = $pdo->prepare($sql_update);
                    $stmt_up->execute($update_vals);
                    $updatedCount++;
                }
            } else {
                // -------------------------------------------------------------
                // CASE 2: NAME DOES NOT EXIST -> INSERT NEW ROW
                // -------------------------------------------------------------
                // Smart fallback for empty contact_name to avoid broken UI
                if (empty($row_data['contact_name'])) {
                    if (!empty($row_data['institute_name'])) {
                        $row_data['contact_name'] = $row_data['institute_name'];
                    } elseif (!empty($row_data['email'])) {
                        $row_data['contact_name'] = $row_data['email'];
                    } else {
                        $row_data['contact_name'] = 'Unbenannter Kontakt';
                    }
                }

                $ins_cols = array_keys($row_data);
                $ins_placeholders = array_map(function($c) { return ":$c"; }, $ins_cols);
                
                $sql_insert = "INSERT INTO kontakte (`" . implode('`, `', $ins_cols) . "`) VALUES (" . implode(', ', $ins_placeholders) . ")";
                $stmt_ins = $pdo->prepare($sql_insert);
                
                $ins_params = [];
                foreach ($row_data as $c => $v) {
                    $ins_params[':' . $c] = $v;
                }
                $stmt_ins->execute($ins_params);
                $insertedCount++;
            }
        }
        
        fclose($handle);
        $pdo->commit();

        // Cleanup temp file & session
        @unlink($_SESSION['csv_temp_path']);
        unset($_SESSION['csv_temp_path'], $_SESSION['csv_headers'], $_SESSION['csv_separator']);

        $message_html .= '<div class="space-y-2 p-5 bg-green-50 border border-green-200 text-green-900 rounded-xl text-sm text-left shadow-sm">';
        $message_html .= '<h3 class="font-bold text-base text-green-800">✓ Import & Abgleich erfolgreich abgeschlossen!</h3>';
        $message_html .= '<ul class="list-disc pl-5 space-y-1 text-xs">';
        $message_html .= '<li><strong>' . $insertedCount . ' neue Kontakte</strong> erstellt.</li>';
        $message_html .= '<li><strong>' . $updatedCount . ' bestehende Kontakte</strong> mit neuen Daten aktualisiert (Name stimmte überein).</li>';
        if ($skippedCount > 0) {
            $message_html .= '<li class="text-gray-500">' . $skippedCount . ' vollständig leere Zeilen übersprungen.</li>';
        }
        $message_html .= '</ul>';
        $message_html .= '</div>';

        // Refresh sample table
        $sample_stmt = $pdo->query("SELECT * FROM kontakte ORDER BY id DESC LIMIT 5");
        $sample_rows = $sample_stmt->fetchAll(PDO::FETCH_ASSOC);

        $step = 1; // Return to Step 1

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message_html = '<div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm font-medium text-left">' . htmlspecialchars($e->getMessage()) . '</div>';
        $step = 2; // Stay on mapping step on error
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV Import & Abgleich (import2)</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen p-8 text-gray-800 flex flex-col items-center font-sans">

    <div class="w-full max-w-[95%] space-y-6">

        <!-- HEADER -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 flex flex-col md:flex-row justify-between items-center gap-4 shadow-sm">
            <div>
                <h1 class="text-3xl font-bold">CSV Import & Datenabgleich</h1>
                <p class="text-gray-600 mt-1">
                    Laden Sie Ihre CSV hoch und ordnen Sie die Spalten zu. Bei übereinstimmendem Namen wird der bestehende Kontakt aktualisiert, andernfalls wird ein neuer Kontakt erstellt.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="data.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2.5 px-5 rounded-lg text-sm transition-colors border border-gray-200">
                    Tabelle ansehen
                </a>
                <a href="index.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-5 rounded-lg text-sm shrink-0 transition-colors shadow-sm">
                    &larr; Zum CRM
                </a>
            </div>
        </div>

        <?php echo $message_html; ?>

        <?php if ($step === 1): ?>
            <!-- STEP 1: FILE UPLOAD FORM -->
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm w-full space-y-4">
                <h2 class="text-xl font-bold border-b pb-2">Schritt 1: CSV-Datei auswählen</h2>
                <p class="text-sm text-gray-500">
                    Wählen Sie Ihre <code>.csv</code> Datei aus. Im nächsten Schritt können Sie jede Spalte flexibel den Feldern in der Datenbank zuordnen.
                </p>

                <form method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row items-center gap-4 pt-2">
                    <input type="file" name="csv_file" accept=".csv" required class="block w-full md:w-auto text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-200 rounded-lg p-2 bg-gray-50">
                    <button type="submit" class="w-full md:w-56 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg text-sm transition-colors shadow-sm">
                        Hochladen & Spalten mappen &rarr;
                    </button>
                </form>
            </div>
        <?php else: ?>
            <!-- STEP 2: MANUAL COLUMN MAPPING FORM -->
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm w-full space-y-6">
                <div class="flex justify-between items-center border-b pb-3">
                    <div>
                        <h2 class="text-xl font-bold">Schritt 2: Spalten-Zuordnung (Mapping)</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Ordnen Sie die Kopfzeilen Ihrer CSV-Datei den entsprechenden Datenbank-Feldern zu.</p>
                    </div>
                    <a href="import2.php?action=cancel" class="text-xs text-red-600 hover:underline font-semibold">Abbrechen & neu starten</a>
                </div>

                <div class="bg-blue-50 border border-blue-200 text-blue-900 text-xs p-4 rounded-lg space-y-1">
                    <p class="font-bold">ℹ️ Funktionsweise des Datenabgleichs:</p>
                    <p>• <strong>Bestehender Name:</strong> Wenn eine Zeile denselben <code>contact_name</code> hat, wird der bestehende Kontakt um die neuen Informationen aus der CSV ergänzt/aktualisiert.</p>
                    <p>• <strong>Neuer Name / Kein Name:</strong> Es wird automatisch ein neuer Kontakt in der CRM-Datenbank angelegt.</p>
                    <p>• <strong>Keine Pflichtfelder:</strong> Zeilen mit leeren E-Mails, Telefonnummern oder Webseiten werden problemlos importiert.</p>
                </div>

                <form method="POST" class="space-y-6">
                    <div class="overflow-x-auto border border-gray-200 rounded-xl">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-gray-50 border-b font-bold text-gray-700 text-xs uppercase tracking-wider">
                                    <th class="p-3 border-r w-1/2">CSV-Spaltenkopf (Ihre Datei)</th>
                                    <th class="p-3 w-1/2">Datenbank-Feld (Ziel in CRM)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($_SESSION['csv_headers'] as $index => $csv_header): ?>
                                    <?php
                                    $clean_h = strtolower(trim(str_replace([' ', '_', '-', '.'], '', $csv_header ?? '')));
                                    ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="p-3 border-r font-medium text-gray-900 bg-gray-50/50">
                                            <span class="text-xs text-gray-400 mr-2">Spalte <?php echo ($index + 1); ?>:</span>
                                            <strong><?php echo htmlspecialchars($csv_header ?? ''); ?></strong>
                                        </td>
                                        <td class="p-3">
                                            <select name="mapping[<?php echo $index; ?>]" class="w-full bg-white border border-gray-300 rounded-lg p-2.5 text-xs font-medium focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                <option value="">-- Ignorieren (Nicht importieren) --</option>
                                                <?php foreach ($db_columns as $db_col): ?>
                                                    <?php 
                                                        $clean_db = strtolower(trim(str_replace([' ', '_', '-', '.'], '', $db_col)));
                                                        $selected = ($clean_h === $clean_db || strtolower(trim($csv_header ?? '')) === strtolower($db_col)) ? 'selected' : '';
                                                    ?>
                                                    <option value="<?php echo htmlspecialchars($db_col); ?>" <?php echo $selected; ?>>
                                                        <?php echo htmlspecialchars($db_col); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <a href="import2.php?action=cancel" class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition-colors">
                            Abbrechen
                        </a>
                        <button type="submit" name="submit_mapping" value="1" class="px-6 py-2.5 bg-green-600 hover:bg-green-700 text-white text-sm font-bold rounded-lg shadow-sm transition-colors flex items-center gap-2">
                            <span>Import & Abgleich jetzt ausführen</span> &rarr;
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- DATABASE PREVIEW TABLE -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm w-full space-y-4">
            <h2 class="text-xl font-bold border-b pb-2">Aktuelle Einträge in der Datenbank (Vorschau letzte 5)</h2>

            <div class="overflow-x-auto border border-gray-200 rounded-lg max-w-full">
                <table class="w-full text-left border-collapse table-auto text-[10px] whitespace-nowrap">
                    <thead>
                        <tr class="bg-gray-50 border-b font-bold text-gray-600 uppercase tracking-wider">
                            <th class="p-2.5 border-r border-gray-200 text-center">id</th>
                            <?php foreach ($db_columns as $col): ?>
                                <th class="p-2.5 border-r border-gray-200 text-center"><?php echo htmlspecialchars($col); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-500">
                        <?php if (!empty($sample_rows)): ?>
                            <?php foreach ($sample_rows as $row): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="p-2.5 border-r border-gray-200 text-center font-bold text-gray-700">
                                        <?php echo htmlspecialchars($row['id']); ?>
                                    </td>
                                    <?php foreach ($db_columns as $col): ?>
                                        <td class="p-2.5 border-r border-gray-200 text-center">
                                            <?php
                                            if ($col === 'notes') {
                                                if (!empty($row[$col])) {
                                                    $notes_val = $row[$col];
                                                    echo (mb_strlen($notes_val, 'UTF-8') > 25) 
                                                        ? htmlspecialchars(mb_substr($notes_val, 0, 25, 'UTF-8')) . '...' 
                                                        : htmlspecialchars($notes_val);
                                                } else {
                                                    echo '<span class="text-gray-300 italic">-</span>';
                                                }
                                            } else {
                                                echo (!empty($row[$col])) ? htmlspecialchars($row[$col]) : '<span class="text-gray-300 italic">-</span>';
                                            }
                                            ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo count($db_columns) + 1; ?>" class="p-4 text-center text-gray-400 italic">Noch keine Daten in der Datenbank vorhanden.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>