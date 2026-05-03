<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireAdmin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);

// ─── AJAX API ────────────────────────────────────────────────────────────
if (isset($_GET['api'])) {
    header('Content-Type: application/json');

    if (!verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid CSRF token']);
        exit;
    }

    $action = $_GET['api'];

    // Mark selected as processing
    if ($action === 'mark-processing' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $ids = json_decode(file_get_contents('php://input'), true)['ids'] ?? [];
        if (empty($ids)) { echo json_encode(['error' => 'No IDs']); exit; }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("UPDATE submissions SET status = 'processing', updated_at = NOW() WHERE id IN ({$ph}) AND status = 'pending' AND job_type = 'VALIDATION'");
        $stmt->execute(array_map('intval', $ids));
        echo json_encode(['success' => true, 'updated' => $stmt->rowCount()]);
        exit;
    }

    // Save parsed validation results
    if ($action === 'save-results' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data     = json_decode(file_get_contents('php://input'), true);
        $results  = $data['results'] ?? [];
        $markDone = $data['mark_done'] ?? false;

        if (empty($results)) { echo json_encode(['error' => 'No results']); exit; }

        $saved = 0; $errors = [];

        foreach ($results as $r) {
            $trackId    = trim($r['tracking_id'] ?? '');
            $subId      = (int)($r['submission_id'] ?? 0);
            $statusRaw  = strtolower(trim($r['status'] ?? ''));
            $reply      = trim($r['reply'] ?? '');
            $photoBatch = trim($r['photo_batch'] ?? '');
            $price      = (float)($r['price'] ?? 0);

            if (empty($trackId) && $subId < 1) { $errors[] = 'Empty tracking ID'; continue; }

            // Find submission: by ID, then reference, then NIN in copied_text
            $sub = null;
            if ($subId > 0) {
                $stmt = $pdo->prepare("SELECT id, user_id FROM submissions WHERE id = ? AND job_type = 'VALIDATION' LIMIT 1");
                $stmt->execute([$subId]);
                $sub = $stmt->fetch();
            }
            if (!$sub && $trackId) {
                $stmt = $pdo->prepare("SELECT id, user_id FROM submissions WHERE reference = ? AND job_type = 'VALIDATION' LIMIT 1");
                $stmt->execute([$trackId]);
                $sub = $stmt->fetch();
            }
            if (!$sub && $trackId) {
                $stmt = $pdo->prepare("SELECT id, user_id FROM submissions WHERE job_type = 'VALIDATION' AND status IN ('pending','processing') AND copied_text LIKE ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute(['%' . $trackId . '%']);
                $sub = $stmt->fetch();
            }

            if (!$sub) { $errors[] = "No match: {$trackId}"; continue; }

            $dbStatus = 'done';
            if (in_array($statusRaw, ['failed','fail','error','rejected','not found','invalid'])) $dbStatus = 'failed';
            elseif (in_array($statusRaw, ['processing','pending','in-progress','queued'])) $dbStatus = 'processing';
            $finalStatus = $markDone ? $dbStatus : 'processing';

            $adminResult = json_encode([
                'reply'        => $reply,
                'photo_batch'  => $photoBatch,
                'price'        => $price,
                'processed_by' => $user['full_name'],
                'processed_at' => date('Y-m-d H:i:s'),
            ]);

            $stmt = $pdo->prepare('UPDATE submissions SET status = ?, admin_result = ?, admin_note = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$finalStatus, $adminResult, $reply, $sub['id']]);

            $stmt = $pdo->prepare('SELECT id FROM results WHERE submission_id = ? LIMIT 1');
            $stmt->execute([$sub['id']]);
            $existing = $stmt->fetch();

            if ($existing) {
                $stmt = $pdo->prepare('UPDATE results SET result_text = ?, status = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$reply, 'delivered', $existing['id']]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO results (submission_id, user_id, result_text, status) VALUES (?, ?, ?, ?)');
                $stmt->execute([$sub['id'], $sub['user_id'], $reply, 'delivered']);
            }
            $saved++;
        }

        echo json_encode(['success' => true, 'saved' => $saved, 'errors' => $errors]);
        exit;
    }

    echo json_encode(['error' => 'Unknown action']);
    exit;
}

// ─── PAGE DATA ───────────────────────────────────────────────────────────
$pendingJobs = $pdo->query("
    SELECT s.*, u.full_name AS submitted_by, u.email AS user_email
    FROM submissions s JOIN users u ON u.id = s.user_id
    WHERE s.job_type = 'VALIDATION' AND s.status IN ('pending','processing')
    ORDER BY s.created_at DESC
")->fetchAll();

$processedJobs = $pdo->query("
    SELECT s.*, u.full_name AS submitted_by, u.email AS user_email,
           r.result_text, r.result_file
    FROM submissions s JOIN users u ON u.id = s.user_id
    LEFT JOIN results r ON r.submission_id = s.id
    WHERE s.job_type = 'VALIDATION' AND s.status IN ('done','failed')
    ORDER BY s.updated_at DESC LIMIT 500
")->fetchAll();

$stats = $pdo->query("
    SELECT
        SUM(CASE WHEN status='pending'    THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN status='processing' THEN 1 ELSE 0 END) AS processing_count,
        SUM(CASE WHEN status='done'       THEN 1 ELSE 0 END) AS done_count,
        SUM(CASE WHEN status='failed'     THEN 1 ELSE 0 END) AS failed_count,
        COUNT(*) AS total_count,
        COALESCE(SUM(amount),0) AS total_revenue
    FROM submissions WHERE job_type = 'VALIDATION'
")->fetch();

$firstName = explode(' ', $user['full_name'])[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Bulk Validation - <?= SITE_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
    --bg:#F0F2F5;--card:#fff;
    --navy:#0B0F3B;--navy-h:#1E2356;--navy-bg:#EEF0FF;
    --green:#00C853;--green-d:#00A544;--green-bg:#ECFDF5;
    --amber:#F59E0B;--amber-bg:#FFF7ED;
    --red:#EF4444;--red-bg:#FEF2F2;
    --blue:#3B82F6;--blue-bg:#EEF2FF;
    --indigo:#6366F1;--purple:#8B5CF6;--teal:#14B8A6;
    --text:#1A1D3F;--text-s:#6B7280;--text-m:#9CA3AF;--border:#E5E7EB;
    --sh:0 1px 3px rgba(0,0,0,.06),0 1px 2px rgba(0,0,0,.04);
    --sh-md:0 4px 12px rgba(0,0,0,.07);
    --sh-lg:0 10px 25px rgba(0,0,0,.1);
    --r:12px;--r-sm:8px;--r-lg:16px;
    --font:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
}
html{font-size:16px;scroll-behavior:smooth}
body{font-family:var(--font);background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased;min-height:100vh;line-height:1.5}
.wrap{max-width:1320px;margin:0 auto;padding:1.5rem 2rem}

/* ── Top Bar ── */
.topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:1.75rem;flex-wrap:wrap;gap:1rem}
.topbar-l{display:flex;align-items:center;gap:1rem}
.top-logo{width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#6366F1,#8B5CF6);display:flex;align-items:center;justify-content:center;box-shadow:var(--sh-md)}
.top-logo svg{width:22px;height:22px;fill:none;stroke:#fff;stroke-width:2.2}
.top-info h1{font-size:1.4rem;font-weight:800;color:var(--text);letter-spacing:-.03em;line-height:1.2}
.top-info p{font-size:.78rem;color:var(--text-s);font-weight:500}
.topbar-r{display:flex;align-items:center;gap:.65rem}
.top-badge{background:var(--purple);color:#fff;padding:.4rem .85rem;border-radius:20px;font-size:.72rem;font-weight:600;display:inline-flex;align-items:center;gap:.35rem}
.top-badge svg{width:14px;height:14px}
.top-btn{padding:.5rem .85rem;background:var(--card);border:1.5px solid var(--border);border-radius:var(--r-sm);font-size:.78rem;font-weight:600;color:var(--text-s);text-decoration:none;font-family:var(--font);display:inline-flex;align-items:center;gap:.35rem;transition:all .15s;cursor:pointer}
.top-btn:hover{border-color:var(--navy);color:var(--navy);transform:translateY(-1px)}
.top-btn svg{width:14px;height:14px}

/* ── Summary ── */
.summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:.85rem;margin-bottom:1.75rem}
.s-card{background:var(--card);border-radius:var(--r);padding:1.1rem 1.2rem;box-shadow:var(--sh);border:1px solid var(--border);position:relative;overflow:hidden;transition:transform .15s,box-shadow .15s}
.s-card:hover{transform:translateY(-2px);box-shadow:var(--sh-md)}
.s-card::after{content:'';position:absolute;top:0;left:0;right:0;height:3px;border-radius:3px 3px 0 0}
.s-card.pending::after{background:var(--amber)}.s-card.processing::after{background:var(--blue)}
.s-card.done::after{background:var(--green)}.s-card.failed::after{background:var(--red)}
.s-card.total::after{background:var(--purple)}.s-card.rev::after{background:var(--navy)}
.s-num{font-size:1.65rem;font-weight:800;color:var(--text);line-height:1;letter-spacing:-.02em}
.s-lbl{font-size:.67rem;font-weight:600;color:var(--text-m);text-transform:uppercase;letter-spacing:.5px;margin-top:.3rem}
.s-ico{position:absolute;top:.85rem;right:1rem;width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center}
.s-ico svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.s-ico.pending{background:var(--amber-bg);color:var(--amber)}.s-ico.processing{background:var(--blue-bg);color:var(--blue)}
.s-ico.done{background:var(--green-bg);color:var(--green-d)}.s-ico.failed{background:var(--red-bg);color:var(--red)}
.s-ico.total{background:#F3E8FF;color:var(--purple)}.s-ico.rev{background:var(--navy-bg);color:var(--navy)}

/* ── Card ── */
.card{background:var(--card);border-radius:var(--r-lg);box-shadow:var(--sh);border:1px solid var(--border);margin-bottom:1.5rem;overflow:hidden}
.card-head{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.5rem;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:.65rem}
.card-title{font-size:1rem;font-weight:700;color:var(--text);display:flex;align-items:center;gap:.5rem}
.card-title svg{width:20px;height:20px;stroke:currentColor;fill:none;stroke-width:2}
.badge{font-size:.62rem;font-weight:700;padding:.18rem .5rem;border-radius:4px;display:inline-block}
.badge-amber{background:var(--amber-bg);color:var(--amber)}.badge-green{background:var(--green-bg);color:var(--green-d)}
.card-ctrls{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}

/* ── Buttons ── */
.btn{padding:.48rem .8rem;border-radius:var(--r-sm);font-size:.73rem;font-weight:600;font-family:var(--font);cursor:pointer;border:1.5px solid transparent;display:inline-flex;align-items:center;gap:.3rem;text-decoration:none;white-space:nowrap;transition:all .15s}
.btn svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.btn-navy{background:var(--navy);color:#fff;border-color:var(--navy)}.btn-navy:hover{background:var(--navy-h);transform:translateY(-1px);box-shadow:var(--sh-md)}
.btn-green{background:var(--green-d);color:#fff;border-color:var(--green-d)}.btn-green:hover{background:var(--green);transform:translateY(-1px)}
.btn-out{background:var(--card);color:var(--text-s);border-color:var(--border)}.btn-out:hover{border-color:var(--navy);color:var(--navy)}
.btn-amber{background:var(--amber);color:#fff;border-color:var(--amber)}.btn-amber:hover{background:#D97706}
.btn-purple{background:var(--purple);color:#fff;border-color:var(--purple)}.btn-purple:hover{background:#7C3AED;transform:translateY(-1px)}
.btn:disabled{opacity:.4;cursor:not-allowed;transform:none!important}

/* ── Inputs ── */
.sinput{padding:.48rem .7rem;border:1.5px solid var(--border);border-radius:var(--r-sm);font-size:.73rem;font-family:var(--font);background:var(--card);color:var(--text);outline:none;transition:border .15s;min-width:150px}
.sinput:focus{border-color:var(--blue);box-shadow:0 0 0 3px rgba(59,130,246,.08)}
.sselect{padding:.48rem .6rem;padding-right:1.7rem;border:1.5px solid var(--border);border-radius:var(--r-sm);font-size:.73rem;font-family:var(--font);background:var(--card);color:var(--text);outline:none;cursor:pointer;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 24 24' fill='none' stroke='%239CA3AF' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right .55rem center}

/* ── Tables ── */
.tscroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
.tbl{width:100%;border-collapse:collapse;min-width:860px}
.tbl th{background:#F9FAFB;padding:.65rem .7rem;font-size:.62rem;font-weight:700;color:var(--text-s);text-transform:uppercase;letter-spacing:.5px;text-align:left;white-space:nowrap;border-bottom:1.5px solid var(--border);position:sticky;top:0;z-index:1}
.tbl td{padding:.55rem .7rem;font-size:.76rem;color:var(--text);border-bottom:1px solid #F3F4F6;white-space:nowrap;vertical-align:middle}
.tbl tbody tr{transition:background .1s}.tbl tbody tr:hover{background:#F9FAFB}
.tbl tbody tr:last-child td{border-bottom:none}
.tbl th:first-child,.tbl td:first-child{width:38px;text-align:center}
.t-sn{font-weight:600;color:var(--text-m);font-size:.7rem}
.t-ref{font-weight:600;color:var(--indigo);font-size:.7rem;cursor:pointer}.t-ref:hover{text-decoration:underline}
.t-mono{font-family:'SF Mono','Consolas','Courier New',monospace;font-size:.72rem;font-weight:600;letter-spacing:.3px;color:var(--text)}
.t-user{font-size:.7rem;color:var(--text-s)}
.t-date{font-size:.66rem;color:var(--text-m)}
.t-amt{font-weight:700;color:var(--text);font-size:.74rem}
.t-status{font-size:.58rem;font-weight:700;padding:.18rem .5rem;border-radius:4px;text-transform:uppercase;display:inline-block}
.t-status.pending{background:var(--amber-bg);color:var(--amber)}.t-status.processing{background:var(--blue-bg);color:var(--blue)}
.t-status.done{background:var(--green-bg);color:var(--green-d)}.t-status.failed{background:var(--red-bg);color:var(--red)}
.t-reply{max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.7rem;color:var(--text-s)}
.vbtn{padding:.25rem .5rem;background:var(--purple);color:#fff;border:none;border-radius:6px;font-size:.6rem;font-weight:700;font-family:var(--font);cursor:pointer;display:inline-flex;align-items:center;gap:.2rem;transition:all .15s}
.vbtn:hover{background:#7C3AED;transform:translateY(-1px)}
.vbtn svg{width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2}
.cbx{width:16px;height:16px;accent-color:var(--purple);cursor:pointer;border-radius:3px}

/* ── Toolbar ── */
.toolbar{padding:.7rem 1.5rem;display:flex;gap:.4rem;flex-wrap:wrap;border-bottom:1px solid var(--border);align-items:center}
.toolbar-sep{width:1px;height:24px;background:var(--border);margin:0 .25rem}

/* ── Pagination ── */
.tfoot{display:flex;align-items:center;justify-content:space-between;padding:.7rem 1.25rem;border-top:1px solid var(--border);flex-wrap:wrap;gap:.4rem}
.tfoot-info{font-size:.7rem;color:var(--text-m);font-weight:500}
.tpages{display:flex;gap:.2rem}
.pgb{width:28px;height:28px;border-radius:6px;border:1.5px solid var(--border);background:var(--card);color:var(--text-s);font-size:.7rem;font-weight:600;font-family:var(--font);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .1s}
.pgb:hover{border-color:var(--purple);color:var(--purple)}.pgb.on{background:var(--purple);border-color:var(--purple);color:#fff}.pgb:disabled{opacity:.3;cursor:not-allowed}

/* ── Empty ── */
.t-empty{text-align:center;padding:2.5rem 1rem}
.t-empty-ico{width:50px;height:50px;margin:0 auto .7rem;border-radius:50%;background:var(--bg);display:flex;align-items:center;justify-content:center;color:var(--text-m)}
.t-empty-ico svg{width:22px;height:22px;stroke:currentColor;fill:none;stroke-width:1.5}
.t-empty p{font-size:.8rem;color:var(--text-m)}

/* ── Paste ── */
.paste-wrap{padding:1.5rem}
.paste-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem}
.paste-lbl{display:block;font-size:.78rem;font-weight:700;color:var(--text);margin-bottom:.45rem}
.paste-hint{font-size:.68rem;color:var(--text-m);line-height:1.6;margin-bottom:.65rem}
.paste-hint code{background:#F3F4F6;padding:.1rem .35rem;border-radius:3px;font-size:.64rem;font-family:'SF Mono','Consolas',monospace;color:var(--indigo)}
.paste-ta{width:100%;min-height:220px;max-height:400px;padding:.75rem;background:var(--bg);border:1.5px solid var(--border);border-radius:var(--r-sm);color:var(--text);font-size:.76rem;font-family:'SF Mono','Consolas','Courier New',monospace;line-height:1.7;resize:vertical;outline:none;transition:border .15s,box-shadow .15s}
.paste-ta:focus{border-color:var(--purple);box-shadow:0 0 0 3px rgba(99,102,241,.08)}
.paste-ta::placeholder{font-family:var(--font);color:var(--text-m);font-size:.73rem}
.paste-acts{display:flex;gap:.4rem;margin-top:.65rem;flex-wrap:wrap}
.paste-stats{display:flex;gap:.85rem;margin-top:.55rem;flex-wrap:wrap}
.ps{font-size:.68rem;font-weight:600;display:flex;align-items:center;gap:.25rem}
.ps-dot{width:8px;height:8px;border-radius:50%;display:inline-block}
.ps-dot.matched{background:var(--green-d)}.ps-dot.unmatched{background:var(--red)}
.ps-dot.dup{background:var(--amber)}.ps-dot.invalid{background:var(--text-m)}.ps-dot.total{background:var(--purple)}

/* ── Preview ── */
.pv-wrap{margin-top:.75rem;max-height:360px;overflow-y:auto;border:1.5px solid var(--border);border-radius:var(--r-sm)}
.pvtbl{width:100%;border-collapse:collapse;min-width:600px}
.pvtbl th{background:#F9FAFB;padding:.45rem .55rem;font-size:.58rem;font-weight:700;color:var(--text-s);text-transform:uppercase;letter-spacing:.4px;text-align:left;white-space:nowrap;border-bottom:1.5px solid var(--border);position:sticky;top:0;z-index:1}
.pvtbl td{padding:.4rem .55rem;font-size:.7rem;color:var(--text);border-bottom:1px solid #F3F4F6;white-space:nowrap}
.m-badge{font-size:.56rem;font-weight:700;padding:.14rem .38rem;border-radius:4px;text-transform:uppercase}
.m-badge.matched{background:var(--green-bg);color:var(--green-d)}.m-badge.unmatched{background:var(--red-bg);color:var(--red)}
.m-badge.duplicate{background:var(--amber-bg);color:var(--amber)}.m-badge.invalid{background:#F3F4F6;color:var(--text-m)}
.pv-empty{text-align:center;padding:3rem 1rem;color:var(--text-m);font-size:.8rem}
.pv-empty svg{display:block;margin:0 auto .5rem;width:38px;height:38px;stroke:currentColor;fill:none;stroke-width:1.5}

/* ── Modal ── */
.modal-bg{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(11,15,59,.5);backdrop-filter:blur(4px);z-index:9998;display:none;align-items:center;justify-content:center;opacity:0;transition:opacity .2s;padding:1rem}
.modal-bg.show{display:flex;opacity:1}
.modal-box{background:var(--card);border-radius:var(--r-lg);width:100%;max-width:540px;max-height:85vh;overflow-y:auto;box-shadow:var(--sh-lg);transform:translateY(20px);transition:transform .25s}
.modal-bg.show .modal-box{transform:translateY(0)}
.modal-top{display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.25rem;border-bottom:1px solid var(--border);position:sticky;top:0;background:var(--card);z-index:1;border-radius:var(--r-lg) var(--r-lg) 0 0}
.modal-title{font-size:.92rem;font-weight:700;color:var(--text)}
.modal-x{width:32px;height:32px;border-radius:50%;border:1.5px solid var(--border);background:var(--card);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-s);transition:all .12s}
.modal-x:hover{border-color:#ccc;background:var(--bg);color:var(--text)}
.modal-x svg{width:16px;height:16px}
.modal-body{padding:1.25rem}
.d-row{display:flex;justify-content:space-between;align-items:flex-start;padding:.5rem 0;border-bottom:1px solid #F3F4F6}.d-row:last-child{border-bottom:none}
.d-lbl{font-size:.68rem;font-weight:600;color:var(--text-m);text-transform:uppercase;letter-spacing:.3px;flex-shrink:0}
.d-val{font-size:.76rem;font-weight:600;color:var(--text);text-align:right;word-break:break-all;max-width:62%}
.d-result{margin-top:.6rem;padding:.75rem;background:var(--bg);border-radius:var(--r-sm);font-size:.73rem;color:var(--text-s);line-height:1.6;white-space:pre-wrap;word-break:break-word;max-height:200px;overflow-y:auto;border:1px solid var(--border)}
.modal-foot{padding:.75rem 1.25rem 1.25rem;display:flex;gap:.5rem}.modal-foot .btn{flex:1;justify-content:center}

/* ── Toast ── */
.toast{position:fixed;top:1.25rem;right:1.25rem;z-index:9999;padding:.6rem 1.1rem;border-radius:var(--r-sm);font-size:.76rem;font-weight:600;pointer-events:none;transition:transform .3s ease,opacity .3s ease;box-shadow:var(--sh-lg);transform:translateX(120%);opacity:0;max-width:380px;display:flex;align-items:center;gap:.4rem}
.toast.show{transform:translateX(0);opacity:1}
.toast svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.toast-s{background:var(--green-d);color:#fff}.toast-e{background:var(--red);color:#fff}
.toast-i{background:var(--purple);color:#fff}.toast-w{background:var(--amber);color:#fff}

@media(max-width:960px){.paste-grid{grid-template-columns:1fr}.summary{grid-template-columns:repeat(auto-fit,minmax(140px,1fr))}}
@media(max-width:640px){.wrap{padding:1rem}.topbar-l h1{font-size:1.15rem}.card-head{padding:.85rem 1rem}.toolbar{padding:.6rem 1rem}.paste-wrap{padding:1rem}}
</style>
</head>
<body>

<div class="toast" id="toastEl"></div>

<div class="wrap">

    <!-- ═══════ TOP BAR ═══════ -->
    <div class="topbar">
        <div class="topbar-l">
            <div class="top-logo">
                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div class="top-info">
                <h1>Bulk Validation Processing</h1>
                <p>Copy pending NIN validations, process externally, paste results back</p>
            </div>
        </div>
        <div class="topbar-r">
            <span class="top-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                NIN Validation
            </span>
            <a href="/dashboard/admin-bulk.php" class="top-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 12l2 2 4-4"/></svg>
                All Bulk Jobs
            </a>
            <a href="/admin/index.php" class="top-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Admin Home
            </a>
        </div>
    </div>

    <!-- ═══════ SUMMARY ═══════ -->
    <div class="summary">
        <div class="s-card pending">
            <div class="s-num"><?= (int)$stats['pending_count'] ?></div>
            <div class="s-lbl">Pending</div>
            <div class="s-ico pending"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
        </div>
        <div class="s-card processing">
            <div class="s-num"><?= (int)$stats['processing_count'] ?></div>
            <div class="s-lbl">Processing</div>
            <div class="s-ico processing"><svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg></div>
        </div>
        <div class="s-card done">
            <div class="s-num"><?= (int)$stats['done_count'] ?></div>
            <div class="s-lbl">Completed</div>
            <div class="s-ico done"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
        </div>
        <div class="s-card failed">
            <div class="s-num"><?= (int)$stats['failed_count'] ?></div>
            <div class="s-lbl">Failed</div>
            <div class="s-ico failed"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
        </div>
        <div class="s-card total">
            <div class="s-num"><?= (int)$stats['total_count'] ?></div>
            <div class="s-lbl">Total Validations</div>
            <div class="s-ico total"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
        </div>
        <div class="s-card rev">
            <div class="s-num">&#8358;<?= number_format((float)$stats['total_revenue']) ?></div>
            <div class="s-lbl">Revenue</div>
            <div class="s-ico rev"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
        </div>
    </div>

    <!-- ═══════ SECTION 1: PENDING NIN VALIDATIONS ═══════ -->
    <div class="card">
        <div class="card-head">
            <div class="card-title">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Pending NIN Validations
                <span class="badge badge-amber"><?= count($pendingJobs) ?> jobs</span>
            </div>
            <div class="card-ctrls">
                <input class="sinput" type="text" id="pSearch" placeholder="Search NIN, reference, user...">
                <select class="sselect" id="pStatusFilter">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                </select>
            </div>
        </div>

        <div class="toolbar">
            <button class="btn btn-purple" id="copySelBtn" disabled>
                <svg viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                Copy Selected NINs
            </button>
            <button class="btn btn-purple" id="copyAllBtn">
                <svg viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                Copy All Pending NINs
            </button>
            <button class="btn btn-out" id="exportPendBtn">
                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </button>
            <div class="toolbar-sep"></div>
            <button class="btn btn-amber" id="markProcBtn" disabled>
                <svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                Mark Processing
            </button>
        </div>

        <div class="tscroll">
            <table class="tbl" id="pendTbl">
                <thead>
                    <tr>
                        <th><input type="checkbox" class="cbx" id="selAllPend"></th>
                        <th>S/N</th>
                        <th>Tracking ID</th>
                        <th>NIN Number</th>
                        <th>Submitted By</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody id="pendBody">
<?php if (empty($pendingJobs)): ?>
                    <tr class="erow"><td colspan="8">
                        <div class="t-empty">
                            <div class="t-empty-ico"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                            <p>No pending NIN validation submissions</p>
                        </div>
                    </td></tr>
<?php else:
    $sn = 0;
    foreach ($pendingJobs as $j):
        $sn++;
        $inp = json_decode($j['full_input'], true) ?: [];
        $ninVal = $inp['nin'] ?? $inp['entry'] ?? '-';
?>
                    <tr data-id="<?= (int)$j['id'] ?>"
                        data-ref="<?= sanitize($j['reference']) ?>"
                        data-nin="<?= sanitize($ninVal) ?>"
                        data-status="<?= sanitize($j['status']) ?>"
                        data-search="<?= sanitize(strtolower($j['reference'] . ' ' . $ninVal . ' ' . ($j['submitted_by'] ?? '') . ' ' . ($j['user_email'] ?? ''))) ?>">
                        <td><input type="checkbox" class="cbx rcb" value="<?= (int)$j['id'] ?>"></td>
                        <td class="t-sn"><?= $sn ?></td>
                        <td class="t-ref" title="Click to copy" onclick="copyText('<?= sanitize($j['reference']) ?>')"><?= sanitize($j['reference']) ?></td>
                        <td class="t-mono"><?= sanitize($ninVal) ?></td>
                        <td class="t-user"><?= sanitize($j['submitted_by'] ?? 'Unknown') ?></td>
                        <td><span class="t-status <?= sanitize($j['status']) ?>"><?= ucfirst(sanitize($j['status'])) ?></span></td>
                        <td class="t-amt">&#8358;<?= number_format((float)$j['amount'], 2) ?></td>
                        <td class="t-date"><?= date('M d, Y H:i', strtotime($j['created_at'])) ?></td>
                    </tr>
<?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

<?php if (!empty($pendingJobs)): ?>
        <div class="tfoot">
            <span class="tfoot-info" id="pendInfo"></span>
            <div class="tpages" id="pendPages"></div>
        </div>
<?php endif; ?>
    </div>

    <!-- ═══════ SECTION 2: PASTE RESULTS ═══════ -->
    <div class="card">
        <div class="card-head">
            <div class="card-title">
                <svg viewBox="0 0 24 24"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/></svg>
                Paste Processed Results
            </div>
        </div>
        <div class="paste-wrap">
            <div class="paste-grid">
                <div>
                    <label class="paste-lbl">Paste Processed Results (Per Line)</label>
                    <div class="paste-hint">
                        Format: <code>TrackingID|Status|Reply|PhotoBatchNumber|Price</code><br>
                        <strong>TrackingID</strong> = the VAL_XXXXX reference <em>or</em> the 11-digit NIN number.<br>
                        Example:<br>
                        <code>VAL_A1B2C3D4_171...|Success|Verified OK|PB00123|300</code><br>
                        <code>12345678901|Failed|No record found||300</code>
                    </div>
                    <textarea class="paste-ta" id="pasteTa" placeholder="Paste your processed validation results here, one per line...&#10;&#10;TrackingID|Status|Reply|PhotoBatchNumber|Price"></textarea>
                    <div class="paste-acts">
                        <button class="btn btn-purple" id="parseBtn">
                            <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                            Parse Results
                        </button>
                        <button class="btn btn-out" id="clearPasteBtn">
                            <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            Clear
                        </button>
                    </div>
                    <div class="paste-stats" id="pStats" style="display:none">
                        <span class="ps"><span class="ps-dot total"></span> Total: <strong id="stTotal">0</strong></span>
                        <span class="ps"><span class="ps-dot matched"></span> Matched: <strong id="stMatch">0</strong></span>
                        <span class="ps"><span class="ps-dot unmatched"></span> Unmatched: <strong id="stUnmatch">0</strong></span>
                        <span class="ps"><span class="ps-dot dup"></span> Duplicate: <strong id="stDup">0</strong></span>
                        <span class="ps"><span class="ps-dot invalid"></span> Invalid: <strong id="stInv">0</strong></span>
                    </div>
                </div>
                <div>
                    <label class="paste-lbl">Parsed Preview</label>
                    <div class="pv-wrap" id="pvWrap" style="display:none">
                        <div class="tscroll">
                            <table class="pvtbl">
                                <thead>
                                    <tr>
                                        <th>S/N</th>
                                        <th>Tracking ID</th>
                                        <th>Status</th>
                                        <th>Reply</th>
                                        <th>Photo Batch</th>
                                        <th>Price</th>
                                        <th>Match</th>
                                    </tr>
                                </thead>
                                <tbody id="pvBody"></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="pv-empty" id="pvEmpty">
                        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Paste validation results and click &ldquo;Parse&rdquo; to preview
                    </div>
                    <div class="paste-acts" id="saveActs" style="display:none;margin-top:.65rem">
                        <button class="btn btn-green" id="saveBtn">
                            <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            Save Results
                        </button>
                        <button class="btn btn-purple" id="saveDoneBtn">
                            <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                            Save &amp; Mark Completed
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════ SECTION 3: PROCESSED RESULTS ═══════ -->
    <div class="card">
        <div class="card-head">
            <div class="card-title">
                <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                Processed Validation Results
                <span class="badge badge-green"><?= count($processedJobs) ?></span>
            </div>
            <div class="card-ctrls">
                <input class="sinput" type="text" id="dSearch" placeholder="Search...">
                <select class="sselect" id="dStatusFilter">
                    <option value="">All Status</option>
                    <option value="done">Completed</option>
                    <option value="failed">Failed</option>
                </select>
                <button class="btn btn-out" id="exportDoneBtn">
                    <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Export CSV
                </button>
            </div>
        </div>

        <div class="tscroll">
            <table class="tbl" id="doneTbl">
                <thead>
                    <tr>
                        <th>S/N</th>
                        <th>Tracking ID</th>
                        <th>Photo Batch</th>
                        <th>NIN Number</th>
                        <th>Status</th>
                        <th>Reply</th>
                        <th>Price</th>
                        <th>View Validation</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody id="doneBody">
<?php if (empty($processedJobs)): ?>
                    <tr class="erow"><td colspan="9">
                        <div class="t-empty">
                            <div class="t-empty-ico"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
                            <p>No processed validation results yet</p>
                        </div>
                    </td></tr>
<?php else:
    $sn2 = 0;
    foreach ($processedJobs as $p):
        $sn2++;
        $inp2 = json_decode($p['full_input'], true) ?: [];
        $ninVal2 = $inp2['nin'] ?? $inp2['entry'] ?? '-';
        $adminRes  = json_decode($p['admin_result'] ?? '{}', true) ?: [];
        $replyText = $p['result_text'] ?? $p['admin_note'] ?? '';
        $photoBatch2 = $adminRes['photo_batch'] ?? '';
        $processedBy2 = $adminRes['processed_by'] ?? '';
        $processedAt2 = $adminRes['processed_at'] ?? $p['updated_at'];
        $priceVal2 = $adminRes['price'] ?? $p['amount'];
?>
                    <tr data-status="<?= sanitize($p['status']) ?>"
                        data-search="<?= sanitize(strtolower($p['reference'] . ' ' . $ninVal2 . ' ' . $photoBatch2 . ' ' . ($p['submitted_by'] ?? '') . ' ' . $replyText)) ?>">
                        <td class="t-sn"><?= $sn2 ?></td>
                        <td class="t-ref" title="Click to copy" onclick="copyText('<?= sanitize($p['reference']) ?>')"><?= sanitize($p['reference']) ?></td>
                        <td class="t-mono" style="color:var(--purple)"><?= $photoBatch2 ? sanitize($photoBatch2) : '<span style="color:var(--text-m)">—</span>' ?></td>
                        <td class="t-mono"><?= sanitize($ninVal2) ?></td>
                        <td><span class="t-status <?= sanitize($p['status']) ?>"><?= ucfirst(sanitize($p['status'])) ?></span></td>
                        <td class="t-reply" title="<?= sanitize($replyText) ?>"><?= $replyText ? sanitize(mb_substr($replyText, 0, 40)) . (mb_strlen($replyText) > 40 ? '...' : '') : '<span style="color:var(--text-m)">—</span>' ?></td>
                        <td class="t-amt">&#8358;<?= number_format((float)$priceVal2, 2) ?></td>
                        <td>
                            <button class="vbtn"
                                data-ref="<?= sanitize($p['reference']) ?>"
                                data-nin="<?= sanitize($ninVal2) ?>"
                                data-user="<?= sanitize($p['submitted_by'] ?? '') ?>"
                                data-email="<?= sanitize($p['user_email'] ?? '') ?>"
                                data-status="<?= sanitize($p['status']) ?>"
                                data-reply="<?= htmlspecialchars($replyText, ENT_QUOTES, 'UTF-8') ?>"
                                data-photo="<?= sanitize($photoBatch2) ?>"
                                data-price="<?= number_format((float)$priceVal2, 2) ?>"
                                data-admin-result="<?= htmlspecialchars($p['admin_result'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                data-submitted="<?= date('M d, Y H:i', strtotime($p['created_at'])) ?>"
                                data-processed="<?= date('M d, Y H:i', strtotime($processedAt2)) ?>"
                                data-processed-by="<?= sanitize($processedBy2) ?>"
                                data-file="<?= sanitize($p['result_file'] ?? '') ?>">
                                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                View
                            </button>
                        </td>
                        <td class="t-date"><?= date('M d, Y H:i', strtotime($processedAt2)) ?></td>
                    </tr>
<?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

<?php if (!empty($processedJobs)): ?>
        <div class="tfoot">
            <span class="tfoot-info" id="doneInfo"></span>
            <div class="tpages" id="donePages"></div>
        </div>
<?php endif; ?>
    </div>
</div>

<!-- ═══════ DETAIL MODAL ═══════ -->
<div class="modal-bg" id="modal">
    <div class="modal-box">
        <div class="modal-top">
            <span class="modal-title">Validation Details</span>
            <button class="modal-x" onclick="closeModal()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body" id="mBody"></div>
        <div class="modal-foot">
            <button class="btn btn-purple" onclick="closeModal()">Close</button>
        </div>
    </div>
</div>

<script>
var CSRF='<?= csrfToken() ?>';

/* ═══════ UTILITIES ═══════ */
function esc(s){if(!s)return'';var d=document.createElement('div');d.appendChild(document.createTextNode(s));return d.innerHTML}

function toast(msg,type){
    var t=document.getElementById('toastEl'),cls={success:'toast-s',error:'toast-e',info:'toast-i',warning:'toast-w'},
    icons={success:'<svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
           error:'<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
           info:'<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
           warning:'<svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'};
    t.innerHTML=(icons[type]||icons.info)+' '+esc(msg);
    t.className='toast '+(cls[type]||'toast-i')+' show';
    clearTimeout(t._tid);t._tid=setTimeout(function(){t.classList.remove('show')},3500);
}

function copyText(text){
    if(navigator.clipboard){navigator.clipboard.writeText(text).then(function(){toast('Copied!','success')});}
    else{var ta=document.createElement('textarea');ta.value=text;ta.style.cssText='position:fixed;top:-9999px';document.body.appendChild(ta);ta.select();document.execCommand('copy');document.body.removeChild(ta);toast('Copied!','success');}
}

function api(action,data){
    return fetch('?api='+action,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF},body:JSON.stringify(data)}).then(function(r){return r.json()});
}

function dlCSV(csv,name){
    var b=new Blob([csv],{type:'text/csv;charset=utf-8;'}),l=document.createElement('a');
    l.href=URL.createObjectURL(b);l.download=name;l.click();URL.revokeObjectURL(l.href);toast('CSV exported','success');
}

/* ═══════ TABLE MANAGER ═══════ */
function TM(o){
    var rows=document.querySelectorAll('#'+o.body+' tr:not(.erow)'),pp=o.pp||15,pg=1;
    function run(){
        var q=o.search?o.search.value.toLowerCase().trim():'',
            fv=(o.filters||[]).map(function(f){return{el:f.el,a:f.a,v:f.el.value}}),vis=[];
        rows.forEach(function(r){
            var ok=true;
            if(q&&(r.getAttribute('data-search')||'').indexOf(q)===-1)ok=false;
            fv.forEach(function(f){if(f.v&&r.getAttribute(f.a)!==f.v)ok=false});
            if(ok)vis.push(r);r.style.display='none';
        });
        var tp=Math.max(1,Math.ceil(vis.length/pp));
        if(pg>tp)pg=tp;
        var s=(pg-1)*pp,e=s+pp;
        for(var i=s;i<e&&i<vis.length;i++)vis[i].style.display='';
        if(o.info)o.info.textContent=vis.length===0?'No results':'Showing '+(s+1)+'\u2013'+Math.min(e,vis.length)+' of '+vis.length;
        if(o.pages){
            o.pages.innerHTML='';
            if(tp>1){
                pb(o.pages,'\u2039',pg>1,function(){pg--;run()});
                for(var p=1;p<=tp;p++)(function(x){pb(o.pages,x,true,function(){pg=x;run()},x===pg)})(p);
                pb(o.pages,'\u203A',pg<tp,function(){pg++;run()});
            }
        }
    }
    function pb(par,lbl,en,fn,act){
        var b=document.createElement('button');b.className='pgb'+(act?' on':'');b.textContent=lbl;b.disabled=!en;if(en)b.onclick=fn;par.appendChild(b);
    }
    if(o.search)o.search.addEventListener('input',function(){pg=1;run()});
    (o.filters||[]).forEach(function(f){f.el.addEventListener('change',function(){pg=1;run()})});
    run();
}

/* ═══════ SECTION 1: PENDING ═══════ */
(function(){
    var selAll=document.getElementById('selAllPend'),
        copySelBtn=document.getElementById('copySelBtn'),
        copyAllBtn=document.getElementById('copyAllBtn'),
        markBtn=document.getElementById('markProcBtn'),
        exportBtn=document.getElementById('exportPendBtn');

    function getSel(){return Array.from(document.querySelectorAll('#pendBody .rcb:checked'))}
    function upBtns(){var n=getSel().length;copySelBtn.disabled=n===0;markBtn.disabled=n===0;}

    if(selAll)selAll.addEventListener('change',function(){
        var c=this.checked;
        document.querySelectorAll('#pendBody tr:not(.erow)').forEach(function(r){
            if(r.style.display!=='none'){var cb=r.querySelector('.rcb');if(cb)cb.checked=c;}
        });upBtns();
    });
    document.querySelectorAll('#pendBody .rcb').forEach(function(cb){cb.addEventListener('change',upBtns)});

    // Copy just NIN values, one per line
    copySelBtn.addEventListener('click',function(){
        var nins=getSel().map(function(cb){return cb.closest('tr').dataset.nin});
        if(!nins.length)return toast('No rows selected','warning');
        copyText(nins.join('\n'));
        toast(nins.length+' NIN(s) copied','success');
    });

    copyAllBtn.addEventListener('click',function(){
        var all=Array.from(document.querySelectorAll('#pendBody tr:not(.erow)')).filter(function(r){
            return r.dataset.status==='pending'||r.dataset.status==='processing';
        });
        if(!all.length)return toast('No pending entries','warning');
        var nins=all.map(function(r){return r.dataset.nin});
        copyText(nins.join('\n'));
        toast(nins.length+' NIN(s) copied','success');
    });

    markBtn.addEventListener('click',function(){
        var ids=getSel().map(function(cb){return parseInt(cb.value)});
        if(!ids.length)return;
        if(!confirm('Mark '+ids.length+' validation(s) as Processing?'))return;
        markBtn.disabled=true;
        api('mark-processing',{ids:ids}).then(function(res){
            if(res.success){toast(res.updated+' marked as processing','success');setTimeout(function(){location.reload()},1200);}
            else{toast(res.error||'Failed','error');markBtn.disabled=false;}
        }).catch(function(){toast('Network error','error');markBtn.disabled=false;});
    });

    exportBtn.addEventListener('click',function(){
        var rows=Array.from(document.querySelectorAll('#pendBody tr:not(.erow)'));
        if(!rows.length)return toast('No data','warning');
        var csv='Tracking ID,NIN Number,Submitted By,Status,Amount,Date\n';
        rows.forEach(function(r){
            var c=r.querySelectorAll('td');
            csv+=[r.dataset.ref,r.dataset.nin,c[4]?c[4].textContent.trim():'',r.dataset.status,c[6]?c[6].textContent.trim():'',c[7]?c[7].textContent.trim():''].map(function(v){return'"'+(v||'').replace(/"/g,'""')+'"'}).join(',')+'\n';
        });
        dlCSV(csv,'pending_validations.csv');
    });

    new TM({
        body:'pendBody',search:document.getElementById('pSearch'),
        filters:[{el:document.getElementById('pStatusFilter'),a:'data-status'}],
        info:document.getElementById('pendInfo'),pages:document.getElementById('pendPages'),pp:15
    });
})();

/* ═══════ SECTION 2: PASTE & PARSE ═══════ */
var parsed=[];
(function(){
    var ta=document.getElementById('pasteTa'),
        parseBtn=document.getElementById('parseBtn'),
        clearBtn=document.getElementById('clearPasteBtn'),
        pvWrap=document.getElementById('pvWrap'),pvEmpty=document.getElementById('pvEmpty'),
        pvBody=document.getElementById('pvBody'),
        statsDiv=document.getElementById('pStats'),saveDiv=document.getElementById('saveActs');

    // Build lookup: by reference AND by NIN
    var refMap={},ninMap={};
    document.querySelectorAll('#pendBody tr:not(.erow)').forEach(function(r){
        var id=parseInt(r.dataset.id),ref=r.dataset.ref,nin=r.dataset.nin;
        refMap[ref]={id:id,nin:nin,ref:ref};
        if(nin&&nin!=='-'&&!ninMap[nin])ninMap[nin]={id:id,nin:nin,ref:ref};
    });

    parseBtn.addEventListener('click',function(){
        var raw=ta.value.trim();
        if(!raw)return toast('Paste results first','warning');

        var lines=raw.split('\n').filter(function(l){return l.trim()!==''}),
            seen={},matched=0,unmatched=0,invalid=0,dups=0;
        parsed=[];

        lines.forEach(function(line,i){
            var parts=line.split('|').map(function(p){return p.trim()});
            if(parts.length<2){
                parsed.push({sn:i+1,raw:line,state:'invalid',tracking_id:'',status:'',reply:'',photo_batch:'',price:'',submission_id:0});
                invalid++;return;
            }

            var tid=parts[0]||'',st=parts[1]||'',re=parts[2]||'',ph=parts[3]||'',pr=parts[4]||'';
            var state='unmatched',match=null;

            if(!tid){state='invalid';invalid++;}
            else if(seen[tid]){state='duplicate';dups++;}
            else{
                match=refMap[tid]||ninMap[tid]||null;
                if(match){state='matched';matched++;}
                else{unmatched++;}
            }
            seen[tid]=true;

            parsed.push({
                sn:i+1,tracking_id:tid,status:st,reply:re,photo_batch:ph,price:pr,
                state:state,submission_id:match?match.id:0,matched_ref:match?match.ref:'',
                matched_nin:match?match.nin:'',raw:line
            });
        });

        pvBody.innerHTML='';
        parsed.forEach(function(r){
            var stCls=r.status.toLowerCase();
            if(stCls==='success'||stCls==='done'||stCls==='completed')stCls='done';
            else if(stCls==='failed'||stCls==='fail'||stCls==='error')stCls='failed';
            else stCls='processing';

            var tr=document.createElement('tr');
            tr.innerHTML=
                '<td class="t-sn">'+r.sn+'</td>'+
                '<td style="font-size:.66rem;font-weight:600;color:var(--indigo)">'+esc(r.tracking_id||r.raw.substring(0,25))+'</td>'+
                '<td><span class="t-status '+stCls+'">'+esc(r.status||'-')+'</span></td>'+
                '<td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;font-size:.68rem">'+esc(r.reply||'-')+'</td>'+
                '<td style="font-size:.68rem;color:var(--purple);font-weight:600">'+esc(r.photo_batch||'-')+'</td>'+
                '<td style="font-size:.68rem">'+esc(r.price||'-')+'</td>'+
                '<td><span class="m-badge '+r.state+'">'+r.state.charAt(0).toUpperCase()+r.state.slice(1)+'</span></td>';
            pvBody.appendChild(tr);
        });

        pvWrap.style.display='';pvEmpty.style.display='none';statsDiv.style.display='';
        document.getElementById('stTotal').textContent=parsed.length;
        document.getElementById('stMatch').textContent=matched;
        document.getElementById('stUnmatch').textContent=unmatched;
        document.getElementById('stDup').textContent=dups;
        document.getElementById('stInv').textContent=invalid;
        saveDiv.style.display=matched>0?'':'none';
        toast('Parsed '+parsed.length+' lines: '+matched+' matched',matched>0?'success':'warning');
    });

    clearBtn.addEventListener('click',function(){
        ta.value='';pvBody.innerHTML='';pvWrap.style.display='none';pvEmpty.style.display='';
        statsDiv.style.display='none';saveDiv.style.display='none';parsed=[];
    });

    document.getElementById('saveBtn').addEventListener('click',function(){saveR(false)});
    document.getElementById('saveDoneBtn').addEventListener('click',function(){saveR(true)});

    function saveR(markDone){
        var matchedOnly=parsed.filter(function(r){return r.state==='matched'});
        if(!matchedOnly.length)return toast('No matched results to save','error');
        if(!confirm('Save '+matchedOnly.length+' validation result(s)'+(markDone?' and mark completed':'')+'?'))return;

        var btns=document.querySelectorAll('#saveActs .btn');
        btns.forEach(function(b){b.disabled=true});

        api('save-results',{results:matchedOnly,mark_done:markDone}).then(function(res){
            if(res.success){
                var msg=res.saved+' result(s) saved';
                if(res.errors&&res.errors.length)msg+=', '+res.errors.length+' errors';
                toast(msg,res.saved>0?'success':'warning');
                setTimeout(function(){location.reload()},1500);
            }else{
                toast(res.error||'Failed','error');btns.forEach(function(b){b.disabled=false});
            }
        }).catch(function(){toast('Network error','error');btns.forEach(function(b){b.disabled=false})});
    }
})();

/* ═══════ SECTION 3: PROCESSED TABLE ═══════ */
(function(){
    new TM({
        body:'doneBody',search:document.getElementById('dSearch'),
        filters:[{el:document.getElementById('dStatusFilter'),a:'data-status'}],
        info:document.getElementById('doneInfo'),pages:document.getElementById('donePages'),pp:15
    });

    document.querySelectorAll('#doneBody .vbtn').forEach(function(b){
        b.addEventListener('click',function(){openModal(this.dataset)});
    });

    document.getElementById('exportDoneBtn').addEventListener('click',function(){
        var rows=Array.from(document.querySelectorAll('#doneBody tr:not(.erow)'));
        if(!rows.length)return toast('No data','warning');
        var csv='Tracking ID,Photo Batch,NIN Number,Status,Reply,Price,Date\n';
        rows.forEach(function(r){
            var c=r.querySelectorAll('td');
            csv+=[c[1]?c[1].textContent.trim():'',c[2]?c[2].textContent.trim():'',c[3]?c[3].textContent.trim():'',c[4]?c[4].textContent.trim():'',c[5]?c[5].textContent.trim():'',c[6]?c[6].textContent.trim():'',c[8]?c[8].textContent.trim():''].map(function(v){return'"'+(v||'').replace(/"/g,'""')+'"'}).join(',')+'\n';
        });
        dlCSV(csv,'processed_validations.csv');
    });
})();

/* ═══════ MODAL ═══════ */
function openModal(d){
    var h='';
    h+=dr('Tracking ID','<span style="color:var(--indigo);font-weight:700">'+esc(d.ref)+'</span>');
    h+=dr('NIN Number','<span style="font-family:monospace;font-weight:700;font-size:.85rem;letter-spacing:.5px">'+esc(d.nin)+'</span>');
    if(d.photo)h+=dr('Photo Batch','<span style="color:var(--purple);font-weight:700">'+esc(d.photo)+'</span>');
    h+=dr('Status','<span class="t-status '+esc(d.status)+'">'+esc(d.status.charAt(0).toUpperCase()+d.status.slice(1))+'</span>');
    h+=dr('Price','\u20A6'+esc(d.price));
    h+=dr('Submitted By',esc(d.user)+(d.email?' <span style="color:var(--text-m);font-size:.68rem">('+esc(d.email)+')</span>':''));
    h+=dr('Submitted',esc(d.submitted));
    h+=dr('Processed',esc(d.processed));
    if(d.processedBy)h+=dr('Processed By',esc(d.processedBy));

    var reply=d.reply||'';
    if(reply){
        h+='<div style="margin-top:.65rem"><span class="d-lbl" style="display:block;margin-bottom:.3rem">Reply / Result</span><div class="d-result">'+esc(reply)+'</div></div>';
    }

    if(d.adminResult&&d.adminResult!=='{}'){
        try{
            var raw=JSON.parse(d.adminResult);
            h+='<div style="margin-top:.65rem"><span class="d-lbl" style="display:block;margin-bottom:.3rem">Raw Result Data</span><div class="d-result">'+esc(JSON.stringify(raw,null,2))+'</div></div>';
        }catch(e){}
    }

    if(d.file){
        h+='<div style="margin-top:.75rem;text-align:center"><a href="/uploads/results/'+encodeURIComponent(d.file)+'" class="btn btn-green" target="_blank" rel="noopener" style="text-decoration:none"><svg viewBox="0 0 24 24" width="14" height="14"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> Download File</a></div>';
    }

    document.getElementById('mBody').innerHTML=h;
    document.getElementById('modal').classList.add('show');
    document.body.style.overflow='hidden';
}

function dr(l,v){return'<div class="d-row"><span class="d-lbl">'+l+'</span><span class="d-val">'+v+'</span></div>'}
function closeModal(){document.getElementById('modal').classList.remove('show');document.body.style.overflow=''}
document.getElementById('modal').addEventListener('click',function(e){if(e.target===this)closeModal()});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeModal()});
</script>
</body>
</html>
