<?php

require_once 'config.php';


if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $view = isset($_GET['view']) && in_array($_GET['view'], ['kontakte', 'interaktionen', 'vorlagen', 'ai_messages', 'scheduled_emails']) ? $_GET['view'] : 'kontakte';
    $table_name = 'kontakte';
    $filename_prefix = 'kontakte';

    if ($view === 'interaktionen') {
        $table_name = 'interaktionen';
        $filename_prefix = 'interaktionen';
    } elseif ($view === 'vorlagen') {
        $table_name = 'email_templates';
        $filename_prefix = 'email_vorlagen';
    } elseif ($view === 'ai_messages') {
        $table_name = 'ai_messages';
        $filename_prefix = 'ai_nachrichten';
    } elseif ($view === 'scheduled_emails') {
        $table_name = 'scheduled_emails';
        $filename_prefix = 'geplante_emails';
    }

    $stmt = $pdo->query("SELECT * FROM `$table_name` ORDER BY id ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename_prefix . '_export_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF"); 

    if (!empty($rows)) {
        fputcsv($output, array_keys($rows[0]), ',');
        foreach ($rows as $row) {
            fputcsv($output, $row, ',');
        }
    } else {
        $col_stmt = $pdo->query("SHOW COLUMNS FROM `$table_name`");
        $cols = $col_stmt->fetchAll(PDO::FETCH_COLUMN);
        fputcsv($output, $cols, ',');
    }
    fclose($output);
    exit();
}

if (!function_exists('format_external_url')) {
    function format_external_url($url) {
        $url = trim($url);
        if (empty($url)) {
            return '#';
        }
        if (!preg_match('/^https?:\/\//i', $url)) {
            return 'https://' . $url;
        }
        return $url;
    }
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['quick_save_notes'])) {
        $contact_id = (int)$_POST['contact_id'];
        $notes = $_POST['notes'];
        $stmt = $pdo->prepare("UPDATE kontakte SET notes = :notes WHERE id = :id");
        $stmt->execute(['notes' => $notes, 'id' => $contact_id]);
        $msg = "Notizen erfolgreich gespeichert!";
        header("Location: data.php?success_msg=" . urlencode($msg));
        exit();
    }

    
    if (isset($_POST['create_empty_contact'])) {
        $stmt = $pdo->prepare("INSERT INTO kontakte (contact_name) VALUES (:name)");
        $stmt->execute(['name' => 'Neuer Kontakt']);
        $new_id = $pdo->lastInsertId();
        $msg = "Leerer Kontakt erfolgreich erstellt! Füllen Sie die Details unten aus.";
        header("Location: data.php?edit_kontakt=" . $new_id . "&success_msg=" . urlencode($msg));
        exit();
    }

    
    if (isset($_POST['create_empty_template'])) {
        $stmt = $pdo->prepare("INSERT INTO email_templates (name, subject, body) VALUES (:name, :subject, :body)");
        $stmt->execute([
            'name' => 'Neue Vorlage',
            'subject' => 'Betreff der E-Mail',
            'body' => "<p>Sehr geehrte Damen und Herren,</p><p><br></p><p>Inhalt Ihrer E-Mail...</p>"
        ]);
        $new_id = $pdo->lastInsertId();
        $msg = "Leere Vorlage erfolgreich erstellt! Füllen Sie die Details unten aus.";
        header("Location: data.php?edit_template=" . $new_id . "&success_msg=" . urlencode($msg) . "&view=vorlagen");
        exit();
    }

    
    if (isset($_POST['delete_kontakt'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM kontakte WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $msg = "Kontakt erfolgreich gelöscht!";
    }

    
    if (isset($_POST['delete_interaktion'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM interaktionen WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $msg = "Interaktion erfolgreich gelöscht!";
    }

    
    if (isset($_POST['delete_template'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM email_templates WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $msg = "E-Mail-Vorlage erfolgreich gelöscht!";
    }

    
    if (isset($_POST['delete_ai_message'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM ai_messages WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $msg = "AI-Nachricht erfolgreich gelöscht!";
    }

    
    if (isset($_POST['delete_scheduled_email'])) {
        $id = (int)$_POST['id'];
        
        $stmt_files = $pdo->prepare("SELECT attachments FROM scheduled_emails WHERE id = :id");
        $stmt_files->execute(['id' => $id]);
        $files_json = $stmt_files->fetchColumn();
        if (!empty($files_json)) {
            $files = json_decode($files_json, true);
            if (is_array($files)) {
                foreach ($files as $f) {
                    if (file_exists($f['path'])) {
                        unlink($f['path']);
                    }
                }
            }
        }

        $stmt = $pdo->prepare("DELETE FROM scheduled_emails WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $msg = "Geplante E-Mail erfolgreich gelöscht!";
    }

    
    if (isset($_POST['save_kontakt'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE kontakte SET
            institute_name = :institute_name,
            contact_name = :contact_name,
            first_name = :first_name,
            last_name = :last_name,
            gender = :gender,
            email = :email,
            website = :website,
            linkedin = :linkedin,
            xing = :xing,
            instagram = :instagram,
            phone = :phone,
            language = :language,
            contact_status = :contact_status,
            lead_source = :lead_source,
            street_address = :street_address,
            city = :city,
            zip_code = :zip_code,
            country = :country,
            notes = :notes,
            nlp_status = :nlp_status,
            nlp_coach = :nlp_coach,
            is_customer = :is_customer
            WHERE id = :id");
        $stmt->execute([
            'id' => $id,
            'institute_name' => $_POST['institute_name'],
            'contact_name' => $_POST['contact_name'],
            'first_name' => $_POST['first_name'],
            'last_name' => $_POST['last_name'],
            'gender' => $_POST['gender'],
            'email' => $_POST['email'],
            'website' => $_POST['website'],
            'linkedin' => $_POST['linkedin'],
            'xing' => $_POST['xing'],
            'instagram' => $_POST['instagram'],
            'phone' => $_POST['phone'],
            'language' => $_POST['language'],
            'contact_status' => $_POST['contact_status'],
            'lead_source' => $_POST['lead_source'],
            'street_address' => $_POST['street_address'],
            'city' => $_POST['city'],
            'zip_code' => $_POST['zip_code'],
            'country' => $_POST['country'],
            'notes' => $_POST['notes'],
            'nlp_status' => $_POST['nlp_status'],
            'nlp_coach' => (int)$_POST['nlp_coach'],
            'is_customer' => (int)$_POST['is_customer']
        ]);
        $msg = "Kontakt erfolgreich aktualisiert!";
        header("Location: data.php?success_msg=" . urlencode($msg));
        exit();
    }

    
    if (isset($_POST['save_interaktion'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE interaktionen SET nachricht = :nachricht, sent = :sent, channel = :channel WHERE id = :id");
        $stmt->execute([
            'id' => $id,
            'nachricht' => $_POST['nachricht'],
            'sent' => (int)$_POST['sent'],
            'channel' => $_POST['channel']
        ]);
        $msg = "Interaktion erfolgreich aktualisiert!";
        header("Location: data.php?success_msg=" . urlencode($msg) . "&view=interaktionen");
        exit();
    }

    
    if (isset($_POST['save_template'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE email_templates SET name = :name, subject = :subject, body = :body WHERE id = :id");
        $stmt->execute([
            'id' => $id,
            'name' => $_POST['name'],
            'subject' => $_POST['subject'],
            'body' => $_POST['body']
        ]);
        $msg = "Vorlage erfolgreich aktualisiert!";
        header("Location: data.php?success_msg=" . urlencode($msg) . "&view=vorlagen");
        exit();
    }

    
    if (isset($_POST['save_ai_message'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE ai_messages SET content = :content, role = :role WHERE id = :id");
        $stmt->execute([
            'id' => $id,
            'content' => $_POST['content'],
            'role' => $_POST['role']
        ]);
        $msg = "AI-Nachricht erfolgreich aktualisiert!";
        header("Location: data.php?success_msg=" . urlencode($msg) . "&view=ai_messages");
        exit();
    }

    
    if (isset($_POST['save_scheduled_email'])) {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE scheduled_emails SET email_to = :email_to, subject = :subject, body = :body, scheduled_at = :scheduled_at, status = :status WHERE id = :id");
        $stmt->execute([
            'id' => $id,
            'email_to' => $_POST['email_to'],
            'subject' => $_POST['subject'],
            'body' => $_POST['body'],
            'scheduled_at' => $_POST['scheduled_at'],
            'status' => $_POST['status']
        ]);
        $msg = "Geplante E-Mail erfolgreich aktualisiert!";
        header("Location: data.php?success_msg=" . urlencode($msg) . "&view=scheduled_emails");
        exit();
    }
}


if (isset($_GET['success_msg'])) {
    $msg = $_GET['success_msg'];
}

$edit_kontakt = null;
if (isset($_GET['edit_kontakt'])) {
    $stmt = $pdo->prepare("SELECT * FROM kontakte WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['edit_kontakt']]);
    $edit_kontakt = $stmt->fetch();
}

$edit_interaktion = null;
if (isset($_GET['edit_interaktion'])) {
    $stmt = $pdo->prepare("SELECT * FROM interaktionen WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['edit_interaktion']]);
    $edit_interaktion = $stmt->fetch();
}

$edit_template = null;
if (isset($_GET['edit_template'])) {
    $stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['edit_template']]);
    $edit_template = $stmt->fetch();
}

$edit_ai_message = null;
if (isset($_GET['edit_ai_message'])) {
    $stmt = $pdo->prepare("SELECT am.*, k.contact_name FROM ai_messages am LEFT JOIN kontakte k ON am.kontakt_id = k.id WHERE am.id = :id");
    $stmt->execute(['id' => (int)$_GET['edit_ai_message']]);
    $edit_ai_message = $stmt->fetch();
}

$edit_scheduled_email = null;
if (isset($_GET['edit_scheduled_email'])) {
    $stmt = $pdo->prepare("SELECT * FROM scheduled_emails WHERE id = :id");
    $stmt->execute(['id' => (int)$_GET['edit_scheduled_email']]);
    $edit_scheduled_email = $stmt->fetch();
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
if ($limit < 50) {
    $limit = 50;
}


$db_columns = [];
try {
    $col_stmt = $pdo->query("SHOW COLUMNS FROM kontakte");
    $db_columns = $col_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $msg = "Schema-Fehler: " . htmlspecialchars($e->getMessage());
}


$all_kontakte = [];
$total_kontakte_count = 0;
try {
    if ($q !== '') {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM kontakte WHERE id = :id OR contact_name LIKE :like OR email LIKE :like OR website LIKE :like OR institute_name LIKE :like");
        $count_stmt->execute(['id' => $q, 'like' => "%$q%"]);
        $total_kontakte_count = $count_stmt->fetchColumn();

        $stmt_kontakte = $pdo->prepare("SELECT * FROM kontakte WHERE id = :id OR contact_name LIKE :like OR email LIKE :like OR website LIKE :like OR institute_name LIKE :like ORDER BY id DESC LIMIT :limit");
        $stmt_kontakte->bindValue(':id', $q, PDO::PARAM_STR);
        $stmt_kontakte->bindValue(':like', "%$q%", PDO::PARAM_STR);
        $stmt_kontakte->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_kontakte->execute();
    } else {
        $total_kontakte_count = $pdo->query("SELECT COUNT(*) FROM kontakte")->fetchColumn();
        $stmt_kontakte = $pdo->prepare("SELECT * FROM kontakte ORDER BY id DESC LIMIT :limit");
        $stmt_kontakte->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_kontakte->execute();
    }
    $all_kontakte = $stmt_kontakte->fetchAll();
} catch (PDOException $e) {
    $msg = "Datenbankfehler beim Laden der Kontakte: " . htmlspecialchars($e->getMessage());
}


$all_interaktionen = [];
$total_interaktionen_count = 0;
try {
    if ($q !== '') {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM interaktionen i LEFT JOIN kontakte k ON i.kontakt_id = k.id WHERE i.id = :id OR i.nachricht LIKE :like OR k.contact_name LIKE :like");
        $count_stmt->execute(['id' => $q, 'like' => "%$q%"]);
        $total_interaktionen_count = $count_stmt->fetchColumn();

        $stmt_interaktionen = $pdo->prepare("SELECT i.*, k.contact_name FROM interaktionen i LEFT JOIN kontakte k ON i.kontakt_id = k.id WHERE i.id = :id OR i.nachricht LIKE :like OR k.contact_name LIKE :like ORDER BY i.id DESC LIMIT :limit");
        $stmt_interaktionen->bindValue(':id', $q, PDO::PARAM_STR);
        $stmt_interaktionen->bindValue(':like', "%$q%", PDO::PARAM_STR);
        $stmt_interaktionen->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_interaktionen->execute();
    } else {
        $total_interaktionen_count = $pdo->query("SELECT COUNT(*) FROM interaktionen")->fetchColumn();
        $stmt_interaktionen = $pdo->prepare("SELECT i.*, k.contact_name FROM interaktionen i LEFT JOIN kontakte k ON i.kontakt_id = k.id ORDER BY i.id DESC LIMIT :limit");
        $stmt_interaktionen->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_interaktionen->execute();
    }
    $all_interaktionen = $stmt_interaktionen->fetchAll();
} catch (PDOException $e) {
    $msg = "Datenbankfehler beim Laden der Interaktionen: " . htmlspecialchars($e->getMessage());
}


$all_templates = [];
$total_templates_count = 0;
try {
    if ($q !== '') {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM email_templates WHERE id = :id OR name LIKE :like OR subject LIKE :like OR body LIKE :like");
        $count_stmt->execute(['id' => $q, 'like' => "%$q%"]);
        $total_templates_count = $count_stmt->fetchColumn();

        $stmt_templates = $pdo->prepare("SELECT * FROM email_templates WHERE id = :id OR name LIKE :like OR subject LIKE :like OR body LIKE :like ORDER BY id DESC LIMIT :limit");
        $stmt_templates->bindValue(':id', $q, PDO::PARAM_STR);
        $stmt_templates->bindValue(':like', "%$q%", PDO::PARAM_STR);
        $stmt_templates->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_templates->execute();
    } else {
        $total_templates_count = $pdo->query("SELECT COUNT(*) FROM email_templates")->fetchColumn();
        $stmt_templates = $pdo->prepare("SELECT * FROM email_templates ORDER BY id DESC LIMIT :limit");
        $stmt_templates->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_templates->execute();
    }
    $all_templates = $stmt_templates->fetchAll();
} catch (PDOException $e) {
    $msg = "Datenbankfehler beim Laden der E-Mail-Vorlagen: " . htmlspecialchars($e->getMessage());
}


$all_ai_messages = [];
$total_ai_messages_count = 0;
try {
    if ($q !== '') {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM ai_messages am LEFT JOIN kontakte k ON am.kontakt_id = k.id WHERE am.id = :id OR am.content LIKE :like OR k.contact_name LIKE :like");
        $count_stmt->execute(['id' => $q, 'like' => "%$q%"]);
        $total_ai_messages_count = $count_stmt->fetchColumn();

        $stmt_ai_messages = $pdo->prepare("SELECT am.*, k.contact_name FROM ai_messages am LEFT JOIN kontakte k ON am.kontakt_id = k.id WHERE am.id = :id OR am.content LIKE :like OR k.contact_name LIKE :like ORDER BY am.id DESC LIMIT :limit");
        $stmt_ai_messages->bindValue(':id', $q, PDO::PARAM_STR);
        $stmt_ai_messages->bindValue(':like', "%$q%", PDO::PARAM_STR);
        $stmt_ai_messages->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_ai_messages->execute();
    } else {
        $total_ai_messages_count = $pdo->query("SELECT COUNT(*) FROM ai_messages")->fetchColumn();
        $stmt_ai_messages = $pdo->prepare("SELECT am.*, k.contact_name FROM ai_messages am LEFT JOIN kontakte k ON am.kontakt_id = k.id ORDER BY am.id DESC LIMIT :limit");
        $stmt_ai_messages->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_ai_messages->execute();
    }
    $all_ai_messages = $stmt_ai_messages->fetchAll();
} catch (PDOException $e) {
    $total_ai_messages_count = 0;
}


$all_scheduled_emails = [];
$total_scheduled_emails_count = 0;
try {
    if ($q !== '') {
        $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM scheduled_emails WHERE id = :id OR email_to LIKE :like OR subject LIKE :like OR body LIKE :like");
        $count_stmt->execute(['id' => $q, 'like' => "%$q%"]);
        $total_scheduled_emails_count = $count_stmt->fetchColumn();

        $stmt_se = $pdo->prepare("SELECT se.*, k.contact_name FROM scheduled_emails se LEFT JOIN kontakte k ON se.kontakt_id = k.id WHERE se.id = :id OR se.email_to LIKE :like OR se.subject LIKE :like OR se.body LIKE :like ORDER BY se.id DESC LIMIT :limit");
        $stmt_se->bindValue(':id', $q, PDO::PARAM_STR);
        $stmt_se->bindValue(':like', "%$q%", PDO::PARAM_STR);
        $stmt_se->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_se->execute();
    } else {
        $total_scheduled_emails_count = $pdo->query("SELECT COUNT(*) FROM scheduled_emails")->fetchColumn();
        $stmt_se = $pdo->prepare("SELECT se.*, k.contact_name FROM scheduled_emails se LEFT JOIN kontakte k ON se.kontakt_id = k.id ORDER BY se.id DESC LIMIT :limit");
        $stmt_se->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt_se->execute();
    }
    $all_scheduled_emails = $stmt_se->fetchAll();
} catch (PDOException $e) {
    $total_scheduled_emails_count = 0;
}


$default_view = 'kontakte';
if (isset($_GET['view'])) {
    if (in_array($_GET['view'], ['kontakte', 'interaktionen', 'vorlagen', 'ai_messages', 'scheduled_emails'])) {
        $default_view = $_GET['view'];
    }
} elseif (isset($_GET['edit_interaktion'])) {
    $default_view = 'interaktionen';
} elseif (isset($_GET['edit_template'])) {
    $default_view = 'vorlagen';
} elseif (isset($_GET['edit_ai_message'])) {
    $default_view = 'ai_messages';
} elseif (isset($_GET['edit_scheduled_email'])) {
    $default_view = 'scheduled_emails';
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Datenbank verwalten</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
    <style>
        .ql-snow .ql-picker-label { display: flex; align-items: center; }
        .ql-snow .ql-color-picker .ql-picker-label svg, .ql-snow .ql-icon-picker .ql-picker-label svg { display: inline-block; }
        #quill-template-wrapper { position: relative; }
        #quill-template-wrapper .ql-toolbar { border-top-left-radius: 0.5rem; border-top-right-radius: 0.5rem; border-color: #d1d5db; }
        #quill-template-wrapper .ql-container { border-bottom-left-radius: 0.5rem; border-bottom-right-radius: 0.5rem; border-color: #d1d5db; }
        .ql-snow .ql-tooltip { left: 16px !important; white-space: nowrap; z-index: 50; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-radius: 0.375rem; }
        .ql-snow .ql-tooltip input[type="text"] { min-width: 220px; border-radius: 0.25rem; }
        .ql-editor img { max-width: 100%; height: auto; border-radius: 0.375rem; cursor: pointer; transition: outline 0.15s ease; }
        .ql-editor img.active-image { outline: 3px solid #2563eb !important; outline-offset: 3px; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen p-8 text-gray-800">
<div class="mx-auto space-y-8 max-w-[95%] w-full">
    
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center bg-white p-6 rounded-xl border border-gray-200 gap-4 shadow-sm">
        <div>
            <h1 class="text-3xl font-bold">Datenbank-Manager</h1>
            <p class="text-gray-600 mt-1">Diese Seite kann zur manuellen Verwaltung der Datenbank verwendet werden.</p>
        </div>
        
        <div class="flex items-center gap-4 self-end md:self-auto">
            <div class="bg-gray-100 p-1.5 rounded-lg border border-gray-200 flex flex-wrap gap-1">
                <button id="tab-kontakte" onclick="switchView('kontakte')" class="px-4 py-2 rounded-md font-semibold text-sm transition-all">
                    Kontakte (<?php echo $total_kontakte_count; ?>)
                </button>
                <button id="tab-interaktionen" onclick="switchView('interaktionen')" class="px-4 py-2 rounded-md font-semibold text-sm transition-all">
                    Interaktionen (<?php echo $total_interaktionen_count; ?>)
                </button>
                <button id="tab-vorlagen" onclick="switchView('vorlagen')" class="px-4 py-2 rounded-md font-semibold text-sm transition-all">
                    Email-Vorlagen (<?php echo $total_templates_count; ?>)
                </button>
                <button id="tab-ai_messages" onclick="switchView('ai_messages')" class="px-4 py-2 rounded-md font-semibold text-sm transition-all">
                    AI-Nachrichten (<?php echo $total_ai_messages_count; ?>)
                </button>
                <button id="tab-scheduled_emails" onclick="switchView('scheduled_emails')" class="px-4 py-2 rounded-md font-semibold text-sm transition-all">
                    Geplante E-Mails (<?php echo $total_scheduled_emails_count; ?>)
                </button>
            </div>
            <a id="export-btn" href="data.php?export=csv&view=<?php echo htmlspecialchars($default_view); ?>" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-5 rounded-lg text-sm shrink-0 flex items-center gap-1.5 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Export
            </a>
            <a href="index.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-5 rounded-lg text-sm shrink-0 shadow-sm">
                &larr; Zum CRM
            </a>
        </div>
    </div>

    
    <div class="bg-white p-6 rounded-xl border border-gray-200 flex flex-col md:flex-row justify-between items-center gap-4 shadow-sm">
        <form method="GET" action="data.php" class="flex flex-1 w-full gap-2">
            <input type="hidden" id="search-view-input" name="view" value="<?php echo htmlspecialchars($default_view); ?>">
            <input type="hidden" name="limit" value="<?php echo $limit; ?>">
            <input type="search" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Suchen nach ID, Name, E-Mail, Webseite, Nachricht..." class="flex-1 bg-gray-50 border border-gray-300 rounded-lg py-2.5 px-4 text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white font-bold py-2.5 px-6 rounded-lg text-sm transition-all">Suchen</button>
            <?php if ($q !== ''): ?>
                <a href="data.php?view=<?php echo htmlspecialchars($default_view); ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2.5 px-4 rounded-lg text-sm flex justify-center items-center">Leeren</a>
            <?php endif; ?>
        </form>
        
        <div id="create-btn-kontakte" class="shrink-0 w-full md:w-auto">
            <form method="POST" action="data.php">
                <button type="submit" name="create_empty_contact" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-6 rounded-lg text-sm flex justify-center items-center gap-1 transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Leerer Kontakt erstellen
                </button>
            </form>
        </div>
        <div id="create-btn-vorlagen" class="shrink-0 w-full md:w-auto hidden">
            <form method="POST" action="data.php">
                <button type="submit" name="create_empty_template" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-6 rounded-lg text-sm flex justify-center items-center gap-1 transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Neue Vorlage erstellen
                </button>
            </form>
        </div>
    </div>

    
    <?php if (!empty($msg)): ?>
        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 text-blue-700 font-medium rounded-r-lg shadow-sm">
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    
    <?php if ($edit_kontakt): ?>
        <div class="bg-white p-8 rounded-xl border-2 border-blue-500 shadow-md space-y-6">
            <h2 class="text-2xl font-bold text-gray-900">Kontakt bearbeiten: <?php echo htmlspecialchars($edit_kontakt['contact_name'] ?? ''); ?></h2>
            <form method="POST" action="data.php" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <input type="hidden" name="id" value="<?php echo $edit_kontakt['id']; ?>">
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Name Institut</label>
                    <input type="text" name="institute_name" value="<?php echo htmlspecialchars($edit_kontakt['institute_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Name (Kontaktperson)</label>
                    <input type="text" name="contact_name" value="<?php echo htmlspecialchars($edit_kontakt['contact_name'] ?? ''); ?>" required class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Vorname</label>
                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($edit_kontakt['first_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Nachname</label>
                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($edit_kontakt['last_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($edit_kontakt['email'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Webseite</label>
                    <input type="text" name="website" value="<?php echo htmlspecialchars($edit_kontakt['website'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">LinkedIn</label>
                    <input type="text" name="linkedin" value="<?php echo htmlspecialchars($edit_kontakt['linkedin'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Xing</label>
                    <input type="text" name="xing" value="<?php echo htmlspecialchars($edit_kontakt['xing'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Instagram</label>
                    <input type="text" name="instagram" value="<?php echo htmlspecialchars($edit_kontakt['instagram'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Telefon</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($edit_kontakt['phone'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Sprache</label>
                    <input type="text" name="language" value="<?php echo htmlspecialchars($edit_kontakt['language'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Status</label>
                    <select name="contact_status" class="w-full border border-gray-300 rounded p-2.5 mt-1 bg-white">
                        <option value="Entdeckt" <?php echo (isset($edit_kontakt['contact_status']) && strtolower($edit_kontakt['contact_status']) === 'entdeckt') ? 'selected' : ''; ?>>Entdeckt</option>
                        <option value="Kontaktiert" <?php echo (isset($edit_kontakt['contact_status']) && strtolower($edit_kontakt['contact_status']) === 'kontaktiert') ? 'selected' : ''; ?>>Kontaktiert</option>
                        <option value="Kein Interesse" <?php echo (isset($edit_kontakt['contact_status']) && strtolower($edit_kontakt['contact_status']) === 'kein interesse') ? 'selected' : ''; ?>>Kein Interesse</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Quelle</label>
                    <input type="text" name="lead_source" value="<?php echo htmlspecialchars($edit_kontakt['lead_source'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Geschlecht</label>
                    <select name="gender" class="w-full border border-gray-300 rounded p-2.5 mt-1 bg-white">
                        <option value="" <?php echo empty($edit_kontakt['gender']) ? 'selected' : ''; ?>>-- Auswählen --</option>
                        <option value="Männlich" <?php echo (isset($edit_kontakt['gender']) && ($edit_kontakt['gender'] === 'Männlich' || $edit_kontakt['gender'] === 'male')) ? 'selected' : ''; ?>>Männlich</option>
                        <option value="Weiblich" <?php echo (isset($edit_kontakt['gender']) && ($edit_kontakt['gender'] === 'Weiblich' || $edit_kontakt['gender'] === 'female')) ? 'selected' : ''; ?>>Weiblich</option>
                        <option value="Divers" <?php echo (isset($edit_kontakt['gender']) && ($edit_kontakt['gender'] === 'Divers' || $edit_kontakt['gender'] === 'other')) ? 'selected' : ''; ?>>Divers</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Bestehender Kunde</label>
                    <select name="is_customer" class="w-full border border-gray-300 rounded p-2.5 mt-1 bg-white">
                        <option value="0" <?php echo (isset($edit_kontakt['is_customer']) && (int)$edit_kontakt['is_customer'] === 0) ? 'selected' : ''; ?>>Nein</option>
                        <option value="1" <?php echo (isset($edit_kontakt['is_customer']) && (int)$edit_kontakt['is_customer'] === 1) ? 'selected' : ''; ?>>Ja</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">NLP Status</label>
                    <select name="nlp_status" class="w-full border border-gray-300 rounded p-2.5 mt-1 bg-white">
                        <option value="" <?php echo empty($edit_kontakt['nlp_status']) ? 'selected' : ''; ?>>-- Auswählen --</option>
                        <option value="Trainer" <?php echo (isset($edit_kontakt['nlp_status']) && $edit_kontakt['nlp_status'] === 'Trainer') ? 'selected' : ''; ?>>Trainer</option>
                        <option value="Master" <?php echo (isset($edit_kontakt['nlp_status']) && $edit_kontakt['nlp_status'] === 'Master') ? 'selected' : ''; ?>>Master</option>
                        <option value="Practitioner" <?php echo (isset($edit_kontakt['nlp_status']) && $edit_kontakt['nlp_status'] === 'Practitioner') ? 'selected' : ''; ?>>Practitioner</option>
                        <option value="Master Trainer" <?php echo (isset($edit_kontakt['nlp_status']) && in_array($edit_kontakt['nlp_status'], ['Master Trainer', 'Master & Trainer'])) ? 'selected' : ''; ?>>Master Trainer</option>
                        <option value="Other" <?php echo (isset($edit_kontakt['nlp_status']) && ($edit_kontakt['nlp_status'] === 'Other' || strtolower($edit_kontakt['nlp_status']) === 'other')) ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">NLP Coach</label>
                    <select name="nlp_coach" class="w-full border border-gray-300 rounded p-2.5 mt-1 bg-white">
                        <option value="0" <?php echo (isset($edit_kontakt['nlp_coach']) && (int)$edit_kontakt['nlp_coach'] === 0) ? 'selected' : ''; ?>>Nein</option>
                        <option value="1" <?php echo (isset($edit_kontakt['nlp_coach']) && (int)$edit_kontakt['nlp_coach'] === 1) ? 'selected' : ''; ?>>Ja</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">strasse_no</label>
                    <input type="text" name="street_address" value="<?php echo htmlspecialchars($edit_kontakt['street_address'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Stadt</label>
                    <input type="text" name="city" value="<?php echo htmlspecialchars($edit_kontakt['city'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">PLZ</label>
                    <input type="text" name="zip_code" value="<?php echo htmlspecialchars($edit_kontakt['zip_code'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Land</label>
                    <input type="text" name="country" value="<?php echo htmlspecialchars($edit_kontakt['country'] ?? ''); ?>" class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-sm font-semibold text-gray-600">Notizen</label>
                    <textarea name="notes" rows="3" class="w-full border border-gray-300 rounded p-2 mt-1"><?php echo htmlspecialchars($edit_kontakt['notes'] ?? ''); ?></textarea>
                </div>
                <div class="md:col-span-3 flex gap-4">
                    <button type="submit" name="save_kontakt" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg">Speichern</button>
                    <a href="data.php?view=kontakte" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-3 px-6 rounded-lg">Abbrechen</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    
    <?php if ($edit_interaktion): ?>
        <div class="bg-white p-8 rounded-xl border-2 border-green-500 shadow-md space-y-6">
            <h2 class="text-2xl font-bold text-gray-900">Interaktion bearbeiten</h2>
            <form method="POST" action="data.php" class="space-y-4">
                <input type="hidden" name="id" value="<?php echo $edit_interaktion['id']; ?>">
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Nachricht</label>
                    <textarea name="nachricht" rows="4" required class="w-full border border-gray-300 rounded p-3 mt-1 text-lg"><?php echo htmlspecialchars($edit_interaktion['nachricht'] ?? ''); ?></textarea>
                </div>
                <div class="flex flex-col md:flex-row gap-6">
                    <div class="flex-1">
                        <label class="block text-sm font-semibold text-gray-600 mb-1">Richtung</label>
                        <select name="sent" class="w-full border border-gray-300 rounded p-2">
                            <option value="1" <?php echo $edit_interaktion['sent'] == 1 ? 'selected' : ''; ?>>Gesendet (Ausgehend)</option>
                            <option value="0" <?php echo $edit_interaktion['sent'] == 0 ? 'selected' : ''; ?>>Empfangen (Eingehend)</option>
                        </select>
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-semibold text-gray-600 mb-1">Kanal</label>
                        <select name="channel" class="w-full border border-gray-300 rounded p-2">
                            <option value="" <?php echo empty($edit_interaktion['channel']) ? 'selected' : ''; ?>>-- Kein Kanal --</option>
                            <option value="LinkedIn" <?php echo ($edit_interaktion['channel'] ?? '') === 'LinkedIn' ? 'selected' : ''; ?>>LinkedIn</option>
                            <option value="Xing" <?php echo ($edit_interaktion['channel'] ?? '') === 'Xing' ? 'selected' : ''; ?>>Xing</option>
                            <option value="Instagram" <?php echo ($edit_interaktion['channel'] ?? '') === 'Instagram' ? 'selected' : ''; ?>>Instagram</option>
                            <option value="Email" <?php echo ($edit_interaktion['channel'] ?? '') === 'Email' ? 'selected' : ''; ?>>Email</option>
                            <option value="Telefon" <?php echo ($edit_interaktion['channel'] ?? '') === 'Telefon' ? 'selected' : ''; ?>>Telefon</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-4">
                    <button type="submit" name="save_interaktion" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg">Speichern</button>
                    <a href="data.php?view=interaktionen" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-3 px-6 rounded-lg">Abbrechen</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    
    <?php if ($edit_template): ?>
        <div class="bg-white p-8 rounded-xl border-2 border-green-500 shadow-md space-y-6">
            <h2 class="text-2xl font-bold text-gray-900">Email-Vorlage bearbeiten: <?php echo htmlspecialchars($edit_template['name'] ?? ''); ?></h2>
            <form id="template-edit-form" method="POST" action="data.php" class="space-y-4">
                <input type="hidden" name="id" value="<?php echo $edit_template['id']; ?>">
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Name der Vorlage</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($edit_template['name'] ?? ''); ?>" required class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Standard-Betreff</label>
                    <input type="text" name="subject" value="<?php echo htmlspecialchars($edit_template['subject'] ?? ''); ?>" required class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-semibold text-gray-600">Standard-Inhalt / Nachricht</label>
                        <div class="flex items-center bg-gray-100 p-0.5 rounded-lg border border-gray-200">
                            <button type="button" id="tab-tmpl-visual" onclick="setTemplateEditorMode('visual')" class="px-3 py-1 text-xs font-bold rounded-md bg-white text-blue-600 shadow-sm transition-all cursor-pointer">Visuell</button>
                            <button type="button" id="tab-tmpl-html" onclick="setTemplateEditorMode('html')" class="px-3 py-1 text-xs font-semibold rounded-md text-gray-600 hover:text-gray-900 transition-all cursor-pointer">&lt;/&gt; HTML Code</button>
                        </div>
                    </div>

                    <!-- Horizontal Variable Buttons for Templates -->
                    <div class="mb-3 p-3 bg-gray-50 border border-gray-200 rounded-lg space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-700 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                </svg>
                                Variablen einfügen (Klick fügt an Cursor-Position ein):
                            </span>
                            <span class="text-[11px] text-gray-400">Betreff oder Nachricht anklicken, dann Variable wählen</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((institut)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Name Institut</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((name)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Name (Kontaktperson)</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((vorname)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Vorname</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((nachname)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Nachname</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((email)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ E-Mail</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((webseite)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Webseite</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((telefon)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Telefon</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((linkedin)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ LinkedIn</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((xing)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Xing</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((instagram)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Instagram</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((strasse)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Straße & Nr.</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((plz)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ PLZ</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((stadt)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Stadt</button>
                            <button type="button" onmousedown="event.preventDefault()" onclick="insertTmplVariable('(((land)))')" class="px-2.5 py-1 bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 border border-gray-300 rounded text-xs font-medium text-gray-700 shadow-sm transition-all cursor-pointer">+ Land</button>
                        </div>
                    </div>

                    <input type="hidden" name="body" id="template_body_hidden">

                    <div id="quill-template-wrapper" class="bg-white shadow-sm">
                        <div id="template-editor" style="min-height: 260px; font-size: 15px;" class="font-sans leading-relaxed"></div>
                        
                        <!-- Floating Image Actions Toolbar for Templates -->
                        <div id="tmpl-image-action-toolbar" class="hidden absolute z-50 bg-white border border-gray-300 rounded-lg shadow-xl p-1.5 flex items-center gap-1.5 text-xs select-none">
                            <button type="button" onclick="setTmplImageAlign('left')" class="p-1.5 hover:bg-gray-100 rounded text-gray-700 transition-colors" title="Links ausrichten">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h14"/></svg>
                            </button>
                            <button type="button" onclick="setTmplImageAlign('center')" class="p-1.5 hover:bg-gray-100 rounded text-gray-700 transition-colors" title="Zentrieren">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M5 18h14"/></svg>
                            </button>
                            <button type="button" onclick="setTmplImageAlign('right')" class="p-1.5 hover:bg-gray-100 rounded text-gray-700 transition-colors" title="Rechts ausrichten">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M10 12h10M6 18h14"/></svg>
                            </button>

                            <div class="h-4 w-px bg-gray-200 mx-0.5"></div>

                            <button type="button" onclick="setTmplImageSize('25%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">25%</button>
                            <button type="button" onclick="setTmplImageSize('50%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">50%</button>
                            <button type="button" onclick="setTmplImageSize('75%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">75%</button>
                            <button type="button" onclick="setTmplImageSize('100%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">100%</button>

                            <div class="h-4 w-px bg-gray-200 mx-0.5"></div>

                            <button type="button" onclick="deleteActiveTmplImage()" class="p-1.5 hover:bg-red-50 text-red-600 rounded transition-colors" title="Bild entfernen">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>

                    <textarea id="template-raw-html-editor" rows="12" class="hidden w-full border border-gray-300 rounded-lg p-4 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-800 leading-relaxed shadow-sm"></textarea>
                </div>
                <div class="flex gap-4 pt-2">
                    <button type="submit" name="save_template" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg">Speichern</button>
                    <a href="data.php?view=vorlagen" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-3 px-6 rounded-lg">Abbrechen</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    
    <?php if ($edit_ai_message): ?>
        <div class="bg-white p-8 rounded-xl border-2 border-green-500 shadow-md space-y-6">
            <h2 class="text-2xl font-bold text-gray-900">AI-Nachricht bearbeiten (Kontakt: <?php echo htmlspecialchars($edit_ai_message['contact_name'] ?? 'Gelöschter Kontakt'); ?>)</h2>
            <form method="POST" action="data.php" class="space-y-4">
                <input type="hidden" name="id" value="<?php echo $edit_ai_message['id']; ?>">
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Inhalt / Nachricht</label>
                    <textarea name="content" rows="6" required class="w-full border border-gray-300 rounded p-3 mt-1 text-lg"><?php echo htmlspecialchars($edit_ai_message['content'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600 mb-1">Rolle (Role)</label>
                    <select name="role" class="w-full border border-gray-300 rounded p-2">
                        <option value="user" <?php echo $edit_ai_message['role'] === 'user' ? 'selected' : ''; ?>>user</option>
                        <option value="model" <?php echo $edit_ai_message['role'] === 'model' ? 'selected' : ''; ?>>model</option>
                    </select>
                </div>
                <div class="flex gap-4">
                    <button type="submit" name="save_ai_message" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg">Speichern</button>
                    <a href="data.php?view=ai_messages" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-3 px-6 rounded-lg">Abbrechen</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    
    <?php if ($edit_scheduled_email): ?>
        <div class="bg-white p-8 rounded-xl border-2 border-green-500 shadow-md space-y-6">
            <h2 class="text-2xl font-bold text-gray-900">Geplante E-Mail bearbeiten</h2>
            <form method="POST" action="data.php" class="space-y-4">
                <input type="hidden" name="id" value="<?php echo $edit_scheduled_email['id']; ?>">
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Empfänger</label>
                    <input type="email" name="email_to" value="<?php echo htmlspecialchars($edit_scheduled_email['email_to'] ?? ''); ?>" required class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Betreff</label>
                    <input type="text" name="subject" value="<?php echo htmlspecialchars($edit_scheduled_email['subject'] ?? ''); ?>" required class="w-full border border-gray-300 rounded p-2 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-600">Nachricht</label>
                    <textarea name="body" rows="6" required class="w-full border border-gray-300 rounded p-3 mt-1 text-lg"><?php echo htmlspecialchars($edit_scheduled_email['body'] ?? ''); ?></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-600">Sendezeitpunkt</label>
                        <input type="datetime-local" name="scheduled_at" value="<?php echo date('Y-m-d\TH:i', strtotime($edit_scheduled_email['scheduled_at'])); ?>" required class="w-full border border-gray-300 rounded p-2 mt-1">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-600">Status</label>
                        <select name="status" class="w-full border border-gray-300 rounded p-2 mt-1">
                            <option value="pending" <?php echo $edit_scheduled_email['status'] === 'pending' ? 'selected' : ''; ?>>pending</option>
                            <option value="sent" <?php echo $edit_scheduled_email['status'] === 'sent' ? 'selected' : ''; ?>>sent</option>
                            <option value="failed" <?php echo $edit_scheduled_email['status'] === 'failed' ? 'selected' : ''; ?>>failed</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-4 pt-2">
                    <button type="submit" name="save_scheduled_email" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg">Speichern</button>
                    <a href="data.php?view=scheduled_emails" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-3 px-6 rounded-lg">Abbrechen</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    
    <div id="section-kontakte" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900">Tabelle: Kontakte (<?php echo count($all_kontakte); ?> von <?php echo $total_kontakte_count; ?> geladen)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-auto text-xs">
                <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-[10px] font-semibold text-gray-600 uppercase tracking-wider">
                    <th class="p-2 border-r border-gray-100">ID</th>
                    <th class="p-2 border-r border-gray-100">Name Institut</th>
                    <th class="p-2 border-r border-gray-100">Name</th>
                    <th class="p-2 border-r border-gray-100">Email</th>
                    <th class="p-2 border-r border-gray-100">Webseite</th>
                    <th class="p-2 border-r border-gray-100 whitespace-nowrap">Social Media</th>
                    <th class="p-2 border-r border-gray-100">Telefon</th>
                    <th class="p-2 border-r border-gray-100 text-center">Adresse</th>
                    <th class="p-2 border-r border-gray-100 text-center">Notizen</th>
                    <th class="p-2 border-r border-gray-100 text-center">NLP Status</th>
                    <th class="p-2 border-r border-gray-100 text-center">NLP Coach</th>
                    <th class="p-2 text-center">Aktionen</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                <?php foreach ($all_kontakte as $k): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-2 font-bold text-gray-500 border-r border-gray-100"><?php echo $k['id']; ?></td>
                        <td class="p-2 border-r border-gray-100 text-gray-800 font-medium break-words max-w-[110px]"><?php echo htmlspecialchars($k['institute_name'] ?? '-'); ?></td>
                        <td class="p-2 border-r border-gray-100 font-bold text-gray-900 break-words max-w-[110px]"><?php echo htmlspecialchars($k['contact_name'] ?? ''); ?></td>
                        <td class="p-2 border-r border-gray-100">
                            <?php if (!empty($k['email'])): ?>
                                <a href="mailto:<?php echo htmlspecialchars($k['email']); ?>" class="text-blue-600 hover:underline font-bold">E-Mail</a>
                            <?php else: ?>
                                <span class="text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-2 border-r border-gray-100">
                            <?php if (!empty($k['website'])): ?>
                                <a href="<?php echo htmlspecialchars(format_external_url($k['website'])); ?>" target="_blank" class="text-blue-600 hover:underline font-bold">Webseite</a>
                            <?php else: ?>
                                <span class="text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-2 border-r border-gray-100 whitespace-nowrap">
                            <?php
                            $social_links = [];
                            if (!empty($k['linkedin'])) {
                                $social_links[] = '<a href="' . htmlspecialchars(format_external_url($k['linkedin'])) . '" target="_blank" class="text-blue-600 hover:underline font-bold">LinkedIn</a>';
                            }
                            if (!empty($k['xing'])) {
                                $social_links[] = '<a href="' . htmlspecialchars(format_external_url($k['xing'])) . '" target="_blank" class="text-blue-600 hover:underline font-bold">Xing</a>';
                            }
                            if (!empty($k['instagram'])) {
                                $social_links[] = '<a href="' . htmlspecialchars(format_external_url($k['instagram'])) . '" target="_blank" class="text-blue-600 hover:underline font-bold">Instagram</a>';
                            }
                            echo !empty($social_links) ? implode(' | ', $social_links) : '<span class="text-gray-400">-</span>';
                            ?>
                        </td>
                        <td class="p-2 border-r border-gray-100 text-gray-600 break-all max-w-[90px]"><?php echo htmlspecialchars($k['phone'] ?? '-'); ?></td>
                        <td class="p-2 border-r border-gray-100 text-center">
                            <?php
                            $address_parts = array_filter([$k['street_address'] ?? null, $k['zip_code'] ?? null, $k['city'] ?? null, $k['country'] ?? null]);
                            $address_text = !empty($address_parts) ? implode(', ', $address_parts) : '';
                            if (!empty($address_text)): ?>
                                <button type="button" data-id="<?php echo $k['id']; ?>" data-name="<?php echo htmlspecialchars($k['contact_name'] ?? ''); ?>" data-address="<?php echo htmlspecialchars($address_text); ?>" onclick="openAddressModal(this)" class="text-blue-600 hover:underline font-bold">Anzeigen</button>
                            <?php else: ?>
                                <span class="text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-2 border-r border-gray-100 text-center">
                            <?php if (!empty($k['notes'])): ?>
                                <button type="button" data-id="<?php echo $k['id']; ?>" data-name="<?php echo htmlspecialchars($k['contact_name'] ?? ''); ?>" data-notes="<?php echo htmlspecialchars($k['notes'] ?? ''); ?>" onclick="openNotesModal(this)" class="text-blue-600 hover:underline font-bold">Anzeigen</button>
                            <?php else: ?>
                                <span class="text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-2 border-r border-gray-100 text-center text-gray-600">
                            <?php echo !empty($k['nlp_status']) ? htmlspecialchars($k['nlp_status']) : '<span class="text-gray-400">-</span>'; ?>
                        </td>
                        <td class="p-2 border-r border-gray-100 text-center text-gray-600">
                            <?php
                            if (isset($k['nlp_coach'])) {
                                echo ((int)$k['nlp_coach'] === 1) ? '<span class="text-green-600 font-bold">Ja</span>' : 'Nein';
                            } else {
                                echo '<span class="text-gray-400">-</span>';
                            }
                            ?>
                        </td>
                        <td class="p-2">
                            <div class="flex flex-col gap-1 items-stretch max-w-[80px] mx-auto">
                                <a href="data.php?edit_kontakt=<?php echo $k['id']; ?>&view=kontakte" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-1 px-2 rounded text-[10px] text-center">Bearbeiten</a>
                                <form method="POST" onsubmit="return confirm('Soll dieser Kontakt und alle verknüpften Interaktionen gelöscht werden?');" class="inline">
                                    <input type="hidden" name="id" value="<?php echo $k['id']; ?>">
                                    <button type="submit" name="delete_kontakt" class="w-full bg-red-500 hover:bg-red-600 text-white font-bold py-1 px-2 rounded text-[10px]">Löschen</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($all_kontakte) < $total_kontakte_count): ?>
            <div class="p-6 text-center border-t border-gray-200 bg-gray-50">
                <a href="data.php?q=<?php echo urlencode($q); ?>&limit=<?php echo $limit + 50; ?>&view=kontakte" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg shadow-sm transition-all text-sm">
                    Mehr laden (+50 Kontakte)
                </a>
            </div>
        <?php endif; ?>
    </div>

    
    <div id="section-interaktionen" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900">Tabelle: Interaktionen (<?php echo count($all_interaktionen); ?> von <?php echo $total_interaktionen_count; ?> geladen)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-auto">
                <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                    <th class="p-4 border-r border-gray-100 text-center">ID</th>
                    <th class="p-4 border-r border-gray-100 whitespace-nowrap">Kontakt</th>
                    <th class="p-4 border-r border-gray-100 text-center">Richtung</th>
                    <th class="p-4 border-r border-gray-100 text-center">Kanal</th>
                    <th class="p-4 border-r border-gray-100 min-w-[300px]">Nachricht</th>
                    <th class="p-4 border-r border-gray-100 text-center">Erstellungsdatum</th>
                    <th class="p-4 text-center">Aktionen</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                <?php foreach ($all_interaktionen as $i): ?>
                    <?php $isSent = ($i['sent'] == 1); ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-4 font-bold text-gray-500 border-r border-gray-100 text-center"><?php echo $i['id']; ?></td>
                        <td class="p-4 font-bold text-gray-900 border-r border-gray-100"><?php echo htmlspecialchars($i['contact_name'] ?? 'Gelöschter Kontakt (ID: ' . $i['kontakt_id'] . ')'); ?></td>
                        <td class="p-4 border-r border-gray-100 text-center">
                            <?php if ($isSent): ?>
                                <span class="px-2.5 py-1 bg-blue-100 text-blue-800 rounded font-bold text-xs uppercase">Gesendet</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 bg-green-100 text-green-800 rounded font-bold text-xs uppercase">Empfangen</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 border-r border-gray-100 text-center font-medium text-gray-700">
                            <?php echo !empty($i['channel']) ? htmlspecialchars($i['channel']) : '<span class="text-gray-400 italic">-</span>'; ?>
                        </td>
                        <td class="p-4 border-r border-gray-100 text-gray-800 whitespace-pre-wrap leading-relaxed"><?php echo htmlspecialchars($i['nachricht'] ?? ''); ?></td>
                        <td class="p-4 border-r border-gray-100 text-gray-500 text-center whitespace-nowrap leading-tight">
                            <div><?php echo date('d.m.Y', strtotime($i['created_at'])); ?></div>
                            <div class="text-xs mt-1"><?php echo date('H:i', strtotime($i['created_at'])); ?> Uhr</div>
                        </td>
                        <td class="p-4 text-center">
                            <div class="flex flex-col gap-2 items-center justify-center">
                                <a href="data.php?edit_interaktion=<?php echo $i['id']; ?>&view=interaktionen" class="w-24 bg-blue-500 hover:bg-blue-600 text-white font-semibold py-1.5 px-3 rounded text-xs transition-colors">Bearbeiten</a>
                                <form method="POST" onsubmit="return confirm('Möchten Sie diese Interaktion löschen?');" class="inline">
                                    <input type="hidden" name="id" value="<?php echo $i['id']; ?>">
                                    <button type="submit" name="delete_interaktion" class="w-24 bg-red-500 hover:bg-red-600 text-white font-semibold py-1.5 px-3 rounded text-xs transition-colors">Löschen</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($all_interaktionen) < $total_interaktionen_count): ?>
            <div class="p-6 text-center border-t border-gray-200 bg-gray-50">
                <a href="data.php?q=<?php echo urlencode($q); ?>&limit=<?php echo $limit + 50; ?>&view=interaktionen" class="inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-8 rounded-lg shadow-sm transition-all text-sm">
                    Mehr laden (+50 Interaktionen)
                </a>
            </div>
        <?php endif; ?>
    </div>

    
    <div id="section-vorlagen" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900">Tabelle: Email-Vorlagen (<?php echo count($all_templates); ?> von <?php echo $total_templates_count; ?> geladen)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-auto text-xs">
                <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-[10px] font-semibold text-gray-600 uppercase tracking-wider">
                    <th class="p-4 border-r border-gray-100 w-16">ID</th>
                    <th class="p-4 border-r border-gray-100">Name der Vorlage</th>
                    <th class="p-4 border-r border-gray-100">Standard-Betreff</th>
                    <th class="p-4 border-r border-gray-100">Standard-Inhalt / Preview</th>
                    <th class="p-4 text-center">Aktionen</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                <?php foreach ($all_templates as $tmpl): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-4 font-bold text-gray-500 border-r border-gray-100"><?php echo $tmpl['id']; ?></td>
                        <td class="p-4 border-r border-gray-100 font-bold text-gray-900"><?php echo htmlspecialchars($tmpl['name'] ?? ''); ?></td>
                        <td class="p-4 border-r border-gray-100 text-gray-800 font-medium"><?php echo htmlspecialchars($tmpl['subject'] ?? ''); ?></td>
                        <td class="p-4 border-r border-gray-100 text-gray-600 whitespace-pre-wrap max-w-sm truncate"><?php echo htmlspecialchars(mb_strimwidth(strip_tags($tmpl['body'] ?? ''), 0, 100, "...")); ?></td>
                        <td class="p-4 text-center">
                            <div class="flex gap-1.5 items-center justify-center">
                                <a href="data.php?edit_template=<?php echo $tmpl['id']; ?>&view=vorlagen" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-1.5 px-3 rounded text-xs">Bearbeiten</a>
                                <form method="POST" onsubmit="return confirm('Möchten Sie diese Email-Vorlage wirklich löschen?');" class="inline">
                                    <input type="hidden" name="id" value="<?php echo $tmpl['id']; ?>">
                                    <button type="submit" name="delete_template" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-1.5 px-3 rounded text-xs">Löschen</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($all_templates) < $total_templates_count): ?>
            <div class="p-6 text-center border-t border-gray-200 bg-gray-50">
                <a href="data.php?q=<?php echo urlencode($q); ?>&limit=<?php echo $limit + 50; ?>&view=vorlagen" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg shadow-sm transition-all text-sm">
                    Mehr laden (+50 Vorlagen)
                </a>
            </div>
        <?php endif; ?>
    </div>

    
    <div id="section-ai_messages" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900">Tabelle: AI-Nachrichten (<?php echo count($all_ai_messages); ?> von <?php echo $total_ai_messages_count; ?> geladen)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-auto text-xs">
                <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                    <th class="p-4 border-r border-gray-100 text-center w-16">ID</th>
                    <th class="p-4 border-r border-gray-100 whitespace-nowrap">Kontakt</th>
                    <th class="p-4 border-r border-gray-100 text-center w-24">Rolle</th>
                    <th class="p-4 border-r border-gray-100 min-w-[300px]">Inhalt</th>
                    <th class="p-4 border-r border-gray-100 text-center w-40">Erstellungsdatum</th>
                    <th class="p-4 text-center w-36">Aktionen</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                <?php foreach ($all_ai_messages as $am): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-4 font-bold text-gray-500 border-r border-gray-100 text-center"><?php echo $am['id']; ?></td>
                        <td class="p-4 font-bold text-gray-900 border-r border-gray-100"><?php echo htmlspecialchars($am['contact_name'] ?? 'Gelöschter Kontakt (ID: ' . ($am['kontakt_id'] ?? '-') . ')'); ?></td>
                        <td class="p-4 border-r border-gray-100 text-center">
                            <?php if (($am['role'] ?? '') === 'user'): ?>
                                <span class="px-2.5 py-1 bg-gray-100 text-gray-800 rounded font-bold text-xs uppercase">user</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 bg-blue-100 text-blue-800 rounded font-bold text-xs uppercase">model</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 border-r border-gray-100 text-gray-600 whitespace-pre-wrap max-w-xl">
                            <?php
                            $content_text = $am['content'] ?? '';
                            if (mb_strlen($content_text, 'UTF-8') > 150) {
                                echo htmlspecialchars(mb_substr($content_text, 0, 150, 'UTF-8')) . '...';
                            } else {
                                echo htmlspecialchars($content_text);
                            }
                            ?>
                        </td>
                        <td class="p-4 border-r border-gray-100 text-gray-500 text-center whitespace-nowrap leading-tight">
                            <div><?php echo date('d.m.Y', strtotime($am['created_at'])); ?></div>
                            <div class="text-xs mt-1"><?php echo date('H:i', strtotime($am['created_at'])); ?> Uhr</div>
                        </td>
                        <td class="p-4 text-center">
                            <div class="flex flex-col gap-2 items-center justify-center">
                                <a href="data.php?edit_ai_message=<?php echo $am['id']; ?>&view=ai_messages" class="w-24 bg-blue-500 hover:bg-blue-600 text-white font-semibold py-1.5 px-3 rounded text-xs transition-colors">Bearbeiten</a>
                                <form method="POST" onsubmit="return confirm('Möchten Sie diese AI-Nachricht löschen?');" class="inline">
                                    <input type="hidden" name="id" value="<?php echo $am['id']; ?>">
                                    <button type="submit" name="delete_ai_message" class="w-24 bg-red-500 hover:bg-red-600 text-white font-semibold py-1.5 px-3 rounded text-xs transition-colors">Löschen</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($all_ai_messages) < $total_ai_messages_count): ?>
            <div class="p-6 text-center border-t border-gray-200 bg-gray-50">
                <a href="data.php?q=<?php echo urlencode($q); ?>&limit=<?php echo $limit + 50; ?>&view=ai_messages" class="inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-8 rounded-lg shadow-sm transition-all text-sm">
                    Mehr laden (+50 AI-Nachrichten)
                </a>
            </div>
        <?php endif; ?>
    </div>

    
    <div id="section-scheduled_emails" class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900">Tabelle: Geplante E-Mails (<?php echo count($all_scheduled_emails); ?> von <?php echo $total_scheduled_emails_count; ?> geladen)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-auto text-xs">
                <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                    <th class="p-4 border-r border-gray-100 text-center w-16">ID</th>
                    <th class="p-4 border-r border-gray-100 whitespace-nowrap">Kontakt</th>
                    <th class="p-4 border-r border-gray-100 whitespace-nowrap">Empfänger</th>
                    <th class="p-4 border-r border-gray-100">Betreff</th>
                    <th class="p-4 border-r border-gray-100 text-center w-40">Sendezeitpunkt</th>
                    <th class="p-4 border-r border-gray-100 text-center w-24">Status</th>
                    <th class="p-4 text-center w-36">Aktionen</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                <?php foreach ($all_scheduled_emails as $se): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="p-4 font-bold text-gray-500 border-r border-gray-100 text-center"><?php echo $se['id']; ?></td>
                        <td class="p-4 font-bold text-gray-900 border-r border-gray-100"><?php echo htmlspecialchars($se['contact_name'] ?? 'Gelöschter Kontakt (ID: ' . ($se['kontakt_id'] ?? '-') . ')'); ?></td>
                        <td class="p-4 border-r border-gray-100"><?php echo htmlspecialchars($se['email_to']); ?></td>
                        <td class="p-4 border-r border-gray-100 text-gray-600 max-w-xs truncate" title="<?php echo htmlspecialchars($se['subject']); ?>"><?php echo htmlspecialchars($se['subject']); ?></td>
                        <td class="p-4 border-r border-gray-100 text-gray-500 text-center whitespace-nowrap leading-tight">
                            <div><?php echo date('d.m.Y', strtotime($se['scheduled_at'])); ?></div>
                            <div class="text-xs mt-1"><?php echo date('H:i', strtotime($se['scheduled_at'])); ?> Uhr</div>
                        </td>
                        <td class="p-4 border-r border-gray-100 text-center">
                            <?php if ($se['status'] === 'sent'): ?>
                                <span class="px-2 py-0.5 bg-green-100 text-green-800 rounded font-bold text-xs">sent</span>
                            <?php elseif ($se['status'] === 'failed'): ?>
                                <span class="px-2 py-0.5 bg-red-100 text-red-800 rounded font-bold text-xs" title="<?php echo htmlspecialchars($se['error_message'] ?? ''); ?>">failed</span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 bg-yellow-100 text-yellow-800 rounded font-bold text-xs">pending</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-4 text-center">
                            <div class="flex flex-col gap-2 items-center justify-center">
                                <a href="data.php?edit_scheduled_email=<?php echo $se['id']; ?>&view=scheduled_emails" class="w-24 bg-blue-500 hover:bg-blue-600 text-white font-semibold py-1.5 px-3 rounded text-xs transition-colors">Bearbeiten</a>
                                <form method="POST" onsubmit="return confirm('Möchten Sie diese geplante E-Mail wirklich löschen?');" class="inline">
                                    <input type="hidden" name="id" value="<?php echo $se['id']; ?>">
                                    <button type="submit" name="delete_scheduled_email" class="w-24 bg-red-500 hover:bg-red-600 text-white font-semibold py-1.5 px-3 rounded text-xs transition-colors">Löschen</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (count($all_scheduled_emails) < $total_scheduled_emails_count): ?>
            <div class="p-6 text-center border-t border-gray-200 bg-gray-50">
                <a href="data.php?q=<?php echo urlencode($q); ?>&limit=<?php echo $limit + 50; ?>&view=scheduled_emails" class="inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-8 rounded-lg shadow-sm transition-all text-sm">
                    Mehr laden (+50 E-Mails)
                </a>
            </div>
        <?php endif; ?>
    </div>

    
    <div id="notes-modal" class="fixed inset-0 bg-black/50 z-50 flex justify-center items-center hidden">
        <div class="bg-white rounded-xl shadow-xl border border-gray-200 p-6 w-[500px] space-y-4 max-w-full m-4">
            <div class="flex justify-between items-center pb-2 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-900 font-sans">Notizen bearbeiten</h3>
                <button type="button" onclick="closeNotesModal()" class="text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none">&times;</button>
            </div>
            <p class="text-sm text-gray-500">Kontakt: <span id="modal-contact-name" class="font-bold text-gray-700"></span></p>
            <form method="POST" action="data.php">
                <input type="hidden" id="modal-contact-id" name="contact_id">
                <textarea id="modal-notes-textarea" name="notes" rows="8" class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent leading-relaxed" placeholder="Geben Sie hier Ihre Notizen ein..."></textarea>
                <div class="flex gap-3 justify-end pt-4 border-t border-gray-100 mt-4">
                    <button type="button" onclick="closeNotesModal()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 px-4 rounded-md text-sm">Abbrechen</button>
                    <button type="submit" name="quick_save_notes" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-md text-sm">Speichern</button>
                </div>
            </form>
        </div>
    </div>

    
    <div id="address-modal" class="fixed inset-0 bg-black/50 z-50 flex justify-center items-center hidden">
        <div class="bg-white rounded-xl shadow-xl border border-gray-200 p-6 w-[500px] space-y-4 max-w-full m-4">
            <div class="flex justify-between items-center pb-2 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-900 font-sans">Adresse anzeigen</h3>
                <button type="button" onclick="closeAddressModal()" class="text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none">&times;</button>
            </div>
            <p class="text-sm text-gray-500">Kontakt: <span id="address-modal-contact-name" class="font-bold text-gray-700"></span></p>
            <div class="space-y-4">
                <p id="address-modal-text" class="text-sm text-gray-700 font-medium whitespace-pre-wrap leading-relaxed p-4 bg-gray-50 border border-gray-100 rounded-lg"></p>
                <div class="flex justify-end pt-4 border-t border-gray-100 mt-4">
                    <button type="button" onclick="closeAddressModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-md text-sm">Schließen</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Bild in Vorlage einfügen (Computer Upload vs URL) -->
    <div id="tmpl-image-insert-modal" class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-xl shadow-2xl border border-gray-200 w-[480px] max-w-full m-4 overflow-hidden">
            <div class="flex items-center justify-between p-4 border-b border-gray-100 bg-gray-50">
                <h3 class="font-bold text-gray-900 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Bild in Vorlage einfügen
                </h3>
                <button type="button" onclick="closeTmplImageModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>
            
            <div class="p-5 space-y-4">
                <!-- Tabs -->
                <div class="flex border-b border-gray-200">
                    <button type="button" id="tmpl-img-tab-upload-btn" onclick="switchTmplImageModalTab('upload')" class="py-2 px-4 text-xs font-bold border-b-2 border-blue-600 text-blue-600 cursor-pointer transition-colors">
                        Vom Computer (Server Upload)
                    </button>
                    <button type="button" id="tmpl-img-tab-url-btn" onclick="switchTmplImageModalTab('url')" class="py-2 px-4 text-xs font-semibold text-gray-500 hover:text-gray-700 border-b-2 border-transparent cursor-pointer transition-colors">
                        Über Web-URL
                    </button>
                </div>

                <!-- Tab 1: Vom Computer -->
                <div id="tmpl-img-panel-upload" class="space-y-3">
                    <label class="block text-xs font-medium text-gray-700">Bilddatei vom Computer auswählen:</label>
                    <input type="file" id="tmpl-modal-image-file" accept="image/*" onchange="previewTmplModalImage(this)" class="block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-300 rounded-lg p-1.5 bg-gray-50 cursor-pointer">
                    
                    <div id="tmpl-modal-image-preview-box" class="hidden border border-gray-200 rounded-lg p-2 bg-gray-50 text-center">
                        <img id="tmpl-modal-image-preview" src="" alt="Vorschau" class="max-h-40 mx-auto rounded object-contain">
                    </div>
                </div>

                <!-- Tab 2: Über Web-URL -->
                <div id="tmpl-img-panel-url" class="space-y-3 hidden">
                    <label class="block text-xs font-medium text-gray-700">Bild-URL eingeben (https://...):</label>
                    <input type="url" id="tmpl-modal-image-url-input" placeholder="https://beispiel.de/bilder/logo.png" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white font-mono">
                </div>

                <!-- Initial Size & Alignment Settings -->
                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Standardgröße:</label>
                        <select id="tmpl-modal-image-size-select" class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-white">
                            <option value="100%">100% (Volle Breite)</option>
                            <option value="75%">75% (Groß)</option>
                            <option value="50%" selected>50% (Mittel - Empfohlen)</option>
                            <option value="25%">25% (Klein)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Ausrichtung:</label>
                        <select id="tmpl-modal-image-align-select" class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-white">
                            <option value="center" selected>Zentriert</option>
                            <option value="left">Links</option>
                            <option value="right">Rechts</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 p-4 border-t border-gray-100 bg-gray-50">
                <button type="button" onclick="closeTmplImageModal()" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold rounded-lg text-xs transition-colors cursor-pointer">
                    Abbrechen
                </button>
                <button type="button" id="tmpl-modal-insert-btn" onclick="confirmInsertTmplImage()" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg text-xs transition-colors shadow-sm cursor-pointer flex items-center gap-1.5">
                    <span>Bild einfügen</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function switchView(viewType) {
    const sectionKontakte = document.getElementById('section-kontakte');
    const sectionInteraktionen = document.getElementById('section-interaktionen');
    const sectionVorlagen = document.getElementById('section-vorlagen');
    const sectionAiMessages = document.getElementById('section-ai_messages');
    const sectionScheduledEmails = document.getElementById('section-scheduled_emails');

    const tabKontakte = document.getElementById('tab-kontakte');
    const tabInteraktionen = document.getElementById('tab-interaktionen');
    const tabVorlagen = document.getElementById('tab-vorlagen');
    const tabAiMessages = document.getElementById('tab-ai_messages');
    const tabScheduledEmails = document.getElementById('tab-scheduled_emails');

    const btnKontakte = document.getElementById('create-btn-kontakte');
    const btnVorlagen = document.getElementById('create-btn-vorlagen');
    const searchViewInput = document.getElementById('search-view-input');
    const exportBtn = document.getElementById('export-btn');

    if (searchViewInput) {
        searchViewInput.value = viewType;
    }
    if (exportBtn) {
        exportBtn.href = 'data.php?export=csv&view=' + viewType;
    }

    // Reset visibility of all sections
    if (sectionKontakte) sectionKontakte.classList.add('hidden');
    if (sectionInteraktionen) sectionInteraktionen.classList.add('hidden');
    if (sectionVorlagen) sectionVorlagen.classList.add('hidden');
    if (sectionAiMessages) sectionAiMessages.classList.add('hidden');
    if (sectionScheduledEmails) sectionScheduledEmails.classList.add('hidden');

    // Reset dynamic action buttons
    if (btnKontakte) btnKontakte.classList.add('hidden');
    if (btnVorlagen) btnVorlagen.classList.add('hidden');

    // Reset inactive tab styles to standard text-gray-600
    if (tabKontakte) tabKontakte.className = "px-4 py-2 rounded-md font-semibold text-sm text-gray-600 hover:text-gray-900";
    if (tabInteraktionen) tabInteraktionen.className = "px-4 py-2 rounded-md font-semibold text-sm text-gray-600 hover:text-gray-900";
    if (tabVorlagen) tabVorlagen.className = "px-4 py-2 rounded-md font-semibold text-sm text-gray-600 hover:text-gray-900";
    if (tabAiMessages) tabAiMessages.className = "px-4 py-2 rounded-md font-semibold text-sm text-gray-600 hover:text-gray-900";
    if (tabScheduledEmails) tabScheduledEmails.className = "px-4 py-2 rounded-md font-semibold text-sm text-gray-600 hover:text-gray-900";

    if (viewType === 'kontakte') {
        if (sectionKontakte) sectionKontakte.classList.remove('hidden');
        if (btnKontakte) btnKontakte.classList.remove('hidden');
        if (tabKontakte) tabKontakte.className = "px-4 py-2 rounded-md font-semibold text-sm bg-white shadow-sm text-blue-600 border border-gray-200";
    } else if (viewType === 'interaktionen') {
        if (sectionInteraktionen) sectionInteraktionen.classList.remove('hidden');
        if (tabInteraktionen) tabInteraktionen.className = "px-4 py-2 rounded-md font-semibold text-sm bg-white shadow-sm text-blue-600 border border-gray-200";
    } else if (viewType === 'vorlagen') {
        if (sectionVorlagen) sectionVorlagen.classList.remove('hidden');
        if (btnVorlagen) btnVorlagen.classList.remove('hidden');
        if (tabVorlagen) tabVorlagen.className = "px-4 py-2 rounded-md font-semibold text-sm bg-white shadow-sm text-blue-600 border border-gray-200";
    } else if (viewType === 'ai_messages') {
        if (sectionAiMessages) sectionAiMessages.classList.remove('hidden');
        if (tabAiMessages) tabAiMessages.className = "px-4 py-2 rounded-md font-semibold text-sm bg-white shadow-sm text-blue-600 border border-gray-200";
    } else if (viewType === 'scheduled_emails') {
        if (sectionScheduledEmails) sectionScheduledEmails.classList.remove('hidden');
        if (tabScheduledEmails) tabScheduledEmails.className = "px-4 py-2 rounded-md font-semibold text-sm bg-white shadow-sm text-blue-600 border border-gray-200";
    }
}

function openNotesModal(button) {
    const id = button.getAttribute('data-id');
    const name = button.getAttribute('data-name');
    const notes = button.getAttribute('data-notes');
    document.getElementById('modal-contact-id').value = id;
    document.getElementById('modal-contact-name').innerText = name;
    document.getElementById('modal-notes-textarea').value = notes;
    document.getElementById('notes-modal').classList.remove('hidden');
}

function closeNotesModal() {
    document.getElementById('notes-modal').classList.add('hidden');
}

function openAddressModal(button) {
    const name = button.getAttribute('data-name');
    const address = button.getAttribute('data-address');
    document.getElementById('address-modal-contact-name').innerText = name;
    document.getElementById('address-modal-text').innerText = address;
    document.getElementById('address-modal').classList.remove('hidden');
}

function closeAddressModal() {
    document.getElementById('address-modal').classList.add('hidden');
}

let tmplQuill = null;
let isTmplSourceMode = false;
let currentTmplImageTab = 'upload';
let activeSelectedTmplImage = null;
let lastFocusedTmplTarget = 'quill'; // Tracks 'subject', 'quill', or 'raw'
let lastTmplQuillRange = null;

function insertTmplVariable(tag) {
    const subjectInput = document.querySelector('input[name="subject"]');
    const rawEditor = document.getElementById('template-raw-html-editor');

    // 1. If subject input was last focused
    if (lastFocusedTmplTarget === 'subject' && subjectInput) {
        const start = subjectInput.selectionStart ?? subjectInput.value.length;
        const end = subjectInput.selectionEnd ?? subjectInput.value.length;
        const val = subjectInput.value;
        subjectInput.value = val.substring(0, start) + tag + val.substring(end);
        subjectInput.focus();
        subjectInput.setSelectionRange(start + tag.length, start + tag.length);
        return;
    }

    // 2. If raw HTML textarea was last focused (HTML Code mode)
    if (isTmplSourceMode && rawEditor) {
        const start = rawEditor.selectionStart ?? rawEditor.value.length;
        const end = rawEditor.selectionEnd ?? rawEditor.value.length;
        const val = rawEditor.value;
        rawEditor.value = val.substring(0, start) + tag + val.substring(end);
        rawEditor.focus();
        rawEditor.setSelectionRange(start + tag.length, start + tag.length);
        return;
    }

    // 3. Visual Quill editor
    if (tmplQuill) {
        tmplQuill.focus();
        const range = tmplQuill.getSelection() || lastTmplQuillRange || { index: Math.max(0, tmplQuill.getLength() - 1), length: 0 };
        tmplQuill.insertText(range.index, tag, 'user');
        tmplQuill.setSelection(range.index + tag.length, 0, 'user');
        lastTmplQuillRange = { index: range.index + tag.length, length: 0 };
    }
}

// HTML Indenter with Void Element Support (img, br, hr)
function formatTemplateHtml(html) {
    if (!html) return '';
    let formatted = '';
    let indent = 0;
    const tab = '  ';

    html = html.replace(/>\s*</g, '>\n<');
    const lines = html.split('\n');

    lines.forEach(line => {
        line = line.trim();
        if (!line) return;

        const isVoid = /^<(img|br|hr|input)[^>]*>/i.test(line);
        const isSelfContained = !isVoid && /^<([a-z0-9]+)[^>]*>.*<\/\1>$/i.test(line);
        const isClosing = /^<\/[a-z0-9]+>/i.test(line);
        const isOpening = !isVoid && !isSelfContained && /^<[a-z0-9]+[^>]*[^\/]>/i.test(line);

        if (isClosing) {
            indent = Math.max(0, indent - 1);
        }

        formatted += tab.repeat(indent) + line + '\n';

        if (isOpening) {
            indent++;
        }
    });

    return formatted.trim();
}

function setTemplateEditorMode(mode) {
    deselectTmplImage();
    const quillWrapper = document.getElementById('quill-template-wrapper');
    const rawEditor = document.getElementById('template-raw-html-editor');
    const tabVisual = document.getElementById('tab-tmpl-visual');
    const tabHtml = document.getElementById('tab-tmpl-html');
    if (!quillWrapper || !rawEditor) return;

    if (mode === 'html') {
        if (!isTmplSourceMode && tmplQuill) {
            rawEditor.value = formatTemplateHtml(tmplQuill.root.innerHTML);
        }
        quillWrapper.classList.add('hidden');
        rawEditor.classList.remove('hidden');
        tabHtml.className = "px-3 py-1 text-xs font-bold rounded-md bg-white text-blue-600 shadow-sm transition-all cursor-pointer";
        tabVisual.className = "px-3 py-1 text-xs font-semibold rounded-md text-gray-600 hover:text-gray-900 transition-all cursor-pointer";
        isTmplSourceMode = true;
    } else {
        if (isTmplSourceMode && tmplQuill) {
            let html = rawEditor.value.trim();
            html = html.replace(/<p>\s*<\/p>/gi, '');

            try {
                if (typeof tmplQuill.clipboard.convert === 'function') {
                    const delta = tmplQuill.clipboard.convert({ html: html });
                    tmplQuill.setContents(delta, 'silent');
                } else if (typeof tmplQuill.clipboard.dangerouslyPasteHTML === 'function') {
                    tmplQuill.clipboard.dangerouslyPasteHTML(0, html, 'silent');
                } else {
                    tmplQuill.root.innerHTML = html;
                }
            } catch (err) {
                tmplQuill.root.innerHTML = html;
            }
        }
        rawEditor.classList.add('hidden');
        quillWrapper.classList.remove('hidden');
        tabVisual.className = "px-3 py-1 text-xs font-bold rounded-md bg-white text-blue-600 shadow-sm transition-all cursor-pointer";
        tabHtml.className = "px-3 py-1 text-xs font-semibold rounded-md text-gray-600 hover:text-gray-900 transition-all cursor-pointer";
        isTmplSourceMode = false;
    }
}

/* Image Toolbar Functions for Templates */
function selectTmplImage(img) {
    if (activeSelectedTmplImage) {
        activeSelectedTmplImage.classList.remove('active-image');
    }
    activeSelectedTmplImage = img;
    activeSelectedTmplImage.classList.add('active-image');
    repositionTmplImageToolbar();
}

function deselectTmplImage() {
    if (activeSelectedTmplImage) {
        activeSelectedTmplImage.classList.remove('active-image');
        activeSelectedTmplImage = null;
    }
    const toolbar = document.getElementById('tmpl-image-action-toolbar');
    if (toolbar) toolbar.classList.add('hidden');
}

function repositionTmplImageToolbar() {
    if (!activeSelectedTmplImage) return;
    const toolbar = document.getElementById('tmpl-image-action-toolbar');
    const wrapper = document.getElementById('quill-template-wrapper');
    if (!toolbar || !wrapper) return;

    toolbar.classList.remove('hidden');

    const imgRect = activeSelectedTmplImage.getBoundingClientRect();
    const wrapperRect = wrapper.getBoundingClientRect();

    let left = (imgRect.left - wrapperRect.left) + (imgRect.width / 2) - (toolbar.offsetWidth / 2);
    left = Math.max(10, Math.min(left, wrapperRect.width - toolbar.offsetWidth - 10));

    let top = (imgRect.top - wrapperRect.top) - toolbar.offsetHeight - 8;
    if (top < 45) {
        top = (imgRect.bottom - wrapperRect.top) + 8;
    }

    toolbar.style.top = top + 'px';
    toolbar.style.left = left + 'px';
}

function setTmplImageAlign(align) {
    if (!activeSelectedTmplImage) return;
    const parentP = activeSelectedTmplImage.closest('p') || activeSelectedTmplImage.parentElement;
    if (parentP) {
        parentP.style.textAlign = align;
    }
    activeSelectedTmplImage.style.display = 'inline-block';
    if (align === 'center') {
        activeSelectedTmplImage.style.margin = '8px auto';
    } else if (align === 'right') {
        activeSelectedTmplImage.style.marginLeft = 'auto';
        activeSelectedTmplImage.style.marginRight = '0';
    } else {
        activeSelectedTmplImage.style.marginLeft = '0';
        activeSelectedTmplImage.style.marginRight = 'auto';
    }
    setTimeout(repositionTmplImageToolbar, 50);
}

function setTmplImageSize(size) {
    if (!activeSelectedTmplImage) return;
    activeSelectedTmplImage.style.width = size;
    activeSelectedTmplImage.setAttribute('width', size);
    setTimeout(repositionTmplImageToolbar, 50);
}

function deleteActiveTmplImage() {
    if (!activeSelectedTmplImage) return;
    const parentP = activeSelectedTmplImage.closest('p') || activeSelectedTmplImage.parentElement;
    activeSelectedTmplImage.remove();
    deselectTmplImage();
    if (parentP && parentP.children.length === 0 && !parentP.textContent.trim()) {
        parentP.remove();
    }
}

/* Modal Handling for Templates */
function openTmplImageModal() {
    document.getElementById('tmpl-modal-image-file').value = '';
    document.getElementById('tmpl-modal-image-preview-box').classList.add('hidden');
    document.getElementById('tmpl-modal-image-url-input').value = '';
    document.getElementById('tmpl-modal-image-size-select').value = '50%';
    document.getElementById('tmpl-modal-image-align-select').value = 'center';
    switchTmplImageModalTab('upload');
    document.getElementById('tmpl-image-insert-modal').classList.remove('hidden');
}

function closeTmplImageModal() {
    document.getElementById('tmpl-image-insert-modal').classList.add('hidden');
}

function switchTmplImageModalTab(tab) {
    currentTmplImageTab = tab;
    const btnUpload = document.getElementById('tmpl-img-tab-upload-btn');
    const btnUrl = document.getElementById('tmpl-img-tab-url-btn');
    const panelUpload = document.getElementById('tmpl-img-panel-upload');
    const panelUrl = document.getElementById('tmpl-img-panel-url');

    if (tab === 'upload') {
        panelUpload.classList.remove('hidden');
        panelUrl.classList.add('hidden');
        btnUpload.className = "py-2 px-4 text-xs font-bold border-b-2 border-blue-600 text-blue-600 cursor-pointer transition-colors";
        btnUrl.className = "py-2 px-4 text-xs font-semibold text-gray-500 hover:text-gray-700 border-b-2 border-transparent cursor-pointer transition-colors";
    } else {
        panelUpload.classList.add('hidden');
        panelUrl.classList.remove('hidden');
        btnUrl.className = "py-2 px-4 text-xs font-bold border-b-2 border-blue-600 text-blue-600 cursor-pointer transition-colors";
        btnUpload.className = "py-2 px-4 text-xs font-semibold text-gray-500 hover:text-gray-700 border-b-2 border-transparent cursor-pointer transition-colors";
        document.getElementById('tmpl-modal-image-url-input').focus();
    }
}

function previewTmplModalImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewBox = document.getElementById('tmpl-modal-image-preview-box');
            const previewImg = document.getElementById('tmpl-modal-image-preview');
            previewImg.src = e.target.result;
            previewBox.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
}

function insertTmplImageHtml(src, size, align) {
    const imgHtml = `<p style="text-align: ${align};"><img src="${src}" style="width: ${size}; max-width: 100%; height: auto; display: inline-block; border-radius: 6px;" width="${size}" alt="Bild" /></p>`;

    if (isTmplSourceMode) {
        const rawEditor = document.getElementById('template-raw-html-editor');
        rawEditor.value += '\n' + formatTemplateHtml(imgHtml);
    } else if (tmplQuill) {
        const range = tmplQuill.getSelection(true) || { index: tmplQuill.getLength() };
        tmplQuill.clipboard.dangerouslyPasteHTML(range.index, imgHtml, 'user');
        tmplQuill.setSelection(range.index + 1);
    }
}

function confirmInsertTmplImage() {
    const btn = document.getElementById('tmpl-modal-insert-btn');
    const size = document.getElementById('tmpl-modal-image-size-select').value;
    const align = document.getElementById('tmpl-modal-image-align-select').value;

    if (currentTmplImageTab === 'upload') {
        const fileInput = document.getElementById('tmpl-modal-image-file');
        if (!fileInput.files || !fileInput.files[0]) {
            alert('Bitte wählen Sie zuerst eine Bilddatei von Ihrem Computer aus.');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin h-3.5 w-3.5 text-white inline mr-1" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Wird hochgeladen...`;

        const formData = new FormData();
        formData.append('image', fileInput.files[0]);

        fetch('upload-image.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<span>Bild einfügen</span>';

            if (data.success && data.url) {
                insertTmplImageHtml(data.url, size, align);
                closeTmplImageModal();
            } else {
                alert('Upload fehlgeschlagen: ' + (data.error || 'Unbekannter Fehler'));
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<span>Bild einfügen</span>';
            console.error(err);
            alert('Verbindungsfehler beim Hochladen des Bildes auf den Server.');
        });

    } else {
        const urlVal = document.getElementById('tmpl-modal-image-url-input').value.trim();
        if (!urlVal) {
            alert('Bitte geben Sie eine gültige Bild-URL ein.');
            return;
        }
        insertTmplImageHtml(urlVal, size, align);
        closeTmplImageModal();
    }
}

document.addEventListener("DOMContentLoaded", function() {
    switchView('<?php echo $default_view; ?>');

    const templateEditorElem = document.getElementById('template-editor');
    if (templateEditorElem) {
        // Register image format attributes preservation
        try {
            const BaseImage = Quill.import('formats/image');
            if (BaseImage) {
                class CustomImage extends BaseImage {
                    static formats(domNode) {
                        const formats = super.formats(domNode) || {};
                        if (domNode.hasAttribute('style')) formats.style = domNode.getAttribute('style');
                        if (domNode.hasAttribute('width')) formats.width = domNode.getAttribute('width');
                        if (domNode.hasAttribute('alt')) formats.alt = domNode.getAttribute('alt');
                        return formats;
                    }
                    format(name, value) {
                        if (['style', 'width', 'alt'].includes(name)) {
                            if (value) {
                                this.domNode.setAttribute(name, value);
                            } else {
                                this.domNode.removeAttribute(name);
                            }
                        } else {
                            super.format(name, value);
                        }
                    }
                }
                Quill.register(CustomImage, true);
            }
        } catch (e) {}

        try {
            const AlignStyle = Quill.import('attributors/style/align');
            if (AlignStyle) Quill.register(AlignStyle, true);
        } catch (e) {}

        tmplQuill = new Quill('#template-editor', {
            theme: 'snow',
            placeholder: 'Inhalt der E-Mail-Vorlage verfassen...',
            bounds: '#quill-template-wrapper',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'color': [] }, { 'background': [] }],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    [{ 'align': [] }],
                    ['link', 'image', 'clean']
                ]
            }
        });

        // Track focus & cursor positions for variable insertion
        const subjectInput = document.querySelector('input[name="subject"]');
        if (subjectInput) {
            subjectInput.addEventListener('focus', () => { lastFocusedTmplTarget = 'subject'; });
            subjectInput.addEventListener('click', () => { lastFocusedTmplTarget = 'subject'; });
        }

        const rawTmplEditor = document.getElementById('template-raw-html-editor');
        if (rawTmplEditor) {
            rawTmplEditor.addEventListener('focus', () => { lastFocusedTmplTarget = 'raw'; });
            rawTmplEditor.addEventListener('click', () => { lastFocusedTmplTarget = 'raw'; });
        }

        tmplQuill.on('selection-change', function(range) {
            if (range) {
                lastTmplQuillRange = range;
                lastFocusedTmplTarget = 'quill';
            }
        });

        // Attach custom image handler
        tmplQuill.getModule('toolbar').addHandler('image', function() {
            openTmplImageModal();
        });

        // Click listener for template images
        const tmplEditorElem = document.querySelector('#template-editor .ql-editor');
        if (tmplEditorElem) {
            tmplEditorElem.addEventListener('click', function(e) {
                if (e.target.tagName === 'IMG') {
                    selectTmplImage(e.target);
                } else {
                    deselectTmplImage();
                }
            });
            tmplEditorElem.addEventListener('scroll', repositionTmplImageToolbar);
        }

        // Dismiss toolbar on outside click
        document.addEventListener('click', function(e) {
            const toolbar = document.getElementById('tmpl-image-action-toolbar');
            if (!toolbar || toolbar.classList.contains('hidden')) return;
            if (e.target.tagName === 'IMG' && e.target.closest('#template-editor')) return;
            if (toolbar.contains(e.target)) return;
            deselectTmplImage();
        });

        const initialTmplBody = <?php echo json_encode($edit_template['body'] ?? ''); ?>;
        let formattedInit = initialTmplBody;
        if (!initialTmplBody.includes('<p>') && !initialTmplBody.includes('<br>') && !initialTmplBody.includes('<b>') && !initialTmplBody.includes('<B>')) {
            formattedInit = initialTmplBody.split("\n\n").map(p => '<p>' + p.replace(/\n/g, '<br>') + '</p>').join('');
        }

        try {
            if (typeof tmplQuill.clipboard.convert === 'function') {
                const delta = tmplQuill.clipboard.convert({ html: formattedInit });
                tmplQuill.setContents(delta, 'silent');
            } else {
                tmplQuill.root.innerHTML = formattedInit;
            }
        } catch(e) {
            tmplQuill.root.innerHTML = formattedInit;
        }

        const rawEditor = document.getElementById('template-raw-html-editor');
        if (rawEditor) {
            rawEditor.value = formatTemplateHtml(formattedInit);
        }

        const tmplForm = document.getElementById('template-edit-form');
        if (tmplForm) {
            tmplForm.addEventListener('submit', function(e) {
                let finalHtml = '';
                if (isTmplSourceMode) {
                    finalHtml = rawEditor.value.trim();
                } else if (tmplQuill) {
                    finalHtml = tmplQuill.root.innerHTML;
                    if (tmplQuill.getText().trim().length === 0 && !finalHtml.includes('<img')) {
                        finalHtml = '';
                    }
                }
                if (!finalHtml) {
                    e.preventDefault();
                    alert('Bitte geben Sie einen Inhalt für die Vorlage ein.');
                    return false;
                }
                document.getElementById('template_body_hidden').value = finalHtml;
            });
        }
    }
});
</script>
</body>
</html>