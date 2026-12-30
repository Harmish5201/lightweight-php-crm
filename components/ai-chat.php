<?php
if (!function_exists('call_gemini_api')) {
    function call_gemini_api($contents)
    {
        $api_key = defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '';
        if (empty($api_key)) {
            throw new Exception("Fehler: Der Google AI Studio API-Key (GEMINI_API_KEY) ist nicht in crm-app-passwords.php oder config.php definiert.");
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-lite-latest:generateContent?key=" . $api_key;

        $payload = [
            'contents' => $contents,
            'tools'    => [
                ['googleSearch' => (object) []],
            ],
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error_msg = curl_error($ch);
            curl_close($ch);
            throw new Exception("Verbindungsfehler zur Gemini-API: " . $error_msg);
        }

        curl_close($ch);

        if ($http_code !== 200) {
            $err_data = json_decode($response, true);
            $err_msg = isset($err_data['error']['message']) ? $err_data['error']['message'] : 'Unbekannter API-Fehler';
            throw new Exception("Gemini API-Fehler (HTTP $http_code): " . $err_msg);
        }

        $data = json_decode($response, true);
        $ai_text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

        if (empty($ai_text)) {
            throw new Exception("Fehler: Leere Antwort von der Gemini-API erhalten.");
        }

        return $ai_text;
    }
}

if (!function_exists('format_ai_message')) {
    function format_ai_message($text)
    {
        $text = htmlspecialchars($text);
        $text = preg_replace('/^###\s+(.*?)$/m', '<h3 class="text-xs font-bold text-gray-900 mt-4 mb-2 border-b border-gray-200 pb-1 uppercase tracking-wider">$1</h3>', $text);
        $text = preg_replace('/^##\s+(.*?)$/m', '<h2 class="text-sm font-bold text-gray-900 mt-4 mb-2">$1</h2>', $text);
        $text = preg_replace('/\*\*(.*?)\*\*/', '<strong class="text-gray-900 font-bold">$1</strong>', $text);

        $lines = explode("\n", $text);
        $in_list = false;
        $processed_lines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (preg_match('/^[\*\-]\s+(.*?)$/', $trimmed, $matches)) {
                $item_content = $matches[1];
                if (!$in_list) {
                    $processed_lines[] = '<ul class="space-y-1.5 my-2">';
                    $in_list = true;
                }
                $processed_lines[] = '<li class="text-xs text-gray-700 leading-relaxed pl-1">' . $item_content . '</li>';
            } else {
                if ($in_list) {
                    $processed_lines[] = '</ul>';
                    $in_list = false;
                }
                $processed_lines[] = $line;
            }
        }

        if ($in_list) {
            $processed_lines[] = '</ul>';
        }

        $text = implode("\n", $processed_lines);
        $text = nl2br($text);
        $text = preg_replace('/<br\s*\/?>\s*<\/li>/', '</li>', $text);
        $text = preg_replace('/<li>\s*<br\s*\/?>/', '<li>', $text);
        $text = preg_replace('/<br\s*\/?>\s*<ul/', '<ul', $text);
        $text = preg_replace('/<\/ul>\s*<br\s*\/?>/', '</ul>', $text);
        $text = preg_replace('/<br\s*\/?>\s*<h3/', '<h3', $text);
        $text = preg_replace('/<\/h3>\s*<br\s*\/?>/', '</h3>', $text);
        $text = preg_replace('/<br\s*\/?>\s*<h2/', '<h2', $text);
        $text = preg_replace('/<\/h2>\s*<br\s*\/?>/', '</h2>', $text);
        $text = preg_replace('/<\/li>\s*<br\s*\/?>\s*<li>/', '</li><li>', $text);

        return $text;
    }
}

if (basename($_SERVER['SCRIPT_FILENAME']) === 'ai-chat.php') {
    require_once dirname(__DIR__) . '/config.php';

    if (!defined('GEMINI_API_KEY')) {
        define('GEMINI_API_KEY', 'INVALID_KEY');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $kontakt_id = (int) ($_POST['kontakt_id'] ?? 0);

        header('Content-Type: application/json');

        if ($kontakt_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Ungültige Kontakt-ID.']);
            exit();
        }

        try {
            if ($action === 'start_chat') {
                $stmt = $pdo->prepare("SELECT * FROM kontakte WHERE id = :id");
                $stmt->execute(['id' => $kontakt_id]);
                $contact = $stmt->fetch();

                if (!$contact) {
                    throw new Exception("Kontakt nicht gefunden.");
                }

                $address_parts = array_filter([$contact['street_address'] ?? null, $contact['zip_code'] ?? null, $contact['city'] ?? null, $contact['country'] ?? null]);
                $address_text = !empty($address_parts) ? implode(', ', $address_parts) : 'Nicht angegeben';

                $company_name = defined('COMPANY_NAME') ? COMPANY_NAME : 'Your Company';
                $system_prompt = "Sie sind der persönliche CRM-Assistent von " . $company_name . ".\n\n" .
                    "Hier ist das aktuelle Profil des ausgewählten CRM-Kontakts aus der Datenbank:\n" .
                    "- Name Institut: " . ($contact['institute_name'] ?? 'Nicht angegeben') . "\n" .
                    "- Name (Kontaktperson): " . ($contact['contact_name'] ?? 'Nicht angegeben') . "\n" .
                    "- Vorname: " . ($contact['first_name'] ?? 'Nicht angegeben') . "\n" .
                    "- Nachname: " . ($contact['last_name'] ?? 'Nicht angegeben') . "\n" .
                    "- E-Mail: " . ($contact['email'] ?? 'Nicht angegeben') . "\n" .
                    "- Webseite: " . ($contact['website'] ?? 'Nicht angegeben') . "\n" .
                    "- Telefon: " . ($contact['phone'] ?? 'Nicht angegeben') . "\n" .
                    "- LinkedIn: " . ($contact['linkedin'] ?? 'Nicht angegeben') . "\n" .
                    "- Xing: " . ($contact['xing'] ?? 'Nicht angegeben') . "\n" .
                    "- Instagram: " . ($contact['instagram'] ?? 'Nicht angegeben') . "\n" .
                    "- Sprache: " . ($contact['language'] ?? 'Nicht angegeben') . "\n" .
                    "- Quelle: " . ($contact['lead_source'] ?? 'Nicht angegeben') . "\n" .
                    "- Straße & Nr.: " . ($contact['street_address'] ?? 'Nicht angegeben') . "\n" .
                    "- Geschlecht: " . ($contact['gender'] ?? 'Nicht angegeben') . "\n" .
                    "- PLZ: " . ($contact['zip_code'] ?? 'Nicht angegeben') . "\n" .
                    "- Stadt: " . ($contact['city'] ?? 'Nicht angegeben') . "\n" .
                    "- Land: " . ($contact['country'] ?? 'Nicht angegeben') . "\n" .
                    "- NLP Status: " . ($contact['nlp_status'] ?? 'Nicht angegeben') . "\n" .
                    "- NLP Coach: " . (isset($contact['nlp_coach']) ? ((int)$contact['nlp_coach'] === 1 ? 'Ja' : 'Nein') : 'Nicht angegeben') . "\n" .
                    "- Bestehender Kunde: " . (isset($contact['is_customer']) ? ((int)$contact['is_customer'] === 1 ? 'Ja' : 'Nein') : 'Nicht angegeben') . "\n\n" .
                    "AUFGABE:\n" .
                    "Recherchieren Sie diesen Kontakt gründlich über das Google-Suchtool im Web. Verifizieren Sie bestehende Angaben und füllen Sie fehlende Daten mit 100% verlässlichen, öffentlich auffindbaren Informationen aus.\n\n" .
                    "STRUKTUR DER ANTWORT:\n" .
                    "Geben Sie die Antwort in genau zwei Abschnitten aus:\n\n" .
                    "### 1. Persönliche Informationen\n" .
                    "Listen Sie ausnahmslos ALLE folgenden Felder in exakt dieser Reihenfolge auf, damit der Benutzer sie 1:1 kopieren kann:\n" .
                    "- **Name Institut**: [Offizieller Name des Instituts/Unternehmens oder 'Nicht angegeben']\n" .
                    "- **Name (Kontaktperson)**: [Vollständiger Name mit Titel falls vorhanden, z.B. Dr. Max Mustermann]\n" .
                    "- **Vorname**: [Vorname]\n" .
                    "- **Nachname**: [Nachname]\n" .
                    "- **E-Mail**: [Reale E-Mail oder 'Nicht öffentlich auffindbar']\n" .
                    "- **Webseite**: [Vollständige Website-URL oder 'Nicht angegeben']\n" .
                    "- **Telefon**: [Offizielle Telefonnummer oder 'Nicht öffentlich auffindbar']\n" .
                    "- **LinkedIn**: [Vollständige Profil-URL oder 'Nicht angegeben']\n" .
                    "- **Xing**: [Vollständige Profil-URL oder 'Nicht angegeben']\n" .
                    "- **Instagram**: [Profil-URL / Handle oder 'Nicht angegeben']\n" .
                    "- **Sprache**: [z.B. Deutsch]\n" .
                    "- **Quelle**: [Vorhandene Quelle beibehalten]\n" .
                    "- **Straße & Nr.**: [Exakte Straße und Hausnummer oder 'Nicht öffentlich auffindbar']\n" .
                    "- **Geschlecht**: [Männlich / Weiblich / Divers]\n" .
                    "- **PLZ**: [Postleitzahl]\n" .
                    "- **Stadt**: [Stadt]\n" .
                    "- **Land**: [z.B. Deutschland, Österreich, Schweiz]\n" .
                    "- **NLP Status**: [Trainer / Master / Practitioner / Master Trainers / Other]\n" .
                    "- **NLP Coach**: [Ja / Nein]\n" .
                    "- **Bestehender Kunde**: [Bestehenden Wert beibehalten, es sei denn klare öffentliche Belege liegen vor]\n\n" .
                    "### 2. Zusammenfassung\n" .
                    "Verfassen Sie eine kurze, professionelle Zusammenfassung (2-3 Sätze) über die Person, deren Tätigkeitsfeld und Institut.";

                $ins_stmt = $pdo->prepare("INSERT INTO ai_messages (kontakt_id, role, content) VALUES (:kontakt_id, :role, :content)");
                $ins_stmt->execute([
                    'kontakt_id' => $kontakt_id,
                    'role'       => 'user',
                    'content'    => $system_prompt,
                ]);

                $contents_payload = [
                    [
                        'role'  => 'user',
                        'parts' => [['text' => $system_prompt]],
                    ],
                ];

                $ai_response = call_gemini_api($contents_payload);

                $ins_stmt->execute([
                    'kontakt_id' => $kontakt_id,
                    'role'       => 'model',
                    'content'    => $ai_response,
                ]);

                echo json_encode(['success' => true]);
                exit();
            } elseif ($action === 'send_message') {
                $message = trim($_POST['message'] ?? '');
                if (empty($message)) {
                    throw new Exception("Nachricht darf nicht leer sein.");
                }

                $ins_stmt = $pdo->prepare("INSERT INTO ai_messages (kontakt_id, role, content) VALUES (:kontakt_id, :role, :content)");
                $ins_stmt->execute([
                    'kontakt_id' => $kontakt_id,
                    'role'       => 'user',
                    'content'    => $message,
                ]);

                $hist_stmt = $pdo->prepare("SELECT role, content FROM ai_messages WHERE kontakt_id = :kontakt_id ORDER BY id ASC");
                $hist_stmt->execute(['kontakt_id' => $kontakt_id]);
                $history = $hist_stmt->fetchAll();

                $contents_payload = [];
                foreach ($history as $h) {
                    $contents_payload[] = [
                        'role'  => $h['role'],
                        'parts' => [['text' => $h['content']]],
                    ];
                }

                $ai_response = call_gemini_api($contents_payload);

                $ins_stmt->execute([
                    'kontakt_id' => $kontakt_id,
                    'role'       => 'model',
                    'content'    => $ai_response,
                ]);

                echo json_encode(['success' => true]);
                exit();
            } elseif ($action === 'clear_chat') {
                $del_stmt = $pdo->prepare("DELETE FROM ai_messages WHERE kontakt_id = :kontakt_id");
                $del_stmt->execute(['kontakt_id' => $kontakt_id]);

                echo json_encode(['success' => true]);
                exit();
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit();
        }
    }
}

$ai_history = [];
if (isset($selected_contact['id'])) {
    $hist_stmt = $pdo->prepare("SELECT * FROM ai_messages WHERE kontakt_id = :kontakt_id ORDER BY id ASC");
    $hist_stmt->execute(['kontakt_id' => (int) $selected_contact['id']]);
    $ai_history = $hist_stmt->fetchAll();
}
?>

<div class="flex flex-col h-full bg-gray-50">
    <div class="p-4 border-b border-gray-200 bg-white flex items-center justify-between shrink-0">
        <div class="flex items-center gap-2">
            <div class="relative">
                <span class="flex h-2.5 w-2.5 absolute -top-0.5 -right-0.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-green-500"></span>
                </span>
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>
            <div>
                <h3 class="font-bold text-gray-800 text-sm">AI-Assistent</h3>
                <p class="text-[10px] text-gray-500 font-medium">Google Gemini Grounding</p>
            </div>
        </div>

        <?php if (!empty($ai_history)): ?>
            <button type="button" onclick="clearRealChat()" class="text-gray-400 hover:text-red-500 p-1 rounded hover:bg-gray-100 transition-colors cursor-pointer" title="Chat-Verlauf leeren">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </button>
        <?php endif; ?>
    </div>

    <div id="ai-chat-messages" class="flex-1 overflow-y-auto p-4 space-y-4 text-xs">
        <?php if (empty($ai_history)): ?>
            <div id="ai-start-chat-screen" class="h-full flex flex-col justify-center items-center p-6 text-center space-y-4">
                <div class="bg-blue-100 p-4 rounded-full text-blue-600">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="space-y-2">
                    <h3 class="font-bold text-gray-800 text-base">Analyse bereit</h3>
                    <p class="text-xs text-gray-500 max-w-xs leading-relaxed">Der KI-Assistent liest das Profil und ermittelt alle persönlichen Daten in der exakten Reihenfolge Ihrer Eingabemaske.</p>
                </div>
                <button type="button" id="start-ai-chat-btn" onclick="startRealChat()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-6 rounded-lg text-xs transition-all shadow-sm flex items-center gap-2 cursor-pointer">
                    <span>Analyse starten</span>
                </button>
            </div>
        <?php else: ?>
            <?php
            $is_first = true;
            foreach ($ai_history as $msg):
                if ($msg['role'] === 'user' && $is_first) {
                    $is_first = false;
                    continue;
                }
                $is_first = false;
                ?>
                <?php if ($msg['role'] === 'user'): ?>
                    <div class="flex items-start gap-2.5 justify-end">
                        <div class="bg-gray-800 text-white rounded-lg p-3 max-w-[85%] leading-relaxed">
                            <p><?php echo nl2br(htmlspecialchars($msg['content'])); ?></p>
                        </div>
                        <div class="bg-gray-200 p-1.5 rounded-lg text-gray-700 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="flex items-start gap-2.5">
                        <div class="bg-blue-100 p-1.5 rounded-lg text-blue-700 shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div class="bg-white border border-gray-200 rounded-xl p-4 text-gray-800 max-w-[90%] leading-relaxed font-sans shadow-sm">
                            <?php echo format_ai_message($msg['content']); ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($ai_history)): ?>
        <div class="px-4 py-2 bg-gray-50 flex gap-1.5 overflow-x-auto whitespace-nowrap shrink-0 border-t border-gray-100">
            <button type="button" onclick="fillVisualPrompt('Recherchiere die reale, offizielle physische Adresse dieser Person im Web und gib die vollständige Anschrift (Straße, Hausnummer, PLZ, Stadt) an.')" class="text-[10px] bg-white hover:bg-gray-100 text-gray-600 border border-gray-200 rounded-full px-2.5 py-1 font-medium transition-colors cursor-pointer">Adresse suchen</button>
            <button type="button" onclick="fillVisualPrompt('Recherchiere den echten NLP-Status dieser Person im Web: Ist die Person qualifiziert als Practitioner, Master, Trainer, Master Trainers oder Coach?')" class="text-[10px] bg-white hover:bg-gray-100 text-gray-600 border border-gray-200 rounded-full px-2.5 py-1 font-medium transition-colors cursor-pointer">NLP-Status prüfen</button>
            <button type="button" onclick="fillVisualPrompt('Fasse das Profil kurz zusammen.')" class="text-[10px] bg-white hover:bg-gray-100 text-gray-600 border border-gray-200 rounded-full px-2.5 py-1 font-medium transition-colors cursor-pointer">Zusammenfassung</button>
        </div>
    <?php endif; ?>

    <div id="ai-chat-input-area" class="p-3 bg-white border-t border-gray-200 shrink-0 <?php echo empty($ai_history) ? 'hidden' : ''; ?>">
        <form onsubmit="sendRealMessage(event)" class="flex gap-2">
            <input type="text" id="ai-chat-input" placeholder="Fragen Sie den Assistenten..." autocomplete="off" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 bg-gray-50">
            <button type="submit" id="send-ai-msg-btn" class="bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-2 flex items-center justify-center transition-colors shadow-sm w-8 h-8 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
            </button>
        </form>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const chatContainer = document.getElementById('ai-chat-messages');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }
    });

    function fillVisualPrompt(text) {
        const input = document.getElementById('ai-chat-input');
        if (input) {
            input.value = text;
            input.focus();
        }
    }

    function startRealChat() {
        const btn = document.getElementById('start-ai-chat-btn');
        if (!btn) return;

        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span>Wird initialisiert...</span>`;

        const formData = new FormData();
        formData.append('action', 'start_chat');
        formData.append('kontakt_id', '<?php echo (int) ($selected_contact['id'] ?? 0); ?>');

        fetch('components/ai-chat.php', {
            method: 'POST',
            body: formData,
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Fehler beim Starten der Analyse: " + data.error);
                    window.location.reload();
                }
            })
            .catch(err => {
                console.error("Network Error:", err);
                alert("Netzwerkfehler beim Kommunizieren mit der Schnittstelle.");
                window.location.reload();
            });
    }

    function sendRealMessage(event) {
        event.preventDefault();

        const input = document.getElementById('ai-chat-input');
        const sendBtn = document.getElementById('send-ai-msg-btn');
        if (!input || !input.value.trim()) return;

        const messageText = input.value.trim();
        input.value = '';
        input.disabled = true;
        if (sendBtn) sendBtn.disabled = true;

        const chatContainer = document.getElementById('ai-chat-messages');
        const userMsgHtml = `
            <div class="flex items-start gap-2.5 justify-end">
                <div class="bg-gray-800 text-white rounded-lg p-3 max-w-[85%] leading-relaxed">
                    <p>${escapeHtml(messageText)}</p>
                </div>
                <div class="bg-gray-200 p-1.5 rounded-lg text-gray-700 shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
            </div>
            <div id="ai-timeline-loader" class="flex items-start gap-2.5">
                <div class="bg-blue-100 p-1.5 rounded-lg text-blue-700 shrink-0">
                    <svg class="w-4 h-4 animate-bounce" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
                <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 text-gray-400 max-w-[85%] italic">
                    Schnittstelle sucht im Web und analysiert...
                </div>
            </div>
        `;

        chatContainer.insertAdjacentHTML('beforeend', userMsgHtml);
        chatContainer.scrollTop = chatContainer.scrollHeight;

        const formData = new FormData();
        formData.append('action', 'send_message');
        formData.append('message', messageText);
        formData.append('kontakt_id', '<?php echo (int) ($selected_contact['id'] ?? 0); ?>');

        fetch('components/ai-chat.php', {
            method: 'POST',
            body: formData,
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert("Fehler von der Schnittstelle erhalten: " + data.error);
                    window.location.reload();
                }
            })
            .catch(err => {
                console.error("Network Error:", err);
                alert("Netzwerkfehler.");
                window.location.reload();
            });
    }

    function clearRealChat() {
        if (confirm("Möchten Sie den Chat-Verlauf für diesen Kontakt wirklich zurücksetzen?")) {
            const formData = new FormData();
            formData.append('action', 'clear_chat');
            formData.append('kontakt_id', '<?php echo (int) ($selected_contact['id'] ?? 0); ?>');

            fetch('components/ai-chat.php', {
                method: 'POST',
                body: formData,
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    } else {
                        alert("Fehler beim Löschen des Verlaufs.");
                    }
                });
        }
    }

    function escapeHtml(str) {
        return str
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>