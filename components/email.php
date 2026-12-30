<?php
$filter_params = '';
if (isset($filter) && is_array($filter) && !empty($filter)) {
    foreach ($filter as $f) {
        $filter_params .= '&filter[]=' . urlencode($f);
    }
}

$stmt_templates = $pdo->query("SELECT * FROM email_templates ORDER BY name ASC");
$templates = $stmt_templates->fetchAll();

// Prepare contact data for template variable replacements
$c_contact_name = trim($selected_contact['contact_name'] ?? '');
$c_first_name   = trim($selected_contact['first_name'] ?? '');
$c_last_name    = trim($selected_contact['last_name'] ?? '');

if (empty($c_first_name) && !empty($c_contact_name)) {
    $parts = preg_split('/\s+/', $c_contact_name);
    $c_first_name = $parts[0] ?? '';
    if (empty($c_last_name) && count($parts) > 1) {
        $c_last_name = implode(' ', array_slice($parts, 1));
    }
}
if (empty($c_contact_name) && (!empty($c_first_name) || !empty($c_last_name))) {
    $c_contact_name = trim($c_first_name . ' ' . $c_last_name);
}

$contact_vars_json = json_encode([
    'institute_name' => $selected_contact['institute_name'] ?? '',
    'contact_name'   => $c_contact_name,
    'first_name'     => $c_first_name,
    'last_name'      => $c_last_name,
    'email'          => $selected_contact['email'] ?? '',
    'website'        => $selected_contact['website'] ?? '',
    'phone'          => $selected_contact['phone'] ?? '',
    'linkedin'       => $selected_contact['linkedin'] ?? '',
    'xing'           => $selected_contact['xing'] ?? '',
    'instagram'      => $selected_contact['instagram'] ?? '',
    'street_address' => $selected_contact['street_address'] ?? '',
    'zip_code'       => $selected_contact['zip_code'] ?? '',
    'city'           => $selected_contact['city'] ?? '',
    'country'        => $selected_contact['country'] ?? '',
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<script>
const currentContactVars = <?php echo $contact_vars_json; ?>;
</script>
<div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-6">
    <div class="flex items-center gap-4">
        <h2 class="text-2xl font-bold text-gray-900">E-Mail verfassen</h2>
    </div>
</div>

<style>
/* Ensure Quill toolbar dropdowns align cleanly */
.ql-snow .ql-picker-label {
    display: flex;
    align-items: center;
}
.ql-snow .ql-color-picker .ql-picker-label svg, 
.ql-snow .ql-icon-picker .ql-picker-label svg {
    display: inline-block;
}

/* Container & Tooltip Styling */
#quill-wrapper {
    position: relative;
}
#quill-wrapper .ql-toolbar {
    border-top-left-radius: 0.5rem;
    border-top-right-radius: 0.5rem;
    border-color: #d1d5db;
}
#quill-wrapper .ql-container {
    border-bottom-left-radius: 0.5rem;
    border-bottom-right-radius: 0.5rem;
    border-color: #d1d5db;
}
.ql-snow .ql-tooltip {
    left: 16px !important;
    white-space: nowrap;
    z-index: 50;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    border-radius: 0.375rem;
}
.ql-snow .ql-tooltip input[type="text"] {
    min-width: 220px;
    border-radius: 0.25rem;
}

/* Image styles inside editor */
.ql-editor img {
    max-width: 100%;
    height: auto;
    border-radius: 0.375rem;
    cursor: pointer;
    transition: outline 0.15s ease;
}
.ql-editor img.active-image {
    outline: 3px solid #2563eb !important;
    outline-offset: 3px;
}
</style>

<form id="email-composer-form" method="POST" action="index.php?id=<?php echo $selected_contact['id']; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&limit=<?php echo urlencode($limit); ?><?php echo $filter_params; ?>" enctype="multipart/form-data" class="space-y-6">
    <input type="hidden" name="contact_id" value="<?php echo $selected_contact['id']; ?>">

    <div>
        <label class="block text-sm font-semibold text-gray-600 mb-1">Empfänger (An)</label>
        <div class="relative flex items-center">
            <input type="email" name="email_to" value="<?php echo htmlspecialchars($selected_contact['email'] ?? ''); ?>" placeholder="empfaenger@beispiel.de" required class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-gray-50 font-medium text-gray-700">
            <?php if (empty($selected_contact['email'])): ?>
                <span class="absolute right-3 text-xs font-semibold text-amber-600 bg-amber-50 border border-amber-200 px-2 py-1 rounded">Keine E-Mail hinterlegt</span>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-600 mb-1">E-Mail Vorlage</label>
        <div class="relative flex items-center">
            <select id="email-template-select" onchange="applyTemplate(this)" class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white appearance-none cursor-pointer">
                <option value="">-- Keine Vorlage verwenden --</option>
                <?php foreach ($templates as $tmpl): ?>
                    <option value="<?php echo $tmpl['id']; ?>" data-subject="<?php echo htmlspecialchars($tmpl['subject']); ?>" data-body="<?php echo htmlspecialchars($tmpl['body']); ?>">
                        <?php echo htmlspecialchars($tmpl['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <svg class="w-4 h-4 text-gray-500 absolute right-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-600 mb-1">Betreff</label>
        <input type="text" name="email_subject" placeholder="Betreff der E-Mail eingeben..." required class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
    </div>

    <div>
        <div class="flex items-center justify-between mb-2">
            <label class="block text-sm font-semibold text-gray-600">Nachricht</label>
            
            <!-- Segmented Tabs (White Theme) -->
            <div class="flex items-center bg-gray-100 p-0.5 rounded-lg border border-gray-200">
                <button type="button" id="tab-visual" onclick="setEditorMode('visual')" class="px-3 py-1 text-xs font-bold rounded-md bg-white text-blue-600 shadow-sm transition-all cursor-pointer">
                    Visuell
                </button>
                <button type="button" id="tab-html" onclick="setEditorMode('html')" class="px-3 py-1 text-xs font-semibold rounded-md text-gray-600 hover:text-gray-900 transition-all cursor-pointer">
                    &lt;/&gt; HTML Code
                </button>
            </div>
        </div>

        <input type="hidden" name="email_body" id="email_body_hidden">

        <!-- Visual Mode (Quill) -->
        <div id="quill-wrapper" class="bg-white shadow-sm">
            <div id="email-editor" style="min-height: 260px; font-size: 15px;" class="font-sans leading-relaxed"></div>
            
            <!-- Floating Image Actions Toolbar -->
            <div id="image-action-toolbar" class="hidden absolute z-50 bg-white border border-gray-300 rounded-lg shadow-xl p-1.5 flex items-center gap-1.5 text-xs select-none">
                <!-- Alignment Buttons -->
                <button type="button" onclick="setImageAlign('left')" class="p-1.5 hover:bg-gray-100 rounded text-gray-700 transition-colors" title="Links ausrichten">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h14"/></svg>
                </button>
                <button type="button" onclick="setImageAlign('center')" class="p-1.5 hover:bg-gray-100 rounded text-gray-700 transition-colors" title="Zentrieren">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M5 18h14"/></svg>
                </button>
                <button type="button" onclick="setImageAlign('right')" class="p-1.5 hover:bg-gray-100 rounded text-gray-700 transition-colors" title="Rechts ausrichten">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M10 12h10M6 18h14"/></svg>
                </button>

                <div class="h-4 w-px bg-gray-200 mx-0.5"></div>

                <!-- Size Presets -->
                <button type="button" onclick="setImageSize('25%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">25%</button>
                <button type="button" onclick="setImageSize('50%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">50%</button>
                <button type="button" onclick="setImageSize('75%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">75%</button>
                <button type="button" onclick="setImageSize('100%')" class="px-2 py-1 hover:bg-gray-100 rounded text-[11px] font-bold text-gray-700 transition-colors">100%</button>

                <div class="h-4 w-px bg-gray-200 mx-0.5"></div>

                <!-- Delete Button -->
                <button type="button" onclick="deleteActiveImage()" class="p-1.5 hover:bg-red-50 text-red-600 rounded transition-colors" title="Bild entfernen">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </div>
        </div>

        <!-- Raw HTML Mode -->
        <textarea id="raw-html-editor" rows="12" class="hidden w-full border border-gray-300 rounded-lg p-4 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-800 leading-relaxed shadow-sm" placeholder="<p>Geben Sie hier Ihren HTML-Code ein...</p>"></textarea>
    </div>

    <div>
        <label class="block text-sm font-semibold text-gray-600 mb-1">Anlagen (Anhänge)</label>
        <input type="file" id="email-attachments" name="email_attachments[]" multiple class="hidden" onchange="handleFileSelection(this.files)">
        <div id="drop-zone" class="border border-dashed border-gray-300 rounded-lg p-4 bg-gray-50 flex items-center justify-between transition-colors hover:border-blue-400 cursor-pointer">
            <div class="flex items-center gap-2 text-gray-500 text-sm pointer-events-none">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                </svg>
                <span>Dateien hierher ziehen oder <span class="text-blue-600 font-semibold hover:underline cursor-pointer">durchsuchen</span></span>
            </div>
            <span class="text-xs text-gray-400 pointer-events-none">Max. 25 MB total</span>
        </div>
        <div id="attachment-preview-container" class="hidden mt-3 p-3 bg-slate-50 border border-gray-200 rounded-lg space-y-2">
            <p class="text-xs font-bold text-gray-700">Ausgewählte Dateien:</p>
            <div id="attachment-preview-list" class="space-y-1.5"></div>
        </div>
    </div>

    <div class="border-t border-gray-100 pt-4 space-y-2">
        <label class="block text-sm font-semibold text-gray-600">E-Mail zeitversetzt senden (Optional)</label>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
            <div class="relative flex-1">
                <input type="datetime-local" id="scheduled_at" name="scheduled_at"
                       min="<?php echo date('Y-m-d\TH:i'); ?>"
                       max="<?php echo date('Y-m-d\TH:i', strtotime('+7 days')); ?>"
                       class="w-full border border-gray-300 rounded-lg p-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-700">
            </div>
            <button type="button" onclick="setRandomTime()" class="bg-gray-800 hover:bg-gray-900 text-white font-semibold py-3 px-4 rounded-lg text-xs transition-colors shadow-sm whitespace-nowrap">
                Zufällige Zeit (nächste 24 Std.)
            </button>
        </div>
        <p class="text-[10px] text-gray-500 font-medium">Lassen Sie dieses Feld unausgefüllt, um die E-Mail sofort zu versenden. Sie können geplante Sendezeiten nur innerhalb der nächsten 7 Tage auswählen.</p>
    </div>

    <div class="flex gap-4 pt-4 border-t border-gray-100">
        <button type="submit" name="send_email" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-6 rounded-lg text-sm transition-colors shadow-sm flex items-center gap-2 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
            </svg>
            Senden / Einplanen
        </button>
        <button type="button" onclick="toggleEmailMode(false)" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2.5 px-6 rounded-lg text-sm transition-colors shadow-sm cursor-pointer">
            Abbrechen
        </button>
    </div>
</form>

<!-- Modal: Bild einfügen (Computer vs URL) -->
<div id="image-insert-modal" class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-2xl border border-gray-200 w-[480px] max-w-full m-4 overflow-hidden">
        <div class="flex items-center justify-between p-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-bold text-gray-900 text-sm flex items-center gap-2">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                Bild in E-Mail einfügen
            </h3>
            <button type="button" onclick="closeImageModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold leading-none cursor-pointer">&times;</button>
        </div>
        
        <div class="p-5 space-y-4">
            <!-- Tabs -->
            <div class="flex border-b border-gray-200">
                <button type="button" id="img-tab-upload-btn" onclick="switchImageModalTab('upload')" class="py-2 px-4 text-xs font-bold border-b-2 border-blue-600 text-blue-600 cursor-pointer transition-colors">
                    Vom Computer (Server Upload)
                </button>
                <button type="button" id="img-tab-url-btn" onclick="switchImageModalTab('url')" class="py-2 px-4 text-xs font-semibold text-gray-500 hover:text-gray-700 border-b-2 border-transparent cursor-pointer transition-colors">
                    Über Web-URL
                </button>
            </div>

            <!-- Tab 1: Vom Computer -->
            <div id="img-panel-upload" class="space-y-3">
                <label class="block text-xs font-medium text-gray-700">Bilddatei vom Computer auswählen:</label>
                <input type="file" id="modal-image-file" accept="image/*" onchange="previewModalImage(this)" class="block w-full text-xs text-gray-500 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-300 rounded-lg p-1.5 bg-gray-50 cursor-pointer">
                
                <div id="modal-image-preview-box" class="hidden border border-gray-200 rounded-lg p-2 bg-gray-50 text-center">
                    <img id="modal-image-preview" src="" alt="Vorschau" class="max-h-40 mx-auto rounded object-contain">
                </div>
            </div>

            <!-- Tab 2: Über Web-URL -->
            <div id="img-panel-url" class="space-y-3 hidden">
                <label class="block text-xs font-medium text-gray-700">Bild-URL eingeben (https://...):</label>
                <input type="url" id="modal-image-url-input" placeholder="https://beispiel.de/bilder/logo.png" class="w-full border border-gray-300 rounded-lg p-2.5 text-xs focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white font-mono">
            </div>

            <!-- Initial Size & Alignment Settings -->
            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Standardgröße:</label>
                    <select id="modal-image-size-select" class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-white">
                        <option value="100%">100% (Volle Breite)</option>
                        <option value="75%">75% (Groß)</option>
                        <option value="50%" selected>50% (Mittel - Empfohlen)</option>
                        <option value="25%">25% (Klein)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Ausrichtung:</label>
                    <select id="modal-image-align-select" class="w-full border border-gray-300 rounded-lg p-2 text-xs bg-white">
                        <option value="center" selected>Zentriert</option>
                        <option value="left">Links</option>
                        <option value="right">Rechts</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 p-4 border-t border-gray-100 bg-gray-50">
            <button type="button" onclick="closeImageModal()" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold rounded-lg text-xs transition-colors cursor-pointer">
                Abbrechen
            </button>
            <button type="button" id="modal-insert-btn" onclick="confirmInsertImage()" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg text-xs transition-colors shadow-sm cursor-pointer flex items-center gap-1.5">
                <span>Bild einfügen</span>
            </button>
        </div>
    </div>
</div>

<script>
let quill = null;
let isSourceMode = false;
let currentImageTab = 'upload';
let activeSelectedImage = null;

// HTML Indenter / Prettifier with Void Element Support (img, br, hr)
function formatHtmlCode(html) {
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

document.addEventListener("DOMContentLoaded", function() {
    // Preserve style and width attributes on images in Quill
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

    // Toolbar with Headings, Formats, Colors, Lists, Alignment, Links, Images, Clear Formatting
    quill = new Quill('#email-editor', {
        theme: 'snow',
        placeholder: 'Schreiben Sie hier den Inhalt Ihrer E-Mail...',
        bounds: '#quill-wrapper',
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

    // Custom toolbar handler for the image button
    quill.getModule('toolbar').addHandler('image', function() {
        openImageModal();
    });

    // Attach click listener for in-editor image selection & toolbar positioning
    const editorElem = document.querySelector('#email-editor .ql-editor');
    if (editorElem) {
        editorElem.addEventListener('click', function(e) {
            if (e.target.tagName === 'IMG') {
                selectImage(e.target);
            } else {
                deselectImage();
            }
        });
        editorElem.addEventListener('scroll', repositionImageToolbar);
    }

    // Dismiss image toolbar when clicking outside
    document.addEventListener('click', function(e) {
        const toolbar = document.getElementById('image-action-toolbar');
        if (!toolbar || toolbar.classList.contains('hidden')) return;
        if (e.target.tagName === 'IMG' && e.target.closest('#email-editor')) return;
        if (toolbar.contains(e.target)) return;
        deselectImage();
    });

    const form = document.getElementById('email-composer-form');
    form.addEventListener('submit', function(e) {
        let finalHtml = '';
        if (isSourceMode) {
            finalHtml = document.getElementById('raw-html-editor').value.trim();
        } else if (quill) {
            finalHtml = quill.root.innerHTML;
            if (quill.getText().trim().length === 0 && !finalHtml.includes('<img')) {
                finalHtml = '';
            }
        }

        if (!finalHtml) {
            e.preventDefault();
            alert('Bitte geben Sie einen Nachrichtentext für die E-Mail ein.');
            return false;
        }

        document.getElementById('email_body_hidden').value = finalHtml;
    });
});

/* Interactive Image Action Toolbar Functions */
function selectImage(img) {
    if (activeSelectedImage) {
        activeSelectedImage.classList.remove('active-image');
    }
    activeSelectedImage = img;
    activeSelectedImage.classList.add('active-image');
    repositionImageToolbar();
}

function deselectImage() {
    if (activeSelectedImage) {
        activeSelectedImage.classList.remove('active-image');
        activeSelectedImage = null;
    }
    const toolbar = document.getElementById('image-action-toolbar');
    if (toolbar) toolbar.classList.add('hidden');
}

function repositionImageToolbar() {
    if (!activeSelectedImage) return;
    const toolbar = document.getElementById('image-action-toolbar');
    const wrapper = document.getElementById('quill-wrapper');
    if (!toolbar || !wrapper) return;

    toolbar.classList.remove('hidden');

    const imgRect = activeSelectedImage.getBoundingClientRect();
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

function setImageAlign(align) {
    if (!activeSelectedImage) return;
    const parentP = activeSelectedImage.closest('p') || activeSelectedImage.parentElement;
    if (parentP) {
        parentP.style.textAlign = align;
    }
    activeSelectedImage.style.display = 'inline-block';
    if (align === 'center') {
        activeSelectedImage.style.margin = '8px auto';
    } else if (align === 'right') {
        activeSelectedImage.style.marginLeft = 'auto';
        activeSelectedImage.style.marginRight = '0';
    } else {
        activeSelectedImage.style.marginLeft = '0';
        activeSelectedImage.style.marginRight = 'auto';
    }
    setTimeout(repositionImageToolbar, 50);
}

function setImageSize(size) {
    if (!activeSelectedImage) return;
    activeSelectedImage.style.width = size;
    activeSelectedImage.setAttribute('width', size);
    setTimeout(repositionImageToolbar, 50);
}

function deleteActiveImage() {
    if (!activeSelectedImage) return;
    const parentP = activeSelectedImage.closest('p') || activeSelectedImage.parentElement;
    activeSelectedImage.remove();
    deselectImage();
    if (parentP && parentP.children.length === 0 && !parentP.textContent.trim()) {
        parentP.remove();
    }
}

/* Modal Handling */
function openImageModal() {
    document.getElementById('modal-image-file').value = '';
    document.getElementById('modal-image-preview-box').classList.add('hidden');
    document.getElementById('modal-image-url-input').value = '';
    document.getElementById('modal-image-size-select').value = '50%';
    document.getElementById('modal-image-align-select').value = 'center';
    switchImageModalTab('upload');
    document.getElementById('image-insert-modal').classList.remove('hidden');
}

function closeImageModal() {
    document.getElementById('image-insert-modal').classList.add('hidden');
}

function switchImageModalTab(tab) {
    currentImageTab = tab;
    const btnUpload = document.getElementById('img-tab-upload-btn');
    const btnUrl = document.getElementById('img-tab-url-btn');
    const panelUpload = document.getElementById('img-panel-upload');
    const panelUrl = document.getElementById('img-panel-url');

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
        document.getElementById('modal-image-url-input').focus();
    }
}

function previewModalImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewBox = document.getElementById('modal-image-preview-box');
            const previewImg = document.getElementById('modal-image-preview');
            previewImg.src = e.target.result;
            previewBox.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
}

function insertImageHtml(src, size, align) {
    const imgHtml = `<p style="text-align: ${align};"><img src="${src}" style="width: ${size}; max-width: 100%; height: auto; display: inline-block; border-radius: 6px;" width="${size}" alt="Bild" /></p>`;

    if (isSourceMode) {
        const rawEditor = document.getElementById('raw-html-editor');
        rawEditor.value += '\n' + formatHtmlCode(imgHtml);
    } else if (quill) {
        const range = quill.getSelection(true) || { index: quill.getLength() };
        quill.clipboard.dangerouslyPasteHTML(range.index, imgHtml, 'user');
        quill.setSelection(range.index + 1);
    }
}

function confirmInsertImage() {
    const btn = document.getElementById('modal-insert-btn');
    const size = document.getElementById('modal-image-size-select').value;
    const align = document.getElementById('modal-image-align-select').value;

    if (currentImageTab === 'upload') {
        const fileInput = document.getElementById('modal-image-file');
        if (!fileInput.files || !fileInput.files[0]) {
            alert('Bitte wählen Sie zuerst eine Bilddatei von Ihrem Computer aus.');
            return;
        }

        // Upload to server via upload-image.php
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
                insertImageHtml(data.url, size, align);
                closeImageModal();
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
        const urlVal = document.getElementById('modal-image-url-input').value.trim();
        if (!urlVal) {
            alert('Bitte geben Sie eine gültige Bild-URL ein.');
            return;
        }
        insertImageHtml(urlVal, size, align);
        closeImageModal();
    }
}

function setEditorMode(mode) {
    deselectImage();
    const quillWrapper = document.getElementById('quill-wrapper');
    const rawEditor = document.getElementById('raw-html-editor');
    const tabVisual = document.getElementById('tab-visual');
    const tabHtml = document.getElementById('tab-html');

    if (mode === 'html') {
        if (!isSourceMode && quill) {
            rawEditor.value = formatHtmlCode(quill.root.innerHTML);
        }
        quillWrapper.classList.add('hidden');
        rawEditor.classList.remove('hidden');
        tabHtml.className = "px-3 py-1 text-xs font-bold rounded-md bg-white text-blue-600 shadow-sm transition-all cursor-pointer";
        tabVisual.className = "px-3 py-1 text-xs font-semibold rounded-md text-gray-600 hover:text-gray-900 transition-all cursor-pointer";
        isSourceMode = true;
    } else {
        if (isSourceMode && quill) {
            let html = rawEditor.value.trim();
            html = html.replace(/<p>\s*<\/p>/gi, '');

            try {
                if (typeof quill.clipboard.convert === 'function') {
                    const delta = quill.clipboard.convert({ html: html });
                    quill.setContents(delta, 'silent');
                } else if (typeof quill.clipboard.dangerouslyPasteHTML === 'function') {
                    quill.clipboard.dangerouslyPasteHTML(0, html, 'silent');
                } else {
                    quill.root.innerHTML = html;
                }
            } catch (err) {
                quill.root.innerHTML = html;
            }
        }
        rawEditor.classList.add('hidden');
        quillWrapper.classList.remove('hidden');
        tabVisual.className = "px-3 py-1 text-xs font-bold rounded-md bg-white text-blue-600 shadow-sm transition-all cursor-pointer";
        tabHtml.className = "px-3 py-1 text-xs font-semibold rounded-md text-gray-600 hover:text-gray-900 transition-all cursor-pointer";
        isSourceMode = false;
    }
}

function replaceContactVariables(text) {
    if (!text || !currentContactVars) return text;

    const replacements = [
        { patterns: [/(\(\(\(\s*vorname\s*\)\)\)|\(\(\(\s*first_name\s*\)\)\))/gi], val: currentContactVars.first_name || '' },
        { patterns: [/(\(\(\(\s*nachname\s*\)\)\)|\(\(\(\s*last_name\s*\)\)\))/gi], val: currentContactVars.last_name || '' },
        { patterns: [/(\(\(\(\s*name\s*\)\)\)|\(\(\(\s*contact_name\s*\)\)\)|\(\(\(\s*name_kontaktperson\s*\)\)\))/gi], val: currentContactVars.contact_name || '' },
        { patterns: [/(\(\(\(\s*institut\s*\)\)\)|\(\(\(\s*name_institut\s*\)\)\)|\(\(\(\s*institute_name\s*\)\)\))/gi], val: currentContactVars.institute_name || '' },
        { patterns: [/(\(\(\(\s*email\s*\)\)\)|\(\(\(\s*e-mail\s*\)\)\))/gi], val: currentContactVars.email || '' },
        { patterns: [/(\(\(\(\s*webseite\s*\)\)\)|\(\(\(\s*website\s*\)\)\))/gi], val: currentContactVars.website || '' },
        { patterns: [/(\(\(\(\s*telefon\s*\)\)\)|\(\(\(\s*phone\s*\)\)\))/gi], val: currentContactVars.phone || '' },
        { patterns: [/(\(\(\(\s*linkedin\s*\)\)\))/gi], val: currentContactVars.linkedin || '' },
        { patterns: [/(\(\(\(\s*xing\s*\)\)\))/gi], val: currentContactVars.xing || '' },
        { patterns: [/(\(\(\(\s*instagram\s*\)\)\))/gi], val: currentContactVars.instagram || '' },
        { patterns: [/(\(\(\(\s*strasse\s*\)\)\)|\(\(\(\s*straße\s*\)\)\)|\(\(\(\s*street_address\s*\)\)\)|\(\(\(\s*strasse_nr\s*\)\)\)|\(\(\(\s*straße_nr\s*\)\)\))/gi], val: currentContactVars.street_address || '' },
        { patterns: [/(\(\(\(\s*plz\s*\)\)\)|\(\(\(\s*zip_code\s*\)\)\))/gi], val: currentContactVars.zip_code || '' },
        { patterns: [/(\(\(\(\s*stadt\s*\)\)\)|\(\(\(\s*city\s*\)\)\))/gi], val: currentContactVars.city || '' },
        { patterns: [/(\(\(\(\s*land\s*\)\)\)|\(\(\(\s*country\s*\)\)\))/gi], val: currentContactVars.country || '' },
    ];

    let result = text;
    for (const item of replacements) {
        for (const pat of item.patterns) {
            result = result.replace(pat, item.val);
        }
    }
    return result;
}

function applyTemplate(selectElement) {
    deselectImage();
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    if (!selectedOption || !selectedOption.value) {
        return;
    }
    let subject = selectedOption.getAttribute('data-subject') || '';
    let body = selectedOption.getAttribute('data-body') || '';

    // Automatically replace variables with selected contact data
    subject = replaceContactVariables(subject);
    body = replaceContactVariables(body);
    
    document.querySelector('input[name="email_subject"]').value = subject;

    let formattedBody = body;
    if (!body.includes('<p>') && !body.includes('<br>') && !body.includes('<b>') && !body.includes('<B>')) {
        formattedBody = body.split("\n\n").map(p => '<p>' + p.replace(/\n/g, '<br>') + '</p>').join('');
    }

    if (quill) {
        try {
            if (typeof quill.clipboard.convert === 'function') {
                const delta = quill.clipboard.convert({ html: formattedBody });
                quill.setContents(delta, 'silent');
            } else {
                quill.root.innerHTML = formattedBody;
            }
        } catch (e) {
            quill.root.innerHTML = formattedBody;
        }
    }
    document.getElementById('raw-html-editor').value = formatHtmlCode(formattedBody);
}

let attachedFiles = [];
const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('email-attachments');

dropZone.addEventListener('click', (e) => {
    if (e.target !== fileInput) {
        fileInput.click();
    }
});

dropZone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropZone.classList.add('border-blue-500', 'bg-blue-50');
});

dropZone.addEventListener('dragleave', () => {
    dropZone.classList.remove('border-blue-500', 'bg-blue-50');
});

dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('border-blue-500', 'bg-blue-50');
    if (e.dataTransfer.files) {
        handleFileSelection(e.dataTransfer.files);
    }
});

function handleFileSelection(files) {
    if (files && files.length > 0) {
        Array.from(files).forEach(file => {
            const isDuplicate = attachedFiles.some(f => f.name === file.name && f.size === file.size);
            if (!isDuplicate) {
                attachedFiles.push(file);
            }
        });
        updateAttachmentUI();
    }
}

function removeAttachedFile(index) {
    attachedFiles.splice(index, 1);
    updateAttachmentUI();
}

function updateAttachmentUI() {
    const container = document.getElementById('attachment-preview-container');
    const list = document.getElementById('attachment-preview-list');
    list.innerHTML = '';

    if (attachedFiles.length > 0) {
        container.classList.remove('hidden');
        const dataTransfer = new DataTransfer();
        attachedFiles.forEach((file, index) => {
            dataTransfer.items.add(file);
            const sizeInMB = (file.size / (1024 * 1024)).toFixed(2);
            list.innerHTML += `
                <div class="flex items-center justify-between text-xs text-gray-600 bg-white border border-gray-200 rounded px-2.5 py-1.5 shadow-sm">
                    <div class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                        <span class="font-medium text-gray-700">${escapeHtml(file.name)} <span class="text-gray-400 font-normal">(${sizeInMB} MB)</span></span>
                    </div>
                    <button type="button" onclick="removeAttachedFile(${index})" class="text-gray-400 hover:text-red-500 font-bold ml-2 text-sm leading-none transition-colors" title="Entfernen">&times;</button>
                </div>
            `;
        });
        fileInput.files = dataTransfer.files;
    } else {
        container.classList.add('hidden');
        fileInput.value = '';
    }
}

function setRandomTime() {
    const now = new Date();
    const randomMs = Math.floor(Math.random() * 86400000);
    const randomDate = new Date(now.getTime() + randomMs);

    const yyyy = randomDate.getFullYear();
    const mm = String(randomDate.getMonth() + 1).padStart(2, '0');
    const dd = String(randomDate.getDate()).padStart(2, '0');
    const hh = String(randomDate.getHours()).padStart(2, '0');
    const min = String(randomDate.getMinutes()).padStart(2, '0');

    const formatted = `${yyyy}-${mm}-${dd}T${hh}:${min}`;
    const input = document.getElementById('scheduled_at');
    if (input) {
        input.value = formatted;
    }
}

function escapeHtml(str) {
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}
</script>