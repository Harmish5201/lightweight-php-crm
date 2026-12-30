<?php
$filter_params = '';
if (isset($filter) && is_array($filter) && !empty($filter)) {
    foreach ($filter as $f) {
        $filter_params .= '&filter[]=' . urlencode($f);
    }
}
?>

<?php if (!empty($save_success_msg)): ?>
<div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 text-green-700 font-medium rounded-r-lg">
    <?php echo htmlspecialchars($save_success_msg); ?>
</div>
<?php endif; ?>
<?php if (!empty($save_error_msg)): ?>
<div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 text-red-700 font-medium rounded-r-lg">
    <?php echo htmlspecialchars($save_error_msg); ?>
</div>
<?php endif; ?>

<!-- ========================================================================= -->
<!-- 1. NORMAL DISPLAY VIEW -->
<!-- ========================================================================= -->
<div id="contact-display-view">
    <div class="flex flex-col md:flex-row justify-between items-start border-b border-gray-100 pb-6 gap-6">
        <div>
            <h2 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($selected_contact['contact_name']); ?></h2>
            <?php if (!empty($selected_contact['institute_name'])): ?>
                <p class="text-lg text-gray-500 mt-1 font-semibold"><?php echo htmlspecialchars($selected_contact['institute_name']); ?></p>
            <?php endif; ?>

            <div class="space-y-1.5 text-sm text-gray-600 mt-4">
                <?php if (!empty($selected_contact['website'])): ?>
                    <p>
                        <a href="<?php echo htmlspecialchars((strpos($selected_contact['website'], 'http') === 0) ? $selected_contact['website'] : 'https://' . $selected_contact['website']); ?>" target="_blank" class="text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($selected_contact['website']); ?>
                        </a>
                    </p>
                <?php endif; ?>
                <?php if (!empty($selected_contact['email'])): ?>
                    <p>
                        <a href="mailto:<?php echo htmlspecialchars($selected_contact['email']); ?>" class="text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($selected_contact['email']); ?>
                        </a>
                    </p>
                <?php endif; ?>
                <?php if (!empty($selected_contact['phone'])): ?>
                    <p>
                        Telefon: <a href="tel:<?php echo htmlspecialchars($selected_contact['phone']); ?>" class="text-blue-600 hover:underline">
                            <?php echo htmlspecialchars($selected_contact['phone']); ?>
                        </a>
                    </p>
                <?php endif; ?>
                <?php
                $socials = [];
                if (!empty($selected_contact['linkedin'])) {
                    $socials[] = '<a href="' . htmlspecialchars((strpos($selected_contact['linkedin'], 'http') === 0) ? $selected_contact['linkedin'] : 'https://' . $selected_contact['linkedin']) . '" target="_blank" class="text-blue-600 hover:underline">LinkedIn</a>';
                }
                if (!empty($selected_contact['xing'])) {
                    $socials[] = '<a href="' . htmlspecialchars((strpos($selected_contact['xing'], 'http') === 0) ? $selected_contact['xing'] : 'https://' . $selected_contact['xing']) . '" target="_blank" class="text-blue-600 hover:underline">Xing</a>';
                }
                if (!empty($selected_contact['instagram'])) {
                    $socials[] = '<a href="' . htmlspecialchars((strpos($selected_contact['instagram'], 'http') === 0) ? $selected_contact['instagram'] : 'https://' . $selected_contact['instagram']) . '" target="_blank" class="text-blue-600 hover:underline">Instagram</a>';
                }
                if (!empty($socials)) {
                    echo '<p>' . implode(' | ', $socials) . '</p>';
                }
                ?>
                <?php
                $address_parts = array_filter([
                    $selected_contact['street_address'] ?? null,
                    $selected_contact['zip_code'] ?? null,
                    $selected_contact['city'] ?? null,
                    $selected_contact['country'] ?? null,
                ]);
                if (!empty($address_parts)): ?>
                    <p>Adresse: <?php echo htmlspecialchars(implode(', ', $address_parts)); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex items-center gap-4 flex-wrap">
            <form method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="inline-block">
                <input type="hidden" name="contact_id" value="<?php echo $selected_contact['id']; ?>">
                <input type="hidden" name="toggle_favorite" value="1">
                <button type="submit" class="focus:outline-none" title="Umschalten Favorit">
                    <?php if (isset($selected_contact['is_favorite']) && $selected_contact['is_favorite'] == 1): ?>
                        <svg class="w-8 h-8 text-yellow-500 fill-current hover:scale-110 transition-transform cursor-pointer" viewBox="0 0 24 24">
                            <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                        </svg>
                    <?php else: ?>
                        <svg class="w-8 h-8 text-gray-400 hover:text-yellow-500 hover:scale-110 transition-all cursor-pointer"
                             fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.83 5.73L21 9.64l-4.5 4.38L17.57 21 12 17.27 6.43 21 7.5 14.02 3 9.64l6.17-.91L12 3z" />
                        </svg>
                    <?php endif; ?>
                </button>
            </form>

            <!-- EDIT BUTTON -> TOGGLES INLINE EDIT MODE -->
            <button type="button" onclick="enableContactEdit()" class="focus:outline-none" title="Kontakt bearbeiten">
                <svg class="w-7 h-7 text-gray-400 hover:text-blue-600 hover:scale-110 transition-all cursor-pointer" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3" />
                    <line x1="6" y1="9" x2="12" y2="9" />
                    <line x1="6" y1="13" x2="10" y2="13" />
                    <line x1="6" y1="17" x2="11" y2="17" />
                    <path d="M18.5 2.5a2.121 2.121 0 1 1 3 3L14 13l-3 1 1-3 6.5-6.5z" />
                </svg>
            </button>

            <form method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" onsubmit="return confirm('Möchten Sie diesen Kontakt und alle verknüpften Interaktionen wirklich löschen?');" class="inline-block">
                <input type="hidden" name="contact_id" value="<?php echo $selected_contact['id']; ?>">
                <button type="submit" name="delete_kontakt" class="focus:outline-none" title="Kontakt löschen">
                    <svg class="w-7 h-7 text-gray-400 hover:text-red-600 hover:scale-110 transition-all cursor-pointer" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 7V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v3" />
                        <rect x="4" y="7" width="16" height="2" rx="0.5" />
                        <path d="M6 9l1.5 11a2 2 0 0 0 2 2h5a2 2 0 0 0 2-2-1.8L18 9" />
                        <line x1="10" y1="12" x2="10" y2="18" />
                        <line x1="14" y1="12" x2="14" y2="18" />
                    </svg>
                </button>
            </form>

            <form method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="inline-block">
                <input type="hidden" name="update_blacklist_contact_id" value="<?php echo $selected_contact['id']; ?>">
                <?php
                $is_blacklisted = !empty($selected_contact['is_blacklist']) && (int)$selected_contact['is_blacklist'] === 1;
                $blacklist_badge_class = $is_blacklisted ? "bg-gray-800 text-white border-gray-800" : "bg-white text-gray-700 border-gray-300";
                ?>
                <select name="is_blacklist" onchange="this.form.submit()" class="px-4 py-2 border <?php echo $blacklist_badge_class; ?> rounded-full font-bold text-xs uppercase tracking-wider appearance-none focus:outline-none cursor-pointer text-center hover:opacity-95 transition-opacity">
                    <option value="0" <?php echo !$is_blacklisted ? 'selected' : ''; ?> class="bg-white text-gray-800">Nicht Blacklist</option>
                    <option value="1" <?php echo $is_blacklisted ? 'selected' : ''; ?> class="bg-gray-800 text-white">Blacklist</option>
                </select>
            </form>

            <form method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="inline-block">
                <input type="hidden" name="update_status_contact_id" value="<?php echo $selected_contact['id']; ?>">
                <?php
                $current_status = !empty($selected_contact['contact_status']) ? strtolower($selected_contact['contact_status']) : 'entdeckt';
                if ($current_status === 'entdekt') {
                    $current_status = 'entdeckt';
                }
                $badge_class = "bg-yellow-100 text-yellow-800 border-yellow-200";
                if ($current_status === 'kontaktiert') {
                    $badge_class = "bg-green-100 text-green-800 border-green-200";
                } elseif ($current_status === 'kein interesse') {
                    $badge_class = "bg-red-100 text-red-800 border-red-200";
                }
                ?>
                <select name="new_contact_status" onchange="this.form.submit()" class="px-4 py-2 border <?php echo $badge_class; ?> rounded-full font-bold text-xs uppercase tracking-wider appearance-none focus:outline-none cursor-pointer text-center hover:opacity-95 transition-opacity">
                    <option value="Entdeckt" <?php echo $current_status === 'entdeckt' ? 'selected' : ''; ?>>Entdeckt</option>
                    <option value="Kontaktiert" <?php echo $current_status === 'kontaktiert' ? 'selected' : ''; ?>>Kontaktiert</option>
                    <option value="Kein Interesse" <?php echo $current_status === 'kein interesse' ? 'selected' : ''; ?>>Kein Interesse</option>
                </select>
            </form>
        </div>
    </div>

    <div class="border-b border-gray-100 py-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Allgemeine Informationen</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-y-4 gap-x-6">
            <div class="flex flex-col">
                <span class="font-bold text-gray-800 text-sm">Vorname</span>
                <span class="text-gray-600 text-sm mt-0.5">
                    <?php echo !empty($selected_contact['first_name']) ? htmlspecialchars($selected_contact['first_name']) : '<span class="text-gray-400 italic">Nicht angegeben</span>'; ?>
                </span>
            </div>

            <div class="flex flex-col">
                <span class="font-bold text-gray-800 text-sm">Nachname</span>
                <span class="text-gray-600 text-sm mt-0.5">
                    <?php echo !empty($selected_contact['last_name']) ? htmlspecialchars($selected_contact['last_name']) : '<span class="text-gray-400 italic">Nicht angegeben</span>'; ?>
                </span>
            </div>

            <div class="flex flex-col">
                <span class="font-bold text-gray-800 text-sm">Geschlecht</span>
                <span class="text-gray-600 text-sm mt-0.5">
                    <?php
                    $gender = !empty($selected_contact['gender']) ? strtolower(trim($selected_contact['gender'])) : '';
                    if ($gender === 'male' || $gender === 'männlich') {
                        echo 'Männlich';
                    } elseif ($gender === 'female' || $gender === 'weiblich') {
                        echo 'Weiblich';
                    } elseif ($gender === 'other' || $gender === 'divers') {
                        echo 'Divers';
                    } elseif (!empty($gender)) {
                        echo htmlspecialchars($selected_contact['gender']);
                    } else {
                        echo '<span class="text-gray-400 italic">Nicht angegeben</span>';
                    }
                    ?>
                </span>
            </div>

            <div class="flex flex-col">
                <span class="font-bold text-gray-800 text-sm">NLP Status</span>
                <span class="text-gray-600 text-sm mt-0.5">
                    <?php echo !empty($selected_contact['nlp_status']) ? htmlspecialchars($selected_contact['nlp_status']) : '<span class="text-gray-400 italic">Nicht angegeben</span>'; ?>
                </span>
            </div>

            <div class="flex flex-col">
                <span class="font-bold text-gray-800 text-sm">NLP Coach</span>
                <span class="text-gray-600 text-sm mt-0.5">
                    <?php
                    if (isset($selected_contact['nlp_coach'])) {
                        echo ((int) $selected_contact['nlp_coach'] === 1) ? 'Ja' : 'Nein';
                    } else {
                        echo '<span class="text-gray-400 italic">Nicht angegeben</span>';
                    }
                    ?>
                </span>
            </div>

            <div class="flex flex-col">
                <span class="font-bold text-gray-800 text-sm">Bestehender Kunde</span>
                <span class="text-gray-600 text-sm mt-0.5">
                    <?php
                    if (isset($selected_contact['is_customer'])) {
                        echo ((int) $selected_contact['is_customer'] === 1) ? 'Ja' : 'Nein';
                    } else {
                        echo '<span class="text-gray-400 italic">Nicht angegeben</span>';
                    }
                    ?>
                </span>
            </div>
        </div>
    </div>

    <div class="border-b border-gray-100 py-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Allgemeine Notizen / Profilinfos</h3>
        <div id="notes-view-mode" class="space-y-4">
            <div class="text-lg text-gray-800 whitespace-pre-wrap leading-relaxed text-left">
                <?php if (!empty($selected_contact['notes'])): ?>
                    <?php echo htmlspecialchars(trim($selected_contact['notes'])); ?>
                <?php else: ?>
                    <span class="text-gray-400 italic">Notizen noch nicht erstellt.</span>
                <?php endif; ?>
            </div>
            <button type="button" onclick="enableNotesEdit()" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg text-sm transition-colors">Bearbeiten</button>
        </div>

        <div id="notes-edit-mode" class="hidden">
            <form method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="space-y-4">
                <input type="hidden" name="contact_id" value="<?php echo $selected_contact['id']; ?>">
                <textarea name="notes" rows="10" placeholder="Erfassen Sie allgemeine Profilinformationen hier..." class="w-full border border-gray-300 rounded-lg p-3 text-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($selected_contact['notes'] ?? ''); ?></textarea>
                <div class="flex gap-2">
                    <button type="submit" name="save_notes" class="bg-gray-800 hover:bg-gray-900 text-white font-bold py-2.5 px-5 rounded-lg text-sm transition-colors">Speichern</button>
                    <button type="button" onclick="disableNotesEdit()" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2.5 px-5 rounded-lg text-sm transition-colors">Abbrechen</button>
                </div>
            </form>
        </div>
    </div>

    <div class="border-b border-gray-100 py-6 space-y-4">
        <h3 class="text-xl font-bold text-gray-800">Vorherige Nachrichten</h3>
        <?php if (empty($interactions)): ?>
            <p class="text-gray-400 text-lg">Noch keine Nachrichten aufgezeichnet.</p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($interactions as $inter): ?>
                    <?php $isSent = ($inter['sent'] == 1); ?>
                    <div class="border border-gray-200 rounded-lg p-4 <?php echo $isSent ? 'bg-blue-50 border-blue-100' : 'bg-green-50 border-green-100'; ?>">
                        <div class="flex justify-between items-center mb-2">
                            <div class="flex items-center gap-2">
                                <?php if ($isSent): ?>
                                    <span class="px-2.5 py-1 bg-blue-100 text-blue-800 rounded-md font-bold text-xs uppercase">Gesendet</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 bg-green-100 text-green-800 rounded-md font-bold text-xs uppercase">Empfangen</span>
                                <?php endif; ?>
                                <?php if (!empty($inter['channel'])): ?>
                                    <span class="px-2.5 py-1 bg-gray-100 text-gray-700 rounded-md font-bold text-xs uppercase"><?php echo htmlspecialchars($inter['channel']); ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="text-sm text-gray-500 font-medium">
                                <?php echo date('d.m.Y - H:i', strtotime($inter['created_at'])); ?> Uhr
                            </span>
                        </div>
                        <?php
                        $raw_msg = $inter['nachricht'] ?? '';
                        $allowed_tags = '<b><strong><i><em><u><s><p><br><hr><ul><ol><li><a><span>';
                        if (strpos($raw_msg, "Inhalt:\n") !== false) {
                            list($header_part, $body_part) = explode("Inhalt:\n", $raw_msg, 2);
                        ?>
                            <div class="text-gray-600 text-sm whitespace-pre-line leading-relaxed mb-3"><?php echo htmlspecialchars(trim($header_part)); ?></div>
                            <div class="border-t border-gray-200/60 pt-3">
                                <span class="text-xs font-bold uppercase text-gray-500 tracking-wider block mb-2">Inhalt:</span>
                                <div class="text-gray-800 text-base leading-relaxed space-y-2 font-sans">
                                    <?php
                                    $clean_body = strip_tags($body_part, $allowed_tags);
                                    echo (strpos($clean_body, '<p>') === false && strpos($clean_body, '<br') === false) ? nl2br($clean_body) : $clean_body;
                                    ?>
                                </div>
                            </div>
                        <?php } else { ?>
                            <div class="text-gray-800 text-base whitespace-pre-line leading-relaxed"><?php echo htmlspecialchars($raw_msg); ?></div>
                        <?php } ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    $show_email_on_load = isset($_POST['send_email']) && !empty($save_error_msg);
    $last_channel = '';
    if (!empty($interactions)) {
        $last_inter = $interactions[count($interactions) - 1];
        $last_channel = $last_inter['channel'] ?? '';
    }
    $preselected_channel = '';
    $current_contact_status = !empty($selected_contact['contact_status']) ? strtolower($selected_contact['contact_status']) : 'entdeckt';
    if ($current_contact_status === 'kontaktiert' && !empty($last_channel)) {
        $preselected_channel = $last_channel;
    }
    ?>

    <div id="log-interaction-section" class="bg-gray-50 rounded-xl p-6 border border-gray-200 mt-6 <?php echo $show_email_on_load ? 'hidden' : ''; ?>">
        <h3 class="text-xl font-bold text-gray-800 mb-4">Interaktion hinzufügen</h3>
        <form method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="space-y-4">
            <input type="hidden" name="contact_id" value="<?php echo $selected_contact['id']; ?>">
            <div>
                <textarea name="nachricht" rows="4" placeholder="Schreiben Sie hier die Nachricht..." required class="w-full border border-gray-300 rounded-lg p-3 text-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            <div class="flex flex-col md:flex-row gap-6 items-start md:items-center">
                <div class="flex items-center gap-6">
                    <span class="text-base font-semibold text-gray-600 self-center">Richtung:</span>
                    <label class="flex items-center gap-2 cursor-pointer bg-white border border-gray-300 rounded-lg px-4 py-2 hover:bg-gray-50">
                        <input type="radio" name="sent" value="1" checked class="h-5 w-5 text-blue-600 focus:ring-blue-500">
                        <span class="text-gray-800 font-medium">Ich habe gesendet (Ausgehend)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer bg-white border border-gray-300 rounded-lg px-4 py-2 hover:bg-gray-50">
                        <input type="radio" name="sent" value="0" class="h-5 w-5 text-green-600 focus:ring-green-500">
                        <span class="text-gray-800 font-medium">Ich habe empfangen (Eingehend)</span>
                    </label>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-base font-semibold text-gray-600 self-center">Kanal:</span>
                    <select name="channel" class="border border-gray-300 rounded-lg p-2 bg-white text-gray-800 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" <?php echo empty($preselected_channel) ? 'selected' : ''; ?>>Kanal</option>
                        <option value="LinkedIn" <?php echo $preselected_channel === 'LinkedIn' ? 'selected' : ''; ?>>LinkedIn</option>
                        <option value="Xing" <?php echo $preselected_channel === 'Xing' ? 'selected' : ''; ?>>Xing</option>
                        <option value="Instagram" <?php echo $preselected_channel === 'Instagram' ? 'selected' : ''; ?>>Instagram</option>
                        <option value="Email" <?php echo $preselected_channel === 'Email' ? 'selected' : ''; ?>>Email</option>
                        <option value="Telefon" <?php echo $preselected_channel === 'Telefon' ? 'selected' : ''; ?>>Telefon</option>
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap gap-4 pt-2">
                <button type="submit" name="add_interaction" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg text-lg transition-colors">
                    Nachricht speichern
                </button>
                <button type="button" onclick="toggleEmailMode(true)" class="bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg text-lg transition-colors flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    E-Mail senden
                </button>
            </div>
        </form>
    </div>

    <div id="email-section" class="<?php echo $show_email_on_load ? '' : 'hidden'; ?>">
        <?php include 'components/email.php'; ?>
    </div>
</div>


<!-- ========================================================================= -->
<!-- 2. INLINE EDIT VIEW (NO POPUP - SIDE-BY-SIDE WITH AI CHAT) -->
<!-- ========================================================================= -->
<div id="contact-edit-view" class="hidden space-y-6">
    <div class="flex justify-between items-center border-b border-gray-200 pb-4">
        <div>
            <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Bearbeitungsmodus</span>
            <h2 class="text-2xl font-bold text-gray-900">Kontakt bearbeiten: <?php echo htmlspecialchars($selected_contact['contact_name']); ?></h2>
        </div>
        <button type="button" onclick="disableContactEdit()" class="text-sm bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-2 px-4 rounded-lg transition-colors">
            ✕ Abbrechen
        </button>
    </div>

    <form method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="space-y-6">
        <input type="hidden" name="contact_id" value="<?php echo $selected_contact['id']; ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Name Institut</label>
                <input type="text" name="institute_name" value="<?php echo htmlspecialchars($selected_contact['institute_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Name (Kontaktperson) *</label>
                <input type="text" name="contact_name" value="<?php echo htmlspecialchars($selected_contact['contact_name']); ?>" required class="w-full border border-blue-300 rounded-lg p-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Vorname</label>
                <input type="text" name="first_name" value="<?php echo htmlspecialchars($selected_contact['first_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nachname</label>
                <input type="text" name="last_name" value="<?php echo htmlspecialchars($selected_contact['last_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">E-Mail</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($selected_contact['email'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Webseite</label>
                <input type="text" name="website" value="<?php echo htmlspecialchars($selected_contact['website'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Telefon</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($selected_contact['phone'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">LinkedIn</label>
                <input type="text" name="linkedin" value="<?php echo htmlspecialchars($selected_contact['linkedin'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Xing</label>
                <input type="text" name="xing" value="<?php echo htmlspecialchars($selected_contact['xing'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Instagram</label>
                <input type="text" name="instagram" value="<?php echo htmlspecialchars($selected_contact['instagram'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Sprache</label>
                <input type="text" name="language" value="<?php echo htmlspecialchars($selected_contact['language'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Quelle</label>
                <input type="text" name="lead_source" value="<?php echo htmlspecialchars($selected_contact['lead_source'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-700 mb-1">Straße & Nr.</label>
                <input type="text" name="street_address" value="<?php echo htmlspecialchars($selected_contact['street_address'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Geschlecht</label>
                <select name="gender" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="" <?php echo empty($selected_contact['gender']) ? 'selected' : ''; ?>>-- Auswählen --</option>
                    <option value="Männlich" <?php echo (isset($selected_contact['gender']) && ($selected_contact['gender'] === 'Männlich' || $selected_contact['gender'] === 'male')) ? 'selected' : ''; ?>>Männlich</option>
                    <option value="Weiblich" <?php echo (isset($selected_contact['gender']) && ($selected_contact['gender'] === 'Weiblich' || $selected_contact['gender'] === 'female')) ? 'selected' : ''; ?>>Weiblich</option>
                    <option value="Divers" <?php echo (isset($selected_contact['gender']) && ($selected_contact['gender'] === 'Divers' || $selected_contact['gender'] === 'other')) ? 'selected' : ''; ?>>Divers</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">PLZ</label>
                <input type="text" name="zip_code" value="<?php echo htmlspecialchars($selected_contact['zip_code'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Stadt</label>
                <input type="text" name="city" value="<?php echo htmlspecialchars($selected_contact['city'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Land</label>
                <input type="text" name="country" value="<?php echo htmlspecialchars($selected_contact['country'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">NLP Status</label>
                <select name="nlp_status" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="" <?php echo empty($selected_contact['nlp_status']) ? 'selected' : ''; ?>>-- Auswählen --</option>
                    <option value="Trainer" <?php echo (isset($selected_contact['nlp_status']) && $selected_contact['nlp_status'] === 'Trainer') ? 'selected' : ''; ?>>Trainer</option>
                    <option value="Master" <?php echo (isset($selected_contact['nlp_status']) && $selected_contact['nlp_status'] === 'Master') ? 'selected' : ''; ?>>Master</option>
                    <option value="Practitioner" <?php echo (isset($selected_contact['nlp_status']) && $selected_contact['nlp_status'] === 'Practitioner') ? 'selected' : ''; ?>>Practitioner</option>
                    <option value="Master Trainers" <?php echo (isset($selected_contact['nlp_status']) && in_array($selected_contact['nlp_status'], ['Master Trainers', 'Master & Trainer'])) ? 'selected' : ''; ?>>Master Trainers</option>
                    <option value="Other" <?php echo (isset($selected_contact['nlp_status']) && ($selected_contact['nlp_status'] === 'Other' || strtolower($selected_contact['nlp_status']) === 'other')) ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">NLP Coach</label>
                <select name="nlp_coach" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="0" <?php echo (isset($selected_contact['nlp_coach']) && (int) $selected_contact['nlp_coach'] === 0) ? 'selected' : ''; ?>>Nein</option>
                    <option value="1" <?php echo (isset($selected_contact['nlp_coach']) && (int) $selected_contact['nlp_coach'] === 1) ? 'selected' : ''; ?>>Ja</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Bestehender Kunde</label>
                <select name="is_customer" class="w-full border border-gray-300 rounded-lg p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    <option value="0" <?php echo (isset($selected_contact['is_customer']) && (int) $selected_contact['is_customer'] === 0) ? 'selected' : ''; ?>>Nein</option>
                    <option value="1" <?php echo (isset($selected_contact['is_customer']) && (int) $selected_contact['is_customer'] === 1) ? 'selected' : ''; ?>>Ja</option>
                </select>
            </div>
        </div>

        <div class="flex gap-3 pt-4 border-t border-gray-200">
            <button type="submit" name="save_kontakt_main" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg text-sm transition-colors shadow-md flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>Änderungen speichern</span>
            </button>
            <button type="button" onclick="disableContactEdit()" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-3 px-6 rounded-lg text-sm transition-colors">
                Abbrechen
            </button>
        </div>
    </form>
</div>