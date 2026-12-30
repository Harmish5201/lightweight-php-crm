<?php
require_once 'config.php';
$save_success_msg = '';
$save_error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_contact_sidebar'])) {
        $stmt = $pdo->prepare("INSERT INTO kontakte (contact_name) VALUES (:name)");
        $stmt->execute(['name' => 'Neuer Kontakt']);
        $new_id = $pdo->lastInsertId();
        header("Location: index.php?id=" . $new_id . "&edit=1");
        exit();
    }

    if (isset($_POST['toggle_favorite'])) {
        $contact_id = (int) $_POST['contact_id'];
        $stmt = $pdo->prepare("SELECT is_favorite FROM kontakte WHERE id = :id");
        $stmt->execute(['id' => $contact_id]);
        $current_val = $stmt->fetchColumn();
        $new_val = ($current_val == 1) ? 0 : 1;
        $stmt = $pdo->prepare("UPDATE kontakte SET is_favorite = :new_val WHERE id = :id");
        $stmt->execute(['new_val' => $new_val, 'id' => $contact_id]);
        $redirect_id = (isset($_GET['id']) && $_GET['id'] !== '') ? (int) $_GET['id'] : $contact_id;
        $query_params = $_GET;
        $query_params['id'] = $redirect_id;
        header("Location: index.php?" . http_build_query($query_params));
        exit();
    }

    if (isset($_POST['save_notes'])) {
        $contact_id = (int) $_POST['contact_id'];
        $notes = $_POST['notes'];
        $stmt = $pdo->prepare("UPDATE kontakte SET notes = :notes WHERE id = :id");
        $stmt->execute(['notes' => $notes, 'id' => $contact_id]);
        $save_success_msg = "Allgemeine Notizen erfolgreich gespeichert!";
    }

    if (isset($_POST['add_interaction'])) {
        $contact_id = (int) $_POST['contact_id'];
        $nachricht = trim($_POST['nachricht']);
        $sent = (int) $_POST['sent'];
        $channel = !empty($_POST['channel']) ? trim($_POST['channel']) : null;
        if (!empty($nachricht)) {
            $stmt = $pdo->prepare("INSERT INTO interaktionen (kontakt_id, nachricht, sent, channel) VALUES (:kontakt_id, :nachricht, :sent, :channel)");
            $stmt->execute([
                'kontakt_id' => $contact_id,
                'nachricht'   => $nachricht,
                'sent'        => $sent,
                'channel'     => $channel,
            ]);
            $status_stmt = $pdo->prepare("UPDATE kontakte SET contact_status = 'Kontaktiert' WHERE id = :id");
            $status_stmt->execute(['id' => $contact_id]);
            $save_success_msg = "Neue Interaktion erfolgreich hinzugefügt und Status auf 'Kontaktiert' aktualisiert!";
        }
    }

    if (isset($_POST['send_email'])) {
        $contact_id = (int) $_POST['contact_id'];
        $to_email = trim($_POST['email_to']);
        $subject = trim($_POST['email_subject']);
        $body = trim($_POST['email_body']);
        $scheduled_at = !empty($_POST['scheduled_at']) ? trim($_POST['scheduled_at']) : '';

        // Server-side replacement safeguard for any placeholder tags
        $c_stmt = $pdo->prepare("SELECT * FROM kontakte WHERE id = :id");
        $c_stmt->execute(['id' => $contact_id]);
        $c_data = $c_stmt->fetch();
        if ($c_data) {
            $subject = replace_contact_placeholders($subject, $c_data);
            $body = replace_contact_placeholders($body, $c_data);
        }
        if (!empty($to_email) && !empty($subject) && !empty($body)) {
            $is_scheduled = false;
            if (!empty($scheduled_at)) {
                $scheduled_timestamp = strtotime($scheduled_at);
                if ($scheduled_timestamp > time()) {
                    $is_scheduled = true;
                }
            }

            if ($is_scheduled) {
                try {
                    $saved_attachments = [];
                    if (isset($_FILES['email_attachments']) && !empty($_FILES['email_attachments']['name'][0])) {
                        $file_count = count($_FILES['email_attachments']['name']);
                        $upload_dir = __DIR__ . '/uploads/scheduled_attachments/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }

                        for ($i = 0; $i < $file_count; $i++) {
                            if ($_FILES['email_attachments']['error'][$i] === UPLOAD_ERR_OK) {
                                $tmp_name = $_FILES['email_attachments']['tmp_name'][$i];
                                $filename = uniqid() . '_' . basename($_FILES['email_attachments']['name'][$i]);
                                $destination = $upload_dir . $filename;
                                if (move_uploaded_file($tmp_name, $destination)) {
                                    $saved_attachments[] = [
                                        'path' => $destination,
                                        'name' => $_FILES['email_attachments']['name'][$i],
                                    ];
                                }
                            }
                        }
                    }

                    $stmt = $pdo->prepare("INSERT INTO scheduled_emails (kontakt_id, email_to, subject, body, attachments, scheduled_at) VALUES (:kontakt_id, :email_to, :subject, :body, :attachments, :scheduled_at)");
                    $stmt->execute([
                        'kontakt_id'   => $contact_id,
                        'email_to'     => $to_email,
                        'subject'      => $subject,
                        'body'         => $body,
                        'attachments'  => !empty($saved_attachments) ? json_encode($saved_attachments) : null,
                        'scheduled_at' => date('Y-m-d H:i:s', $scheduled_timestamp),
                    ]);
                    $save_success_msg = "E-Mail wurde erfolgreich für " . date('d.m.Y - H:i', $scheduled_timestamp) . " Uhr eingeplant!";
                } catch (Exception $e) {
                    $save_error_msg = "Fehler beim Einplanen der E-Mail: " . $e->getMessage();
                }
            } else {
                require_once 'phpmailer/Exception.php';
                require_once 'phpmailer/PHPMailer.php';
                require_once 'phpmailer/SMTP.php';
                $contact_stmt = $pdo->prepare("SELECT contact_name FROM kontakte WHERE id = :id");
                $contact_stmt->execute(['id' => $contact_id]);
                $recipient_name = $contact_stmt->fetchColumn() ?: '';
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = SMTP_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = SMTP_USER;
                    $mail->Password = SMTP_PASS;
                    $mail->SMTPSecure = SMTP_SECURE;
                    $mail->Port = SMTP_PORT;
                    $mail->CharSet = 'UTF-8';
                    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                    $mail->addAddress($to_email, $recipient_name);
                    $attachment_log = "";
                    if (isset($_FILES['email_attachments']) && !empty($_FILES['email_attachments']['name'][0])) {
                        $file_count = count($_FILES['email_attachments']['name']);
                        $attached_names = [];
                        for ($i = 0; $i < $file_count; $i++) {
                            if ($_FILES['email_attachments']['error'][$i] === UPLOAD_ERR_OK) {
                                $tmp_name = $_FILES['email_attachments']['tmp_name'][$i];
                                $filename = $_FILES['email_attachments']['name'][$i];
                                $mail->addAttachment($tmp_name, $filename);
                                $attached_names[] = $filename;
                            }
                        }
                        if (!empty($attached_names)) {
                            $attachment_log = "\nAnlagen: " . implode(', ', $attached_names);
                        }
                    }
                    $mail->isHTML(true);
                    $mail->Subject = $subject;
                    $mail->Body = format_email_html_for_sending($body);
                    $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $body));
                    $mail->send();
                    $log_message = "E-Mail gesendet.\nBetreff: " . $subject . $attachment_log . "\n\nInhalt:\n" . $body;
                    $stmt = $pdo->prepare("INSERT INTO interaktionen (kontakt_id, nachricht, sent, channel, created_at) VALUES (:kontakt_id, :nachricht, 1, 'Email', :created_at)");
                    $stmt->execute([
                        'kontakt_id' => $contact_id,
                        'nachricht'   => $log_message,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $status_stmt = $pdo->prepare("UPDATE kontakte SET contact_status = 'Kontaktiert' WHERE id = :id");
                    $status_stmt->execute(['id' => $contact_id]);
                    $save_success_msg = "E-Mail wurde erfolgreich versendet und im Verlauf protokolliert!";
                } catch (Exception $e) {
                    $save_error_msg = "Fehler beim E-Mail-Versand: {$mail->ErrorInfo}";
                }
            }
        } else {
            $save_error_msg = "Bitte füllen Sie alle erforderlichen E-Mail-Felder aus.";
        }
    }

    if (isset($_POST['delete_kontakt'])) {
        $contact_id = (int) $_POST['contact_id'];
        $stmt = $pdo->prepare("DELETE FROM kontakte WHERE id = :id");
        $stmt->execute(['id' => $contact_id]);
        $query_params = $_GET;
        unset($query_params['id']);
        header("Location: index.php?" . http_build_query($query_params));
        exit();
    }

    if (isset($_POST['save_kontakt_main'])) {
        $id = (int) $_POST['contact_id'];
        $stmt = $pdo->prepare("UPDATE kontakte SET
            institute_name = :institute_name,
            contact_name = :contact_name,
            first_name = :first_name,
            last_name = :last_name,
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
            gender = :gender,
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
            'gender' => $_POST['gender'],
            'nlp_status' => $_POST['nlp_status'],
            'nlp_coach' => (int) $_POST['nlp_coach'],
            'is_customer' => (int) $_POST['is_customer'],
        ]);
        $query_params = $_GET;
        $query_params['id'] = $id;
        header("Location: index.php?" . http_build_query($query_params));
        exit();
    }

    if (isset($_POST['update_status_contact_id']) && isset($_POST['new_contact_status'])) {
        $contact_id = (int) $_POST['update_status_contact_id'];
        $new_status = $_POST['new_contact_status'];
        $stmt = $pdo->prepare("UPDATE kontakte SET contact_status = :status WHERE id = :id");
        $stmt->execute(['status' => $new_status, 'id' => $contact_id]);
        $query_params = $_GET;
        $query_params['id'] = $contact_id;
        header("Location: index.php?" . http_build_query($query_params));
        exit();
    }

    if (isset($_POST['update_blacklist_contact_id']) && isset($_POST['is_blacklist'])) {
        $contact_id = (int) $_POST['update_blacklist_contact_id'];
        $is_blacklist = (int) $_POST['is_blacklist'];
        $stmt = $pdo->prepare("UPDATE kontakte SET is_blacklist = :is_blacklist WHERE id = :id");
        $stmt->execute(['is_blacklist' => $is_blacklist, 'id' => $contact_id]);
        $query_params = $_GET;
        $query_params['id'] = $contact_id;
        header("Location: index.php?" . http_build_query($query_params));
        exit();
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_input = isset($_GET['filter']) ? $_GET['filter'] : [];
$filter = is_array($filter_input) ? $filter_input : ($filter_input === 'all' || $filter_input === '' ? [] : [$filter_input]);
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$limit = isset($_GET['limit']) ? $_GET['limit'] : 100;

$allowed_sorts = [
    'newest' => 'created_at DESC',
    'oldest' => 'created_at ASC',
    'random' => 'RAND()',
    'asc'    => 'contact_name ASC',
    'desc'   => 'contact_name DESC',
];
$order_by = isset($allowed_sorts[$sort]) ? $allowed_sorts[$sort] : 'created_at DESC';

$where_clauses = [];
$params = [];

if ($search !== '') {
    $where_clauses[] = "(contact_name LIKE :search OR institute_name LIKE :search)";
    $params['search'] = "%$search%";
}

foreach ($filter as $f) {
    if ($f === 'favorites') {
        $where_clauses[] = "is_favorite = 1";
    } elseif ($f === 'non_favorites') {
        $where_clauses[] = "is_favorite = 0";
    } elseif ($f === 'contacted') {
        $where_clauses[] = "LOWER(contact_status) = 'kontaktiert'";
    } elseif ($f === 'not_contacted') {
        $where_clauses[] = "(contact_status IS NULL OR TRIM(contact_status) = '' OR LOWER(contact_status) = 'entdeckt' OR LOWER(contact_status) = 'entdekt')";
    } elseif ($f === 'no_interest') {
        $where_clauses[] = "LOWER(contact_status) = 'kein interesse'";
    } elseif ($f === 'blacklisted') {
        $where_clauses[] = "is_blacklist = 1";
    } elseif ($f === 'non_blacklisted') {
        $where_clauses[] = "(is_blacklist = 0 OR is_blacklist IS NULL)";
    } elseif ($f === 'last_sent') {
        $where_clauses[] = "id IN (SELECT kontakt_id FROM interaktionen WHERE id IN (SELECT MAX(id) FROM interaktionen GROUP BY kontakt_id) AND sent = 1) AND (contact_status IS NULL OR LOWER(contact_status) != 'kein interesse')";
    } elseif ($f === 'last_received') {
        $where_clauses[] = "id IN (SELECT kontakt_id FROM interaktionen WHERE id IN (SELECT MAX(id) FROM interaktionen GROUP BY kontakt_id) AND sent = 0) AND (contact_status IS NULL OR LOWER(contact_status) != 'kein interesse')";
    } elseif ($f === 'nlp_coach_1') {
        $where_clauses[] = "nlp_coach = 1";
    } elseif ($f === 'nlp_coach_0') {
        $where_clauses[] = "nlp_coach = 0";
    } elseif ($f === 'customer_1') {
        $where_clauses[] = "is_customer = 1";
    } elseif ($f === 'customer_0') {
        $where_clauses[] = "is_customer = 0";
    } elseif ($f === 'trainer') {
        $where_clauses[] = "nlp_status = 'Trainer'";
    } elseif ($f === 'master') {
        $where_clauses[] = "nlp_status = 'Master'";
    } elseif ($f === 'practitioner') {
        $where_clauses[] = "nlp_status = 'Practitioner'";
    } elseif ($f === 'master_trainer') {
    $where_clauses[] = "(nlp_status = 'Master Trainer' OR nlp_status = 'Master & Trainer')";
    } elseif ($f === 'other') {
        $where_clauses[] = "(LOWER(nlp_status) = 'other' OR LOWER(nlp_status) = 'sonstiges' OR nlp_status = 'Other' OR nlp_status NOT IN ('Trainer', 'Master', 'Practitioner', 'Master Trainer', 'Master & Trainer'))";
    } elseif ($f === 'source_google') {
        $where_clauses[] = "LOWER(lead_source) LIKE '%google%'";
    } elseif ($f === 'source_xing') {
        $where_clauses[] = "LOWER(lead_source) LIKE '%xing%'";
    } elseif ($f === 'source_linkedin') {
        $where_clauses[] = "LOWER(lead_source) LIKE '%linkedin%'";
    } elseif ($f === 'source_dvnlp') {
        $where_clauses[] = "LOWER(lead_source) LIKE '%dvnlp%'";
    } elseif ($f === 'source_in') {
        $where_clauses[] = "LOWER(lead_source) LIKE 'in'";
    } elseif ($f === 'source_direct') {
        $where_clauses[] = "LOWER(lead_source) LIKE '%direct%'";
    } elseif ($f === 'source_other') {
        $where_clauses[] = "(
            lead_source IS NULL 
            OR TRIM(lead_source) = '' 
            OR (
                LOWER(lead_source) NOT LIKE '%google%' 
                AND LOWER(lead_source) NOT LIKE '%xing%' 
                AND LOWER(lead_source) NOT LIKE '%linkedin%' 
                AND LOWER(lead_source) NOT LIKE '%dvnlp%' 
                AND LOWER(lead_source) NOT LIKE 'in' 
                AND LOWER(lead_source) NOT LIKE '%direct%'
            )
        )";
    }
}

$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = " WHERE " . implode(" AND ", $where_clauses);
}

$status_order_prefix = "";
if (empty($filter) || in_array('favorites', $filter) || in_array('non_favorites', $filter)) {
    $status_order_prefix = "CASE WHEN LOWER(contact_status) = 'kein interesse' THEN 1 ELSE 0 END ASC, ";
}

$count_query = "SELECT COUNT(*) FROM kontakte" . $where_sql;
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_contacts_count = (int) $count_stmt->fetchColumn();

$sql_limit_clause = "";
if ($limit !== 'all') {
    $limit_val = (int) $limit;
    if ($limit_val <= 0) {
        $limit_val = 100;
    }
    $sql_limit_clause = " LIMIT " . $limit_val;
}

$query = "SELECT id, contact_name, institute_name, is_favorite, contact_status FROM kontakte" . $where_sql . " ORDER BY " . $status_order_prefix . $order_by . $sql_limit_clause;
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$contacts = $stmt->fetchAll();

$selected_id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$selected_contact = null;
$interactions = [];

if ($selected_id) {
    $stmt = $pdo->prepare("SELECT * FROM kontakte WHERE id = :id");
    $stmt->execute(['id' => $selected_id]);
    $selected_contact = $stmt->fetch();
    if ($selected_contact) {
        if (!empty($selected_contact['email'])) {
            sync_received_emails($pdo, $selected_contact['id'], $selected_contact['email']);
        }

        $stmt = $pdo->prepare("SELECT * FROM interaktionen WHERE kontakt_id = :id ORDER BY created_at ASC");
        $stmt->execute(['id' => $selected_id]);
        $interactions = $stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM - Kontakte & Interaktionen</title>
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Quill Rich Text Editor -->
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
</head>
<body class="bg-gray-100 h-screen flex flex-col overflow-hidden">
    <header class="bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center shrink-0">
        <h1 class="text-2xl font-bold text-gray-800"><a href="index.php" class="hover:text-blue-500">CRM-App</a></h1>
        <div class="flex items-center gap-3">
            <a href="data.php" class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 px-3.5 py-2 rounded-md font-medium transition-colors">Datenbank</a>
            <a href="import.php" class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 px-3.5 py-2 rounded-md font-medium transition-colors">CSV Import</a>
            <a href="import2.php" class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 px-3.5 py-2 rounded-md font-medium transition-colors">Import v2</a>
            <a href="merge-duplicates.php" class="text-sm bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 px-3.5 py-2 rounded-md font-medium transition-colors">De-Duplicator</a>
            <a href="?logout=1" class="text-sm bg-red-50 hover:bg-red-100 text-red-600 px-3.5 py-2 rounded-md font-medium transition-colors">Abmelden</a>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden">
        <?php include 'components/sidebar.php'; ?>
        <?php if (!$selected_contact): ?>
            <main class="flex-1 bg-white flex flex-col justify-center items-center text-gray-400">
                <svg class="w-16 h-16 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                </svg>
                <p class="text-xl font-medium">Bitte wählen Sie links einen Kontakt aus, um Details anzuzeigen.</p>
            </main>
        <?php else: ?>
            <main class="flex-1 flex overflow-hidden bg-white">
                <div class="flex-1 overflow-y-auto p-8 border-r border-gray-100 flex flex-col justify-between">
                    <div id="contact-info-section">
                        <?php include 'components/contact-info.php'; ?>
                    </div>
                </div>
                <aside class="w-80 md:w-96 flex-shrink-0 bg-gray-50 border-l border-gray-200 flex flex-col h-full overflow-y-auto">
                    <?php include 'components/ai-chat.php'; ?>
                </aside>
            </main>
        <?php endif; ?>
    </div>

    <script>
        function enableNotesEdit() {
            document.getElementById('notes-view-mode').classList.add('hidden');
            document.getElementById('notes-edit-mode').classList.remove('hidden');
        }

        function disableNotesEdit() {
            document.getElementById('notes-view-mode').classList.remove('hidden');
            document.getElementById('notes-edit-mode').classList.add('hidden');
        }

        function enableContactEdit() {
            const displayView = document.getElementById('contact-display-view');
            const editView = document.getElementById('contact-edit-view');
            if (displayView && editView) {
                displayView.classList.add('hidden');
                editView.classList.remove('hidden');
                editView.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function disableContactEdit() {
            const displayView = document.getElementById('contact-display-view');
            const editView = document.getElementById('contact-edit-view');
            if (displayView && editView) {
                displayView.classList.remove('hidden');
                editView.classList.add('hidden');
                displayView.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        // Backward compatibility alias
        function openEditContactModal() { enableContactEdit(); }
        function closeEditContactModal() { disableContactEdit(); }

        function toggleEmailMode(showEmail) {
            const emailSection = document.getElementById('email-section');
            const logInteractionSection = document.getElementById('log-interaction-section');
            if (showEmail) {
                if (logInteractionSection) {
                    logInteractionSection.classList.add('hidden');
                }
                if (emailSection) {
                    emailSection.classList.remove('hidden');
                }
                if (emailSection) {
                    emailSection.scrollIntoView({behavior: 'smooth', block: 'start'});
                }
            } else {
                if (logInteractionSection) {
                    logInteractionSection.classList.remove('hidden');
                }
                if (emailSection) {
                    emailSection.classList.add('hidden');
                }
                if (logInteractionSection) {
                    logInteractionSection.scrollIntoView({behavior: 'smooth', block: 'start'});
                }
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            const contactsList = document.getElementById('sidebar-contacts-list');
            if (contactsList) {
                const savedScrollTop = sessionStorage.getItem('sidebar_scroll_top');
                if (savedScrollTop !== null) {
                    contactsList.scrollTop = parseInt(savedScrollTop, 10);
                }
                contactsList.addEventListener('scroll', function () {
                    sessionStorage.setItem('sidebar_scroll_top', contactsList.scrollTop);
                });
            }

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('edit') === '1') {
                openEditContactModal();
            }
        });
    </script>
</body>
</html>