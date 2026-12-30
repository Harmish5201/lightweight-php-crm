<?php
$filter_params = '';
if (is_array($filter) && !empty($filter)) {
    foreach ($filter as $f) {
        $filter_params .= '&filter[]=' . urlencode($f);
    }
}
?>

<aside class="w-96 bg-white border-r border-gray-200 flex flex-col shrink-0 h-full">
    <div class="p-4 border-b border-gray-200 flex items-center gap-2">
        <form method="GET" action="index.php" class="relative flex-1">
            <?php if (is_array($filter)): ?>
                <?php foreach ($filter as $f): ?>
                    <input type="hidden" name="filter[]" value="<?php echo htmlspecialchars($f); ?>">
                <?php endforeach; ?>
            <?php endif; ?>

            <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
            <input type="hidden" name="limit" value="<?php echo htmlspecialchars($limit); ?>">

            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Suchen..." class="w-full bg-gray-50 border border-gray-300 rounded-lg py-3 pl-4 pr-10 text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">

            <?php if ($search !== ''): ?>
                <a href="index.php?sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="absolute right-10 top-3.5 text-gray-400 hover:text-gray-600 text-sm">Leeren</a>
            <?php endif; ?>

            <button type="submit" class="absolute right-3 top-3.5 text-gray-400 hover:text-gray-600 transition-colors" title="Suchen">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </button>
        </form>

        <form method="POST" action="index.php" class="shrink-0">
            <button type="submit" name="create_contact_sidebar" class="bg-blue-600 hover:bg-blue-700 text-white p-3 rounded-lg flex items-center justify-center transition-colors shadow-sm" title="Neuen Kontakt hinzufügen">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
            </button>
        </form>
    </div>

    <div class="px-4 pt-4 pb-4 border-b border-gray-200 flex items-center gap-2">
        <div class="flex-1 relative flex items-center">
            <svg class="w-4 h-4 text-gray-500 absolute left-3 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18M6 10h12M9 16h6" />
            </svg>
            <select onchange="window.location.href = 'index.php?search=<?php echo urlencode($search); ?>&id=<?php echo urlencode($selected_id); ?>&limit=<?php echo urlencode($limit); ?>&sort=' + this.value + '<?php echo $filter_params; ?>'" class="w-full bg-white hover:bg-gray-50 transition-all border border-gray-200 rounded-lg pl-9 pr-8 py-2 font-semibold text-xs text-gray-700 shadow-sm appearance-none focus:outline-none cursor-pointer select-none">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Neueste zuerst</option>
                <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Älteste zuerst</option>
                <option value="random" <?php echo $sort === 'random' ? 'selected' : ''; ?>>Random</option>
                <option value="asc" <?php echo $sort === 'asc' ? 'selected' : ''; ?>>Aufsteigend</option>
                <option value="desc" <?php echo $sort === 'desc' ? 'selected' : ''; ?>>Absteigend</option>
            </select>
            <svg class="w-3.5 h-3.5 text-gray-500 absolute right-3 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </div>

        <div class="flex-1 relative flex items-center">
            <button type="button" onclick="document.getElementById('filter-checkbox-dropdown-panel').classList.toggle('hidden')" class="w-full bg-white hover:bg-gray-50 transition-all border border-gray-200 rounded-lg pl-9 pr-8 py-2 font-semibold text-xs text-gray-700 shadow-sm text-left relative flex items-center justify-between">
                <svg class="w-4 h-4 text-gray-500 absolute left-3 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-1.2 0-2.4 1.1-2.4 2.5v1.2L3.2 13a1 1 0 00-.2.6v5.8c0 .6.4 1.1 1 1.1h16c.6 0 1-.5 1-1.1V13.6c0-.2-.1-.4-.2-.6l-6.4-6.3V5.5c0-1.4-1.2-2.5-2.4-2.5z" />
                </svg>
                <span>
                    <?php
                    $active_filter_count = is_array($filter) ? count($filter) : 0;
                    echo $active_filter_count > 0 ? "Filter ($active_filter_count aktiv)" : "Alle Filter";
                    ?>
                </span>
                <svg class="w-3.5 h-3.5 text-gray-500 absolute right-3 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div id="filter-checkbox-dropdown-panel" class="hidden absolute top-full right-0 mt-1 w-[350px] bg-white border border-gray-200 rounded-lg shadow-xl z-50 p-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-4">
                        <div>
                            <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Status & Favoriten</h4>
                            <div class="space-y-1.5 text-xs text-gray-700">
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="favorites" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('favorites', $filter) ? 'checked' : ''; ?>>
                                    <span>Favoriten</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="non_favorites" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('non_favorites', $filter) ? 'checked' : ''; ?>>
                                    <span>Nicht Favoriten</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="contacted" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('contacted', $filter) ? 'checked' : ''; ?>>
                                    <span>kontaktiert</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="not_contacted" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('not_contacted', $filter) ? 'checked' : ''; ?>>
                                    <span>nicht kontaktiert</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="no_interest" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('no_interest', $filter) ? 'checked' : ''; ?>>
                                    <span>kein Interesse</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="blacklisted" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('blacklisted', $filter) ? 'checked' : ''; ?>>
                                    <span>Blacklist</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="non_blacklisted" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('non_blacklisted', $filter) ? 'checked' : ''; ?>>
                                    <span>Nicht Blacklist</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Aktivitäten</h4>
                            <div class="space-y-1.5 text-xs text-gray-700">
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="last_sent" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('last_sent', $filter) ? 'checked' : ''; ?>>
                                    <span>zuletzt gesendet</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="last_received" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('last_received', $filter) ? 'checked' : ''; ?>>
                                    <span>zuletzt empfangen</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Coach & Kunde</h4>
                            <div class="space-y-1.5 text-xs text-gray-700">
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="nlp_coach_1" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('nlp_coach_1', $filter) ? 'checked' : ''; ?>>
                                    <span>Coach</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="nlp_coach_0" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('nlp_coach_0', $filter) ? 'checked' : ''; ?>>
                                    <span>Kein Coach</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="customer_1" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('customer_1', $filter) ? 'checked' : ''; ?>>
                                    <span>Kunden</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="customer_0" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('customer_0', $filter) ? 'checked' : ''; ?>>
                                    <span>Kein Kunde</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">NLP Status</h4>
                            <div class="space-y-1.5 text-xs text-gray-700">
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="trainer" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('trainer', $filter) ? 'checked' : ''; ?>>
                                    <span>NLP Trainer</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="master" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('master', $filter) ? 'checked' : ''; ?>>
                                    <span>NLP Master</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="practitioner" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('practitioner', $filter) ? 'checked' : ''; ?>>
                                    <span>NLP Practitioner</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="master_trainer" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('master_trainer', $filter) ? 'checked' : ''; ?>>
                                    <span>Master Trainer</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="other" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('other', $filter) ? 'checked' : ''; ?>>
                                    <span>NLP Other</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <h4 class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Quelle</h4>
                            <div class="space-y-1.5 text-xs text-gray-700">
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="source_google" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('source_google', $filter) ? 'checked' : ''; ?>>
                                    <span>Google</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="source_xing" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('source_xing', $filter) ? 'checked' : ''; ?>>
                                    <span>Xing</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="source_linkedin" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('source_linkedin', $filter) ? 'checked' : ''; ?>>
                                    <span>LinkedIn</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="source_dvnlp" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('source_dvnlp', $filter) ? 'checked' : ''; ?>>
                                    <span>DVNLP</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="source_in" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('source_in', $filter) ? 'checked' : ''; ?>>
                                    <span>IN</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="source_direct" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('source_direct', $filter) ? 'checked' : ''; ?>>
                                    <span>Direkt</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer hover:text-blue-600">
                                    <input type="checkbox" value="source_other" class="filter-checkbox h-3.5 w-3.5 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo is_array($filter) && in_array('source_other', $filter) ? 'checked' : ''; ?>>
                                    <span>Other</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="col-span-2 flex gap-2 pt-3 border-t border-gray-100">
                        <button type="button" onclick="applyFilters()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 rounded text-xs transition-colors shadow-sm text-center">Anwenden</button>
                        <button type="button" onclick="resetFilters()" class="flex-1 text-gray-500 hover:text-gray-800 font-semibold py-2 rounded hover:bg-gray-100 text-xs text-center border border-gray-200">Zurücksetzen</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('filter-checkbox-dropdown-panel');
            const toggleButton = dropdown.previousElementSibling;
            if (!dropdown.contains(event.target) && !toggleButton.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        });

        function applyFilters() {
            const checkedFilters = Array.from(document.querySelectorAll('.filter-checkbox:checked')).map(el => el.value);
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.delete('filter[]');
            checkedFilters.forEach(f => {
                urlParams.append('filter[]', f);
            });
            window.location.href = 'index.php?' + urlParams.toString();
        }

        function resetFilters() {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.delete('filter[]');
            window.location.href = 'index.php?' + urlParams.toString();
        }
    </script>

    <div id="sidebar-contacts-list" class="flex-1 overflow-y-auto flex flex-col justify-between">
        <div>
            <?php if (empty($contacts)): ?>
                <p class="p-6 text-gray-500 text-center text-lg">Keine Kontakte gefunden.</p>
            <?php else: ?>
                <div>
                    <?php foreach ($contacts as $contact): ?>
                        <?php $isActive = ($selected_id === (int)$contact['id']); ?>
                        <div class="group flex items-center justify-between transition-all hover:bg-gray-50 border-l-4 border-b border-gray-100 <?php echo $isActive ? 'bg-blue-50 border-l-blue-600' : 'border-l-transparent'; ?>">
                            <a href="index.php?id=<?php echo $contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="flex-1 p-4 pr-2">
                                <div class="font-bold text-gray-900 text-lg"><?php echo htmlspecialchars($contact['contact_name']); ?></div>
                                <?php if (!empty($contact['institute_name'])): ?>
                                    <div class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($contact['institute_name']); ?></div>
                                <?php endif; ?>
                            </a>

                            <div class="p-4 pl-2 flex items-center justify-center shrink-0 <?php echo (isset($contact['is_favorite']) && $contact['is_favorite'] == 1) ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 transition-opacity duration-150'; ?>">
                                <form method="POST" action="index.php?id=<?php echo $selected_id ? $selected_id : ''; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" class="inline">
                                    <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                    <input type="hidden" name="toggle_favorite" value="1">
                                    <button type="submit" class="focus:outline-none focus:ring-0 text-gray-300 hover:text-yellow-500 transition-colors" title="Favorit umschalten">
                                        <?php if (isset($contact['is_favorite']) && $contact['is_favorite'] == 1): ?>
                                            <svg class="w-6 h-6 text-yellow-500 fill-current" viewBox="0 0 24 24">
                                                <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                            </svg>
                                        <?php else: ?>
                                            <svg class="w-6 h-6 text-gray-300 hover:text-yellow-400 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.907c.961 0 1.36 1.25.588 1.81l-3.974 2.89a1 1 0 00-.364 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.89a1 1 0 00-1.176 0l-3.976 2.89c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.364-1.118L2.98 10.1c-.773-.56-.375-1.81.587-1.81h4.907a1 1 0 00.95-.69l1.519-4.674z" />
                                            </svg>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($limit !== 'all' && $total_contacts_count > (int)$limit): ?>
            <div class="p-4 bg-gray-50 border-t border-gray-100 flex gap-2">
                <?php $next_limit = (int)$limit + 100; ?>
                <a href="index.php?id=<?php echo $selected_id; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo $next_limit; ?><?php echo $filter_params; ?>" class="flex-1 text-center py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-all">Mehr laden</a>
                <a href="index.php?id=<?php echo $selected_id; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=all<?php echo $filter_params; ?>" class="flex-1 text-center py-2.5 bg-gray-800 hover:bg-gray-900 text-white font-semibold text-xs rounded-lg shadow-sm transition-all">Alle laden</a>
            </div>
        <?php endif; ?>
    </div>
</aside>