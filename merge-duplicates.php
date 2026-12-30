<?php
// Increase memory and safety limits
ini_set('memory_limit', '256M');
set_time_limit(120);

require_once __DIR__ . '/config.php';

// Release PHP session lock immediately
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

$fields_config = [
    'contact_name'        => 'Name (Kontaktperson)',
    'institute_name'      => 'Name Institut',
    'first_name'          => 'Vorname',
    'last_name'           => 'Nachname',
    'gender'              => 'Geschlecht',
    'email'               => 'E-Mail',
    'website'             => 'Webseite',
    'phone'               => 'Telefon',
    'street_address'      => 'Straße & Nr.',
    'zip_code'            => 'PLZ',
    'city'                => 'Stadt',
    'country'             => 'Land',
    'linkedin'            => 'LinkedIn',
    'xing'                => 'Xing',
    'instagram'           => 'Instagram',
    'language'            => 'Sprache',
    'contact_status'      => 'Status',
    'lead_source'         => 'Quelle',
    'nlp_status'          => 'NLP Status',
    'nlp_coach'           => 'NLP Coach',
    'is_customer'         => 'Bestehender Kunde',
    'notes'               => 'Notizen / Profilinfos'
];

$manual_conflict_fields = [
    'email'          => 'E-Mail',
    'website'        => 'Webseite',
    'phone'          => 'Telefon',
    'street_address' => 'Straße & Nr.',
    'zip_code'       => 'PLZ',
    'city'           => 'Stadt',
    'country'        => 'Land',
];

$auto_fields = [
    'contact_name'        => 'Name (Kontaktperson)',
    'institute_name'      => 'Name Institut',
    'first_name'          => 'Vorname',
    'last_name'           => 'Nachname',
    'gender'              => 'Geschlecht',
    'linkedin'            => 'LinkedIn',
    'xing'                => 'Xing',
    'instagram'           => 'Instagram',
    'language'            => 'Sprache',
    'contact_status'      => 'Status',
    'lead_source'         => 'Quelle',
    'nlp_status'          => 'NLP Status',
    'nlp_coach'           => 'NLP Coach',
    'is_customer'         => 'Bestehender Kunde',
    'notes'               => 'Notizen / Profilinfos'
];

// Helper: Clean value and treat dashes / placeholders as empty
function clean_field_val($val) {
    $val = trim((string)($val ?? ''));
    if ($val === '-' || $val === '--' || $val === '---' || strtolower($val) === 'n/a' || strtolower($val) === 'k.a.') {
        return '';
    }
    return $val;
}

// Helper: Check if an email is a placeholder/dummy email
function is_dummy_email($email) {
    $email = strtolower(trim($email ?? ''));
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return true;
    }
    $dummy_patterns = [
        'nicht@gefunden', 'keine@', 'kein@', 'nein@', 'dummy@', 'test@test', 'example.com',
        'example.org', 'none@', 'unbekannt@', 'null@', 'info@example', 'mail@example'
    ];
    foreach ($dummy_patterns as $dp) {
        if (strpos($email, $dp) !== false) {
            return true;
        }
    }
    return false;
}

// Helper: Check if a contact name is valid
function is_valid_person_name($name) {
    $name = trim($name ?? '');
    if (mb_strlen($name) < 4) {
        return false;
    }
    $lower = mb_strtolower($name, 'UTF-8');
    $dummy_names = ['-', '--', '---', 'neuer kontakt', 'unbekannt', 'kein name', 'kontakt', 'n/a', 'k.a.', 'anonym', 'test'];
    if (in_array($lower, $dummy_names)) {
        return false;
    }
    $words = preg_split('/[\s,\.\-]+/u', $lower, -1, PREG_SPLIT_NO_EMPTY);
    return count($words) >= 2;
}

// Helper: Clean & Normalize contact names for token matching
function normalize_name_for_matching($name) {
    $name = mb_strtolower(trim($name ?? ''), 'UTF-8');
    $titles = ['dr.', 'dr', 'prof.', 'prof', 'dipl.-psych.', 'dipl.', 'dipl', 'herr', 'frau', 'msc', 'bsc', 'ba', 'ma', 'mag.', 'mag', 'mba'];
    $words = preg_split('/[\s,\.\-]+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
    $filtered = array_filter($words, function($w) use ($titles) {
        return !in_array($w, $titles) && mb_strlen($w) > 1;
    });
    sort($filtered);
    return implode(' ', $filtered);
}

// -------------------------------------------------------------
// POST ACTION 1: SINGLE GROUP MANUAL MERGE (WITH IMMEDIATE REDIRECT)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['execute_merge'])) {
    $master_id = (int)$_POST['master_id'];
    $raw_dup_ids = explode(',', $_POST['duplicate_ids'] ?? '');
    $cluster_redirect_idx = (int)($_POST['current_cluster_idx'] ?? 0);
    
    $duplicate_ids = array_values(array_filter(array_map('intval', $raw_dup_ids), function($id) use ($master_id) {
        return $id > 0 && $id !== $master_id;
    }));

    if ($master_id > 0 && !empty($duplicate_ids)) {
        try {
            $pdo->beginTransaction();

            $update_fields = [];
            $update_params = [':master_id' => $master_id];

            foreach ($manual_conflict_fields as $field_key => $field_label) {
                $val = clean_field_val($_POST['field_' . $field_key] ?? null);
                $update_fields[] = "`$field_key` = :$field_key";
                $update_params[':' . $field_key] = ($val !== '') ? $val : null;
            }

            foreach ($auto_fields as $field_key => $field_label) {
                if ($field_key === 'notes' && isset($_POST['notes_merge_option']) && $_POST['notes_merge_option'] === 'combine') {
                    $notes_parts = [];
                    $all_ids = array_merge([$master_id], $duplicate_ids);
                    $in_notes = implode(',', array_map('intval', $all_ids));
                    $notes_stmt = $pdo->query("SELECT id, contact_name, notes FROM kontakte WHERE id IN ($in_notes) ORDER BY id DESC");
                    $all_c = $notes_stmt->fetchAll();
                    foreach ($all_c as $c) {
                        $n = trim($c['notes'] ?? '');
                        if (!empty($n)) {
                            $notes_parts[] = "[Notiz ID #" . $c['id'] . " (" . $c['contact_name'] . ")]:\n" . $n;
                        }
                    }
                    $update_fields[] = "`notes` = :notes";
                    $update_params[':notes'] = !empty($notes_parts) ? implode("\n\n---\n\n", $notes_parts) : null;
                } else {
                    $val = clean_field_val($_POST['field_' . $field_key] ?? null);
                    $update_fields[] = "`$field_key` = :$field_key";
                    $update_params[':' . $field_key] = ($val !== '') ? $val : null;
                }
            }

            $all_ids = array_merge([$master_id], $duplicate_ids);
            $in_fav = implode(',', array_map('intval', $all_ids));
            $fav_stmt = $pdo->query("SELECT MAX(is_favorite) FROM kontakte WHERE id IN ($in_fav)");
            $update_fields[] = "`is_favorite` = :is_favorite";
            $update_params[':is_favorite'] = (int)$fav_stmt->fetchColumn();

            $sql_update = "UPDATE kontakte SET " . implode(', ', $update_fields) . " WHERE id = :master_id";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute($update_params);

            $placeholders = implode(',', array_fill(0, count($duplicate_ids), '?'));
            $reassign_params = array_values(array_merge([$master_id], $duplicate_ids));

            $stmt_inter = $pdo->prepare("UPDATE interaktionen SET kontakt_id = ? WHERE kontakt_id IN ($placeholders)");
            $stmt_inter->execute($reassign_params);

            $stmt_emails = $pdo->prepare("UPDATE scheduled_emails SET kontakt_id = ? WHERE kontakt_id IN ($placeholders)");
            $stmt_emails->execute($reassign_params);

            $stmt_ai = $pdo->prepare("UPDATE ai_messages SET kontakt_id = ? WHERE kontakt_id IN ($placeholders)");
            $stmt_ai->execute($reassign_params);

            $stmt_del = $pdo->prepare("DELETE FROM kontakte WHERE id IN ($placeholders)");
            $stmt_del->execute($duplicate_ids);

            $pdo->commit();

            header("Location: merge-duplicates.php?cluster=" . $cluster_redirect_idx . "&msg=" . urlencode("✓ Kontakt ID #$master_id erfolgreich zusammengeführt! (" . count($duplicate_ids) . " Duplikat(e) gelöscht)."));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            header("Location: merge-duplicates.php?cluster=" . $cluster_redirect_idx . "&err=" . urlencode("Fehler beim Zusammenführen: " . $e->getMessage()));
            exit;
        }
    }
}

// -------------------------------------------------------------
// POST ACTION 2: 1-CLICK BATCH AUTO-MERGE ALL CLEAN GROUPS
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auto_merge_all_clean'])) {
    try {
        // Run fresh duplicate query
        $fresh_stmt = $pdo->query("SELECT * FROM kontakte ORDER BY id ASC");
        $all_c_list = $fresh_stmt->fetchAll(PDO::FETCH_ASSOC);

        $p = [];
        $c_by_id = [];
        $em_map = [];
        $nm_map = [];

        foreach ($all_c_list as $c) {
            $id = (int)$c['id'];
            $p[$id] = $id;
            $c_by_id[$id] = $c;

            $em = strtolower(trim($c['email'] ?? ''));
            if (!empty($em) && !is_dummy_email($em)) {
                $em_map[$em][] = $id;
            }

            $raw_n = $c['contact_name'] ?? '';
            if (is_valid_person_name($raw_n)) {
                $norm_n = normalize_name_for_matching($raw_n);
                $w = explode(' ', $norm_n);
                if (count($w) >= 2) {
                    $nm_map[$norm_n][] = $id;
                }
            }
        }

        function f_set($v, &$parent) {
            if ($v === $parent[$v]) return $v;
            return $parent[$v] = f_set($parent[$v], $parent);
        }
        function u_set($a, $b, &$parent) {
            $a = f_set($a, $parent);
            $b = f_set($b, $parent);
            if ($a !== $b) $parent[$b] = $a;
        }

        foreach ([$em_map, $nm_map] as $map) {
            foreach ($map as $ids) {
                if (count($ids) > 1) {
                    $first = $ids[0];
                    for ($k = 1; $k < count($ids); $k++) {
                        u_set($first, $ids[$k], $p);
                    }
                }
            }
        }

        $cl = [];
        foreach ($all_c_list as $c) {
            $root = f_set((int)$c['id'], $p);
            $cl[$root][] = (int)$c['id'];
        }
        $dup_cl = array_values(array_filter($cl, function($g) { return count($g) >= 2; }));

        $pdo->beginTransaction();
        $merged_count = 0;
        $deleted_count = 0;

        foreach ($dup_cl as $c_ids) {
            if (count($c_ids) < 2) continue;

            $c_list = array_map(function($id) use ($c_by_id) { return $c_by_id[$id]; }, $c_ids);

            // Check if 100% clean
            $has_conflict = false;
            foreach ($manual_conflict_fields as $fk => $fl) {
                $distinct = [];
                foreach ($c_list as $c) {
                    $v = clean_field_val($c[$fk] ?? '');
                    if ($v !== '' && !in_array($v, $distinct)) {
                        $distinct[] = $v;
                    }
                }
                if (count($distinct) > 1) {
                    $has_conflict = true;
                    break;
                }
            }
            if ($has_conflict) continue;

            $master_id = (int)$c_list[0]['id'];
            $dup_ids = array_values(array_filter(array_map('intval', array_slice($c_ids, 1)), function($id) use ($master_id) {
                return $id > 0 && $id !== $master_id;
            }));
            if (empty($dup_ids)) continue;

            $c_list_desc = $c_list;
            usort($c_list_desc, function($a, $b) { return $b['id'] - $a['id']; });

            $up_fields = [];
            $up_params = [':master_id' => $master_id];

            foreach ($manual_conflict_fields as $fk => $fl) {
                $chosen = null;
                foreach ($c_list as $c) {
                    $v = clean_field_val($c[$fk] ?? '');
                    if ($v !== '') { $chosen = $v; break; }
                }
                $up_fields[] = "`$fk` = :$fk";
                $up_params[':' . $fk] = $chosen;
            }

            foreach ($auto_fields as $fk => $fl) {
                if ($fk === 'notes') {
                    $notes_parts = [];
                    foreach ($c_list_desc as $c) {
                        $n = trim($c['notes'] ?? '');
                        if (!empty($n)) {
                            $notes_parts[] = "[Notiz ID #" . $c['id'] . " (" . $c['contact_name'] . ")]:\n" . $n;
                        }
                    }
                    $up_fields[] = "`notes` = :notes";
                    $up_params[':notes'] = !empty($notes_parts) ? implode("\n\n---\n\n", $notes_parts) : null;
                } else {
                    $chosen = null;
                    foreach ($c_list_desc as $c) {
                        $v = clean_field_val($c[$fk] ?? '');
                        if ($v !== '') { $chosen = $v; break; }
                    }
                    $up_fields[] = "`$fk` = :$fk";
                    $up_params[':' . $fk] = $chosen;
                }
            }

            $fav_max = 0;
            foreach ($c_list as $c) {
                if ((int)($c['is_favorite'] ?? 0) === 1) { $fav_max = 1; break; }
            }
            $up_fields[] = "`is_favorite` = :is_favorite";
            $up_params[':is_favorite'] = $fav_max;

            $sql_up = "UPDATE kontakte SET " . implode(', ', $up_fields) . " WHERE id = :master_id";
            $stmt_up = $pdo->prepare($sql_up);
            $stmt_up->execute($up_params);

            $ph = implode(',', array_fill(0, count($dup_ids), '?'));
            $r_params = array_values(array_merge([$master_id], $dup_ids));

            $pdo->prepare("UPDATE interaktionen SET kontakt_id = ? WHERE kontakt_id IN ($ph)")->execute($r_params);
            $pdo->prepare("UPDATE scheduled_emails SET kontakt_id = ? WHERE kontakt_id IN ($ph)")->execute($r_params);
            $pdo->prepare("UPDATE ai_messages SET kontakt_id = ? WHERE kontakt_id IN ($ph)")->execute($r_params);
            $pdo->prepare("DELETE FROM kontakte WHERE id IN ($ph)")->execute($dup_ids);

            $merged_count++;
            $deleted_count += count($dup_ids);
        }

        $pdo->commit();
        header("Location: merge-duplicates.php?msg=" . urlencode("⚡ Erfolgreich $merged_count konfliktfreie Gruppen automatisch zusammengeführt ($deleted_count Duplikate gelöscht)!"));
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: merge-duplicates.php?err=" . urlencode("Fehler beim Auto-Merge: " . $e->getMessage()));
        exit;
    }
}

// -------------------------------------------------------------
// FRESH LOAD & CLUSTERING FOR VIEW
// -------------------------------------------------------------
$all_contacts_stmt = $pdo->query("SELECT * FROM kontakte ORDER BY id ASC");
$all_contacts = $all_contacts_stmt->fetchAll(PDO::FETCH_ASSOC);

$parent = [];
$contacts_by_id = [];
$email_map = [];
$name_map = [];

function find_set($v, &$parent) {
    if ($v === $parent[$v]) return $v;
    return $parent[$v] = find_set($parent[$v], $parent);
}
function union_sets($a, $b, &$parent) {
    $a = find_set($a, $parent);
    $b = find_set($b, $parent);
    if ($a !== $b) $parent[$b] = $a;
}

foreach ($all_contacts as $c) {
    $id = (int)$c['id'];
    $parent[$id] = $id;
    $contacts_by_id[$id] = $c;

    $email = strtolower(trim($c['email'] ?? ''));
    if (!empty($email) && !is_dummy_email($email)) {
        $email_map[$email][] = $id;
    }

    $raw_name = $c['contact_name'] ?? '';
    if (is_valid_person_name($raw_name)) {
        $norm_name = normalize_name_for_matching($raw_name);
        $words = explode(' ', $norm_name);
        if (count($words) >= 2) {
            $name_map[$norm_name][] = $id;
        }
    }
}

foreach ([$email_map, $name_map] as $map) {
    foreach ($map as $ids) {
        if (count($ids) > 1) {
            $first = $ids[0];
            for ($k = 1; $k < count($ids); $k++) {
                union_sets($first, $ids[$k], $parent);
            }
        }
    }
}

$clusters = [];
foreach ($all_contacts as $c) {
    $root = find_set((int)$c['id'], $parent);
    $clusters[$root][] = (int)$c['id'];
}

$duplicate_clusters = array_values(array_filter($clusters, function($group) {
    return count($group) >= 2;
}));

// Count clean groups
$clean_clusters_indices = [];
foreach ($duplicate_clusters as $c_idx => $c_ids) {
    $has_conflict = false;
    foreach ($manual_conflict_fields as $fk => $fl) {
        $vals = [];
        foreach ($c_ids as $cid) {
            $v = clean_field_val($contacts_by_id[$cid][$fk] ?? '');
            if ($v !== '' && !in_array($v, $vals)) {
                $vals[] = $v;
            }
        }
        if (count($vals) > 1) {
            $has_conflict = true;
            break;
        }
    }
    if (!$has_conflict) {
        $clean_clusters_indices[] = $c_idx;
    }
}

// Current Selected Cluster Index
$selected_cluster_index = isset($_GET['cluster']) ? (int)$_GET['cluster'] : 0;
if ($selected_cluster_index >= count($duplicate_clusters)) {
    $selected_cluster_index = max(0, count($duplicate_clusters) - 1);
}
$active_cluster_ids = $duplicate_clusters[$selected_cluster_index] ?? [];
$active_cluster_contacts = array_map(function($id) use ($contacts_by_id) {
    return $contacts_by_id[$id];
}, $active_cluster_ids);

usort($active_cluster_contacts, function($a, $b) {
    return $b['id'] - $a['id'];
});

$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Duplikate zusammenführen</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen text-gray-800 p-6 md:p-10 font-sans">
    <div class="max-w-7xl mx-auto space-y-6">

        <!-- HEADER -->
        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-gray-900 flex items-center gap-3">
                    <span>Duplikate zusammenführen</span>
                    <span class="text-xs font-bold px-3 py-1 bg-amber-100 text-amber-800 rounded-full border border-amber-200">
                        <?php echo count($duplicate_clusters); ?> Duplikat-Gruppe(n) übrig
                    </span>
                </h1>
                <p class="text-sm text-gray-500 mt-1">
                    <strong><?php echo count($clean_clusters_indices); ?></strong> von <?php echo count($duplicate_clusters); ?> Gruppen haben <strong>0 Konflikte</strong>.
                </p>
            </div>
            
            <div class="flex items-center gap-3">
                <?php if (count($clean_clusters_indices) > 0): ?>
                    <form method="POST" action="merge-duplicates.php">
                        <button type="submit" name="auto_merge_all_clean" value="1" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-5 rounded-lg text-sm shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Alle <?php echo count($clean_clusters_indices); ?> konfliktfreien Gruppen auto-mergen</span>
                        </button>
                    </form>
                <?php endif; ?>
                <a href="index.php" class="bg-gray-800 hover:bg-gray-900 text-white font-bold py-2.5 px-5 rounded-lg text-sm transition-colors shadow-sm">
                    &larr; Zum CRM
                </a>
            </div>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="p-4 rounded-xl font-medium shadow-sm bg-green-50 border border-green-200 text-green-800">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($err)): ?>
            <div class="p-4 rounded-xl font-medium shadow-sm bg-red-50 border border-red-200 text-red-800">
                <?php echo htmlspecialchars($err); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($duplicate_clusters)): ?>
            <div class="bg-white p-12 rounded-xl border border-gray-200 shadow-sm text-center space-y-4">
                <div class="inline-flex p-4 rounded-full bg-green-100 text-green-600">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-800">Perfekt! Keine Duplikate mehr vorhanden.</h2>
                <p class="text-gray-500 text-sm">Alle Datensätze wurden erfolgreich zusammengeführt.</p>
                <div class="pt-4">
                    <a href="index.php" class="bg-gray-800 hover:bg-gray-900 text-white font-bold py-2.5 px-6 rounded-lg text-sm">Zum CRM Dashboard</a>
                </div>
            </div>
        <?php else: ?>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

                <!-- SIDEBAR -->
                <div class="lg:col-span-1 bg-white rounded-xl border border-gray-200 shadow-sm p-4 space-y-3">
                    <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider">Erkannte Gruppen</h3>
                    <div class="space-y-2 max-h-[75vh] overflow-y-auto pr-1">
                        <?php foreach ($duplicate_clusters as $idx => $cluster_ids): ?>
                            <?php 
                            $first_contact = $contacts_by_id[$cluster_ids[0]];
                            $isActive = ($idx === $selected_cluster_index);
                            $isClean = in_array($idx, $clean_clusters_indices);
                            ?>
                            <a href="merge-duplicates.php?cluster=<?php echo $idx; ?>" class="block p-3 rounded-lg border text-left transition-all <?php echo $isActive ? 'bg-blue-50 border-blue-500 ring-2 ring-blue-500/20' : 'bg-gray-50 border-gray-200 hover:bg-gray-100'; ?>">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-sm text-gray-900 truncate">
                                        <?php echo htmlspecialchars($first_contact['contact_name'] ?: 'Unbenannt'); ?>
                                    </span>
                                    <?php if ($isClean): ?>
                                        <span class="text-[10px] bg-green-100 text-green-700 font-bold px-1.5 py-0.5 rounded">0 Konflikte</span>
                                    <?php else: ?>
                                        <span class="text-[10px] bg-amber-100 text-amber-700 font-bold px-1.5 py-0.5 rounded">⚠️ Konflikt</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-gray-500 mt-0.5 truncate">
                                    <?php echo htmlspecialchars($first_contact['institute_name'] ?: ($first_contact['email'] ?: 'ID: ' . $first_contact['id'])); ?>
                                </div>
                                <div class="mt-2 flex items-center justify-between text-[11px] font-semibold">
                                    <span class="text-gray-500">
                                        <?php echo count($cluster_ids); ?> Einträge
                                    </span>
                                    <span class="text-blue-600">Prüfen &rarr;</span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- MAIN REVIEW & MERGE FORM -->
                <div class="lg:col-span-3 bg-white rounded-xl border border-gray-200 shadow-sm p-6 space-y-6">
                    
                    <div class="border-b border-gray-200 pb-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Gruppe <?php echo ($selected_cluster_index + 1); ?> von <?php echo count($duplicate_clusters); ?></span>
                            <h2 class="text-2xl font-bold text-gray-900">
                                <?php echo htmlspecialchars($active_cluster_contacts[0]['contact_name'] ?? 'Kontakt'); ?>
                            </h2>
                        </div>
                        
                        <?php 
                        $next_cluster_index = ($selected_cluster_index + 1 < count($duplicate_clusters)) ? $selected_cluster_index + 1 : 0;
                        ?>
                        <a href="merge-duplicates.php?cluster=<?php echo $next_cluster_index; ?>" class="text-xs font-bold text-gray-600 hover:text-gray-900 bg-gray-100 hover:bg-gray-200 px-4 py-2 rounded-lg border border-gray-300 transition-colors flex items-center gap-1.5 shadow-sm">
                            <span>Gruppe überspringen</span> &rarr;
                        </a>
                    </div>

                    <form method="POST" action="merge-duplicates.php">
                        <input type="hidden" name="current_cluster_idx" value="<?php echo $selected_cluster_index; ?>">
                        
                        <!-- MASTER ID SELECTION -->
                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 space-y-2">
                            <label class="block text-sm font-bold text-blue-900">
                                1. Haupt-Kontakt (Master-ID) auswählen:
                            </label>
                            <p class="text-xs text-blue-700">Dieser Eintrag behält seine ID. Alle Interaktionen, AI-Chats und E-Mails werden hierher übertragen.</p>
                            
                            <div class="grid grid-cols-1 sm:grid-cols-<?php echo min(count($active_cluster_contacts), 3); ?> gap-3 pt-2">
                                <?php 
                                $display_contacts = array_reverse($active_cluster_contacts);
                                foreach ($display_contacts as $k_idx => $c): 
                                ?>
                                    <label class="flex items-center gap-3 p-3 bg-white border border-blue-200 rounded-lg cursor-pointer hover:border-blue-500 shadow-sm">
                                        <input type="radio" name="master_id" value="<?php echo $c['id']; ?>" <?php echo ($k_idx === 0) ? 'checked' : ''; ?> class="h-4 w-4 text-blue-600 focus:ring-blue-500">
                                        <div class="text-xs">
                                            <strong class="text-gray-900 block font-bold">ID #<?php echo $c['id']; ?></strong>
                                            <span class="text-gray-500"><?php echo htmlspecialchars($c['contact_name']); ?></span>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <input type="hidden" name="duplicate_ids" value="<?php echo implode(',', $active_cluster_ids); ?>">

                        <!-- SECTION 1: MANUAL CONFLICT FIELDS -->
                        <div class="space-y-2">
                            <h3 class="text-sm font-bold text-gray-800">2. Kontakt- & Adressdaten zusammenführen:</h3>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                                <table class="w-full text-left border-collapse text-xs">
                                    <thead>
                                        <tr class="bg-gray-50 border-b font-bold text-gray-600 uppercase tracking-wider text-[11px]">
                                            <th class="p-3 border-r w-1/4">Feldname</th>
                                            <?php foreach ($display_contacts as $c): ?>
                                                <th class="p-3 border-r">ID #<?php echo $c['id']; ?></th>
                                            <?php endforeach; ?>
                                            <th class="p-3 w-1/3 bg-blue-50/50 text-blue-900 font-bold">Zusammengeführter Wert</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach ($manual_conflict_fields as $field_key => $field_label): ?>
                                            <?php 
                                            $distinct_vals = [];
                                            foreach ($display_contacts as $c) {
                                                $val = clean_field_val($c[$field_key] ?? '');
                                                if ($val !== '' && !in_array($val, $distinct_vals)) {
                                                    $distinct_vals[] = $val;
                                                }
                                            }
                                            $is_conflict = (count($distinct_vals) > 1);
                                            $has_single_val = (count($distinct_vals) === 1);
                                            ?>
                                            <tr class="hover:bg-gray-50/60 <?php echo $is_conflict ? 'bg-amber-50/40' : ''; ?>">
                                                <td class="p-3 border-r font-semibold text-gray-700">
                                                    <?php echo htmlspecialchars($field_label); ?>
                                                    <?php if ($is_conflict): ?>
                                                        <span class="block text-[10px] text-amber-700 font-bold uppercase mt-0.5">⚠️ Konflikt</span>
                                                    <?php endif; ?>
                                                </td>

                                                <?php foreach ($display_contacts as $c): ?>
                                                    <?php $val = clean_field_val($c[$field_key] ?? ''); ?>
                                                    <td class="p-3 border-r text-gray-600 break-words max-w-[180px]">
                                                        <?php if ($val !== ''): ?>
                                                            <span class="font-medium text-gray-900"><?php echo htmlspecialchars($val); ?></span>
                                                        <?php else: ?>
                                                            <span class="text-gray-300 italic">- Leer -</span>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endforeach; ?>

                                                <td class="p-3 bg-blue-50/30">
                                                    <?php if ($is_conflict): ?>
                                                        <div class="space-y-1.5">
                                                            <?php foreach ($distinct_vals as $v_idx => $val): ?>
                                                                <label class="flex items-center gap-2 cursor-pointer">
                                                                    <input type="radio" name="field_<?php echo $field_key; ?>" value="<?php echo htmlspecialchars($val); ?>" <?php echo ($v_idx === 0) ? 'checked' : ''; ?> class="text-blue-600 focus:ring-blue-500">
                                                                    <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($val); ?></span>
                                                                </label>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php elseif ($has_single_val): ?>
                                                        <div class="flex items-center gap-1.5 text-green-700 font-bold">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                            <span><?php echo htmlspecialchars($distinct_vals[0]); ?></span>
                                                            <input type="hidden" name="field_<?php echo $field_key; ?>" value="<?php echo htmlspecialchars($distinct_vals[0]); ?>">
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-gray-400 italic text-[11px]">- Leer -</span>
                                                        <input type="hidden" name="field_<?php echo $field_key; ?>" value="">
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- SECTION 2: AUTOMATIC FIELDS -->
                        <div class="space-y-2 pt-2">
                            <h3 class="text-sm font-bold text-gray-800">3. Automatisch übernommene Daten (Höchste ID hat Vorrang):</h3>
                            <div class="overflow-x-auto border border-gray-200 rounded-xl bg-gray-50/50">
                                <table class="w-full text-left border-collapse text-xs">
                                    <tbody class="divide-y divide-gray-200/60">
                                        <?php foreach ($auto_fields as $field_key => $field_label): ?>
                                            <?php 
                                            $auto_chosen_val = '';
                                            $source_id = null;
                                            foreach ($active_cluster_contacts as $c) {
                                                $v = clean_field_val($c[$field_key] ?? '');
                                                if ($v !== '') {
                                                    $auto_chosen_val = $v;
                                                    $source_id = $c['id'];
                                                    break;
                                                }
                                            }
                                            ?>
                                            <tr class="hover:bg-white transition-colors">
                                                <td class="p-2.5 px-4 font-semibold text-gray-600 w-1/3 border-r border-gray-200/60">
                                                    <?php echo htmlspecialchars($field_label); ?>
                                                </td>
                                                <td class="p-2.5 px-4 text-gray-800 font-medium">
                                                    <?php if ($field_key === 'notes'): ?>
                                                        <div class="flex items-center gap-4">
                                                            <label class="flex items-center gap-2 text-blue-800 font-bold cursor-pointer">
                                                                <input type="radio" name="notes_merge_option" value="combine" checked class="text-blue-600">
                                                                <span>Alle Notizen zusammenfügen (Empfohlen)</span>
                                                            </label>
                                                            <label class="flex items-center gap-2 text-gray-600 cursor-pointer">
                                                                <input type="radio" name="notes_merge_option" value="highest" class="text-blue-600">
                                                                <span>Nur Notiz von höchster ID #<?php echo $source_id ?: '-'; ?></span>
                                                            </label>
                                                        </div>
                                                        <input type="hidden" name="field_notes" value="<?php echo htmlspecialchars($auto_chosen_val); ?>">
                                                    <?php else: ?>
                                                        <?php if ($auto_chosen_val !== ''): ?>
                                                            <span class="text-gray-900"><?php echo htmlspecialchars($auto_chosen_val); ?></span>
                                                            <span class="text-[10px] text-gray-400 ml-2">(von ID #<?php echo $source_id; ?>)</span>
                                                        <?php else: ?>
                                                            <span class="text-gray-300 italic">- Leer -</span>
                                                        <?php endif; ?>
                                                        <input type="hidden" name="field_<?php echo $field_key; ?>" value="<?php echo htmlspecialchars($auto_chosen_val); ?>">
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- SUBMIT -->
                        <div class="flex items-center justify-end gap-4 pt-4 border-t border-gray-200">
                            <button type="submit" name="execute_merge" value="1" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg text-sm shadow-md transition-all flex items-center gap-2 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                </svg>
                                Diese Gruppe jetzt zusammenführen
                            </button>
                        </div>
                    </form>

                </div>

            </div>

        <?php endif; ?>

    </div>
</body>
</html>