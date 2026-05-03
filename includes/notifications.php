<?php
/**
 * InstantIPE — Toast Notification System
 *
 * Usage:
 *   1. Include this file on any page: require_once __DIR__ . '/notifications.php';
 *   2. Call notifyCSS() in <head>
 *   3. Call notifyJS() before </body>
 *   4. Server-side: queueNotification('Welcome back 🎉', 'success');
 *   5. Client-side JS: notify('BVN verified ✅', 'success');
 *
 * Types: success (green), error (red), info (blue), warning (yellow)
 */

// ── Server-side queue ──
function queueNotification(string $message, string $type = 'info', int $duration = 4000): void {
    $_SESSION['_notifications']   = $_SESSION['_notifications'] ?? [];
    $_SESSION['_notifications'][] = [
        'message'  => $message,
        'type'     => $type,
        'duration' => $duration,
    ];
}

function flushNotifications(): array {
    $items = $_SESSION['_notifications'] ?? [];
    unset($_SESSION['_notifications']);
    return $items;
}

// ── CSS ──
function notifyCSS(): void {
?>
<style>
/* ── Toast Container ── */
.ipe-toast-container {
  position: fixed; top: 16px; right: 16px; z-index: 9999;
  display: flex; flex-direction: column; gap: 10px;
  max-width: 380px; width: calc(100% - 32px);
  pointer-events: none;
}

/* ── Toast Card ── */
.ipe-toast {
  pointer-events: auto;
  display: flex; align-items: flex-start; gap: 12px;
  padding: 14px 16px; border-radius: 14px;
  background: #fff; border: 1px solid #ecedf3;
  box-shadow: 0 8px 32px rgba(0,0,0,.1), 0 2px 8px rgba(0,0,0,.04);
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  animation: ipeToastIn .4s cubic-bezier(.22,1,.36,1) forwards;
  transform: translateX(100%); opacity: 0;
  position: relative; overflow: hidden;
}
.ipe-toast.removing {
  animation: ipeToastOut .35s cubic-bezier(.22,1,.36,1) forwards;
}

/* Progress bar */
.ipe-toast::after {
  content: ''; position: absolute; bottom: 0; left: 0;
  height: 3px; border-radius: 0 0 14px 14px;
  animation: ipeToastProgress var(--toast-dur, 4s) linear forwards;
}

/* Type colors */
.ipe-toast.success { border-left: 4px solid #22c55e; }
.ipe-toast.success .ipe-toast-icon { background: #ecfdf5; color: #16a34a; }
.ipe-toast.success::after { background: #22c55e; }

.ipe-toast.error { border-left: 4px solid #ef4444; }
.ipe-toast.error .ipe-toast-icon { background: #fef2f2; color: #dc2626; }
.ipe-toast.error::after { background: #ef4444; }

.ipe-toast.info { border-left: 4px solid #3b82f6; }
.ipe-toast.info .ipe-toast-icon { background: #eff6ff; color: #2563eb; }
.ipe-toast.info::after { background: #3b82f6; }

.ipe-toast.warning { border-left: 4px solid #f59e0b; }
.ipe-toast.warning .ipe-toast-icon { background: #fffbeb; color: #d97706; }
.ipe-toast.warning::after { background: #f59e0b; }

/* Icon */
.ipe-toast-icon {
  width: 36px; height: 36px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; font-size: 16px;
}
.ipe-toast-icon svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

/* Content */
.ipe-toast-body { flex: 1; min-width: 0; }
.ipe-toast-title { font-size: 13px; font-weight: 700; color: #1a1d3f; line-height: 1.35; word-break: break-word; }
.ipe-toast-sub { font-size: 11px; color: #9ca3af; margin-top: 2px; }

/* Close */
.ipe-toast-close {
  background: none; border: none; padding: 2px; cursor: pointer;
  color: #9ca3af; transition: color .2s; flex-shrink: 0; margin-top: 1px;
}
.ipe-toast-close:hover { color: #374151; }
.ipe-toast-close svg { width: 16px; height: 16px; }

/* Animations */
@keyframes ipeToastIn {
  0%   { transform: translateX(100%) scale(.95); opacity: 0; }
  100% { transform: translateX(0) scale(1); opacity: 1; }
}
@keyframes ipeToastOut {
  0%   { transform: translateX(0) scale(1); opacity: 1; }
  100% { transform: translateX(110%) scale(.95); opacity: 0; }
}
@keyframes ipeToastProgress {
  0%   { width: 100%; }
  100% { width: 0%; }
}

/* Mobile */
@media (max-width: 480px) {
  .ipe-toast-container { top: 10px; right: 10px; max-width: 100%; width: calc(100% - 20px); }
  .ipe-toast { padding: 12px 14px; border-radius: 12px; }
}
</style>
<?php
}

// ── JS ──
function notifyJS(): void {
    $queued = flushNotifications();
?>
<div class="ipe-toast-container" id="ipeToastContainer"></div>
<script>
(function(){
  var container = document.getElementById('ipeToastContainer');
  var icons = {
    success: '<svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    error:   '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
    info:    '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
    warning: '<svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
  };

  window.notify = function(message, type, duration) {
    type = type || 'info';
    duration = duration || 4000;

    var toast = document.createElement('div');
    toast.className = 'ipe-toast ' + type;
    toast.style.setProperty('--toast-dur', (duration / 1000) + 's');

    toast.innerHTML =
      '<div class="ipe-toast-icon">' + (icons[type] || icons.info) + '</div>' +
      '<div class="ipe-toast-body"><div class="ipe-toast-title">' + message + '</div></div>' +
      '<button class="ipe-toast-close" title="Dismiss">' +
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>' +
      '</button>';

    container.appendChild(toast);

    var timer = setTimeout(function() { removeToast(toast); }, duration);

    toast.querySelector('.ipe-toast-close').addEventListener('click', function() {
      clearTimeout(timer);
      removeToast(toast);
    });

    // Pause on hover
    toast.addEventListener('mouseenter', function() { clearTimeout(timer); toast.style.animationPlayState = 'paused'; if (toast.querySelector('::after')) {} toast.classList.add('paused'); });
    toast.addEventListener('mouseleave', function() { timer = setTimeout(function() { removeToast(toast); }, 1500); });
  };

  function removeToast(el) {
    if (el.classList.contains('removing')) return;
    el.classList.add('removing');
    el.addEventListener('animationend', function() { el.remove(); });
  }

  // Flush server-queued notifications
  var queued = <?= json_encode($queued) ?>;
  queued.forEach(function(n, i) {
    setTimeout(function() { notify(n.message, n.type, n.duration); }, i * 300);
  });
})();
</script>
<?php
}
