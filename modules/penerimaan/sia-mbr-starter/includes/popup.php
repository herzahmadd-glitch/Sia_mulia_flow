<?php
$GLOBALS['SIA_REQUIRED_CYCLE'] = 'penerimaan';
require_once __DIR__ . '/../../../../config/guard.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$popup = $_SESSION['sia_popup'] ?? null;
unset($_SESSION['sia_popup']);

$popup = is_array($popup) ? $popup : [];

$popupType = $popup['type'] ?? 'info';

$validTypes = ['info', 'success', 'error', 'warning', 'save'];

if (!in_array($popupType, $validTypes, true)) {
    $popupType = 'info';
}

$popupTitle = $popup['title'] ?? '';
$popupMessage = $popup['message'] ?? '';
$popupPrimary = $popup['primary'] ?? 'Mengerti';
$popupSecondary = $popup['secondary'] ?? '';
$popupUrl = $popup['url'] ?? '';
?>

<style>
.sia-popup-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(12, 34, 32, .45);
    align-items: center;
    justify-content: center;
    padding: 20px;
    backdrop-filter: blur(2px);
}

.sia-popup-overlay.active {
    display: flex;
}

.sia-popup {
    background: #fff;
    width: 100%;
    max-width: 350px;
    padding: 27px 23px 23px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 15px 45px rgba(0, 0, 0, .17);
    animation: popupMasuk .2s ease-out;
}

@keyframes popupMasuk {
    from {
        opacity: 0;
        transform: translateY(12px) scale(.96);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.sia-popup-icon {
    width: 66px;
    height: 66px;
    border-radius: 50%;
    margin: 0 auto 17px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    font-weight: normal;
}

.sia-popup-icon.info {
    color: #3976ad;
    background: #e1edf8;
}

.sia-popup-icon.success {
    color: #17806e;
    background: #dcefea;
}

.sia-popup-icon.error {
    color: #d64f54;
    background: #fff0d4;
}

.sia-popup-icon.warning,
.sia-popup-icon.save {
    color: #b47b20;
    background: #fff1ce;
}

.sia-popup h2 {
    font-size: 17px;
    margin: 0 0 9px;
    color: #075b59;
}

.sia-popup p {
    font-size: 13px;
    line-height: 1.6;
    color: #778580;
    margin: 0 0 20px;
    overflow-wrap: anywhere;
}

.sia-popup-actions {
    display: flex;
    gap: 9px;
}

.sia-popup-btn {
    flex: 1;
    min-width: 0;
    padding: 12px 10px;
    border: 1px solid #0d8983;
    border-radius: 9px;
    background: #0d8983;
    color: white;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
}

.sia-popup-btn:hover {
    filter: brightness(.94);
}

.sia-popup-btn.secondary {
    color: #075b59;
    background: white;
    border-color: #8bb8b1;
}

.sia-popup-btn.danger {
    background: #d64f54;
    border-color: #d64f54;
}

.sia-popup-btn.warning {
    background: #b47b20;
    border-color: #b47b20;
}

@media(max-width: 450px) {
    .sia-popup {
        max-width: 310px;
    }
}

@media(prefers-reduced-motion: reduce) {
    .sia-popup {
        animation: none;
    }
}
</style>

<!-- POPUP BERSAMA -->
<div
    class="sia-popup-overlay"
    id="siaPopupOverlay"
    aria-hidden="true"
    data-open="<?= $popupTitle !== '' ? '1' : '0' ?>"
    data-type="<?= htmlspecialchars($popupType, ENT_QUOTES, 'UTF-8') ?>"
    data-title="<?= htmlspecialchars($popupTitle, ENT_QUOTES, 'UTF-8') ?>"
    data-message="<?= htmlspecialchars($popupMessage, ENT_QUOTES, 'UTF-8') ?>"
    data-primary="<?= htmlspecialchars($popupPrimary, ENT_QUOTES, 'UTF-8') ?>"
    data-secondary="<?= htmlspecialchars($popupSecondary, ENT_QUOTES, 'UTF-8') ?>"
    data-url="<?= htmlspecialchars($popupUrl, ENT_QUOTES, 'UTF-8') ?>"
>
    <div
        class="sia-popup"
        role="dialog"
        aria-modal="true"
        aria-labelledby="siaPopupTitle"
        aria-describedby="siaPopupMessage"
    >

        <div class="sia-popup-icon info" id="siaPopupIcon">?</div>

        <h2 id="siaPopupTitle"></h2>

        <p id="siaPopupMessage"></p>

        <div class="sia-popup-actions">

            <button
                type="button"
                class="sia-popup-btn secondary"
                id="siaPopupSecondary"
                style="display:none"
            >
                Batal
            </button>

            <button
                type="button"
                class="sia-popup-btn"
                id="siaPopupPrimary"
            >
                Mengerti
            </button>

        </div>

    </div>
</div>

<script>
(function () {
    const overlay = document.getElementById('siaPopupOverlay');

    if (!overlay) return;

    const icon = document.getElementById('siaPopupIcon');
    const title = document.getElementById('siaPopupTitle');
    const message = document.getElementById('siaPopupMessage');
    const primary = document.getElementById('siaPopupPrimary');
    const secondary = document.getElementById('siaPopupSecondary');

    const styles = {
        info: {
            symbol: '?',
            icon: 'info',
            button: ''
        },
        success: {
            symbol: '✓',
            icon: 'success',
            button: ''
        },
        error: {
            symbol: '×',
            icon: 'error',
            button: 'danger'
        },
        warning: {
            symbol: '!',
            icon: 'warning',
            button: 'warning'
        },
        save: {
            symbol: '▣',
            icon: 'save',
            button: 'warning'
        }
    };

    let pendingForm = null;
    let pendingSubmitter = null;
    let pendingUrl = '';

    function openPopup(options) {
        const type = styles[options.type] ? options.type : 'info';
        const config = styles[type];

        icon.className = 'sia-popup-icon ' + config.icon;
        icon.textContent = config.symbol;

        title.textContent = options.title || 'Konfirmasi';
        message.textContent = options.message || '';

        primary.textContent = options.primary || 'Mengerti';
        primary.className = 'sia-popup-btn ' + config.button;

        if (options.secondary) {
            secondary.style.display = 'block';
            secondary.textContent = options.secondary;
        } else {
            secondary.style.display = 'none';
        }

        pendingUrl = options.url || '';

        overlay.classList.add('active');
        overlay.setAttribute('aria-hidden', 'false');

        primary.focus();
    }

    function closePopup() {
        overlay.classList.remove('active');
        overlay.setAttribute('aria-hidden', 'true');

        pendingForm = null;
        pendingSubmitter = null;
        pendingUrl = '';
    }

    // POPUP KONFIRMASI SAAT FORM DIKIRIM
    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) return;
        if (!form.hasAttribute('data-popup-confirm')) return;

        if (form.dataset.popupBypass === '1') {
            delete form.dataset.popupBypass;
            return;
        }

        event.preventDefault();

        pendingForm = form;
        pendingSubmitter = event.submitter || null;

        openPopup({
            type: form.dataset.popupType || 'info',
            title: form.dataset.popupTitle || 'Konfirmasi?',
            message: form.dataset.popupMessage || 'Apakah data sudah benar?',
            primary: form.dataset.popupPrimary || 'Lanjutkan',
            secondary: form.dataset.popupSecondary || 'Batal'
        });
    });

    // TOMBOL UTAMA POPUP
    primary.addEventListener('click', function () {
        if (pendingForm) {
            const form = pendingForm;
            const submitter = pendingSubmitter;

            pendingForm = null;
            pendingSubmitter = null;

            form.dataset.popupBypass = '1';

            closePopup();

            if (submitter) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }

            return;
        }

        if (pendingUrl) {
            const url = pendingUrl;
            closePopup();
            window.location.href = url;
            return;
        }

        closePopup();
    });

    // TOMBOL BATAL
    secondary.addEventListener('click', closePopup);

    // TUTUP DENGAN KLIK DI LUAR POPUP
    overlay.addEventListener('click', function (event) {
        if (event.target === overlay && !pendingForm) {
            closePopup();
        }
    });

    // TUTUP DENGAN TOMBOL ESC
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !pendingForm) {
            closePopup();
        }
    });

    // TAMPILKAN NOTIFIKASI DARI PHP
    if (overlay.dataset.open === '1') {
        openPopup({
            type: overlay.dataset.type,
            title: overlay.dataset.title,
            message: overlay.dataset.message,
            primary: overlay.dataset.primary,
            secondary: overlay.dataset.secondary,
            url: overlay.dataset.url
        });
    }

    // FUNGSI GLOBAL UNTUK MEMANGGIL POPUP DARI JAVASCRIPT
    window.siaPopup = openPopup;

})();
</script>