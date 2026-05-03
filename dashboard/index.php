<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$userId = currentUserId();
$user   = getUserById($pdo, $userId);
$wallet = getWalletByUserId($pdo, $userId);
$va     = getVirtualAccountByUserId($pdo, $userId);
$submissions = getUserSubmissions($pdo, $userId, 10);
$transactions = getWalletTransactions($pdo, $userId, 8);

$pStmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id = ? AND status IN ('pending','processing')");
$pStmt->execute([$userId]);
$pendingCount = (int)$pStmt->fetchColumn();

$dStmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id = ? AND status = 'done'");
$dStmt->execute([$userId]);
$doneCount = (int)$dStmt->fetchColumn();

$totalSubs = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE user_id = ?");
$totalSubs->execute([$userId]);
$totalCount = (int)$totalSubs->fetchColumn();

$flash = getFlashMessage();
$firstName = explode(' ', $user['full_name'])[0];
$initials  = strtoupper(mb_substr($firstName, 0, 1)) . strtoupper(mb_substr(explode(' ', $user['full_name'])[1] ?? '', 0, 1));

// Build data for React
$dashData = json_encode([
  'firstName' => $firstName,
  'balance'   => number_format((float)($wallet['balance'] ?? 0), 2),
  'va' => ($va && $va['status'] === 'active' && !empty($va['account_number'])) ? [
    'accountName'   => $va['account_name'] ?? $user['full_name'],
    'accountNumber' => $va['account_number'],
    'bankName'      => $va['bank_name'] ?? 'PalmPay',
  ] : null,
  'stats' => [
    'total'    => $totalCount,
    'pending'  => $pendingCount,
    'done'     => $doneCount,
  ],
  'transactions' => array_map(function($t) {
    return [
      'type'      => $t['type'],
      'status'    => $t['status'],
      'amount'    => number_format((float)$t['amount'], 2),
      'narration' => $t['narration'] ?: $t['reference'],
      'date'      => date('d M, H:i', strtotime($t['created_at'])),
    ];
  }, $transactions),
  'submissions' => array_map(function($s) {
    return [
      'jobType'   => $s['job_type'],
      'status'    => $s['status'],
      'amount'    => number_format((float)$s['amount'], 2),
      'reference' => $s['reference'],
      'date'      => date('d M, H:i', strtotime($s['created_at'])),
    ];
  }, $submissions),
], JSON_HEX_TAG | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Dashboard — <?= SITE_NAME ?></title>
<?php require_once __DIR__ . '/../includes/witech-ui.php'; witechCSS(); ?>
<?php require_once __DIR__ . '/../includes/notifications.php'; notifyCSS(); ?>
</head>
<body class="bg-slate-50 dark:bg-slate-950 min-h-screen">
<div class="flex min-h-screen">
  <?php witechSidebar(); ?>
  <main class="flex-1 lg:ml-64 min-h-screen">
    <?php witechTopbar($initials, 'Dashboard'); ?>
    <?php witechAlerts($flash); ?>
    <div id="dashboard-root" class="p-4 lg:p-6 max-w-[920px]"></div>
  </main>
</div>

<script src="https://unpkg.com/react@18/umd/react.production.min.js" crossorigin></script>
<script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js" crossorigin></script>
<script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>

<script>window.__DASH_DATA__ = <?= $dashData ?>;</script>

<script type="text/babel">
const { useState, useEffect, useRef } = React;
const D = window.__DASH_DATA__;

/* ── Animate on mount hook ── */
function useAnimateIn(delay = 0) {
  const ref = useRef(null);
  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    el.style.opacity = '0';
    el.style.transform = 'translateY(18px)';
    const t = setTimeout(() => {
      el.style.transition = 'opacity .55s cubic-bezier(.16,1,.3,1), transform .55s cubic-bezier(.16,1,.3,1)';
      el.style.opacity = '1';
      el.style.transform = 'translateY(0)';
    }, delay);
    return () => clearTimeout(t);
  }, []);
  return ref;
}

/* ── Copy Button ── */
function CopyBtn({ text, label = 'Copy' }) {
  const [copied, setCopied] = useState(false);
  const copy = () => {
    navigator.clipboard.writeText(text).then(() => {
      setCopied(true);
      setTimeout(() => setCopied(false), 2000);
    });
  };
  return (
    <button onClick={copy}
      className={`flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-[11px] font-semibold transition-all duration-200 whitespace-nowrap backdrop-blur-sm ${
        copied 
          ? 'bg-green-500/25 border border-green-400/30 text-green-200' 
          : 'bg-white/10 border border-white/15 text-white/90 hover:bg-white/20'
      }`}>
      {copied ? (
        <svg className="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><polyline points="20 6 9 17 4 12"/></svg>
      ) : (
        <svg className="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
      )}
      {copied ? 'Copied!' : label}
    </button>
  );
}

/* ── Wallet Card ── */
function WalletCard() {
  const ref = useAnimateIn(100);
  return (
    <div ref={ref} className="relative overflow-hidden rounded-2xl p-6 mb-6 text-white bg-gradient-to-br from-blue-800 via-blue-600 to-blue-400 shadow-xl shadow-blue-500/25">
      {/* Decorative circles */}
      <div className="absolute -top-20 -right-16 w-72 h-72 rounded-full bg-white/[.05] pointer-events-none"/>
      <div className="absolute -bottom-24 -left-12 w-56 h-56 rounded-full bg-white/[.03] pointer-events-none"/>
      
      <div className="relative z-10">
        <div className="flex items-center justify-between mb-4">
          <span className="text-xs text-white/60 font-medium tracking-wide">Available Balance</span>
          <span className="text-[10px] font-bold bg-white/15 backdrop-blur-sm px-3 py-1 rounded-full">Active</span>
        </div>
        <div className="text-[28px] sm:text-[36px] font-black tracking-tight mb-5 truncate">
          <span className="text-xl font-semibold opacity-70 mr-0.5">₦</span>{D.balance}
        </div>

        {D.va ? (
          <div className="bg-white/10 border border-white/12 rounded-xl p-4 backdrop-blur-sm space-y-0">
            {[
              { label: 'ACCOUNT NAME',   value: D.va.accountName,   copyLabel: 'Copy' },
              { label: 'ACCOUNT NUMBER', value: D.va.accountNumber, copyLabel: 'Copy' },
              { label: 'BANK NAME',      value: D.va.bankName,      copyLabel: 'Copy All', copyValue: `${D.va.accountNumber} - ${D.va.bankName} - ${D.va.accountName}` },
            ].map((row, i) => (
              <div key={i} className={`flex items-center justify-between gap-3 py-2.5 ${i > 0 ? 'border-t border-white/8' : ''}`}>
                <div>
                  <div className="text-[10px] text-white/45 font-medium tracking-wider uppercase">{row.label}</div>
                  <div className="text-sm font-bold text-white mt-0.5 tracking-wide">{row.value}</div>
                </div>
                <CopyBtn text={row.copyValue || row.value} label={row.copyLabel} />
              </div>
            ))}
          </div>
        ) : (
          <div className="bg-white/10 border border-white/12 rounded-xl p-4 text-center text-xs text-white/50">
            Virtual account will be generated automatically.
          </div>
        )}
      </div>
    </div>
  );
}

/* ── Stat Card ── */
function StatCard({ icon, value, label, color, delay }) {
  const ref = useAnimateIn(delay);
  const colors = {
    blue:  'bg-blue-50 text-blue-500',
    amber: 'bg-amber-50 text-amber-500',
    green: 'bg-emerald-50 text-emerald-500',
  };
  return (
    <div ref={ref} className="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300">
      <div className={`w-11 h-11 rounded-xl flex items-center justify-center mb-3 ${colors[color]}`}>
        <span dangerouslySetInnerHTML={{ __html: icon }} />
      </div>
      <div className="text-2xl font-extrabold text-slate-800 tracking-tight">{value}</div>
      <div className="text-[11px] text-slate-400 font-medium mt-1">{label}</div>
    </div>
  );
}

/* ── Quick Action ── */
function ActionCard({ href, icon, name, color, delay }) {
  const ref = useAnimateIn(delay);
  const colors = {
    blue:   'bg-blue-50 text-blue-500',
    green:  'bg-emerald-50 text-emerald-500',
    amber:  'bg-amber-50 text-amber-500',
    purple: 'bg-purple-50 text-purple-500',
    teal:   'bg-teal-50 text-teal-500',
    red:    'bg-red-50 text-red-500',
  };
  return (
    <a ref={ref} href={href} className="group bg-white rounded-2xl border border-slate-200/80 p-5 flex flex-col items-center gap-3 shadow-sm hover:shadow-lg hover:-translate-y-1 hover:border-blue-200 transition-all duration-300 no-underline">
      <div className={`w-12 h-12 rounded-xl flex items-center justify-center ${colors[color]} group-hover:scale-110 transition-transform duration-300`}>
        <span dangerouslySetInnerHTML={{ __html: icon }} />
      </div>
      <span className="text-xs font-semibold text-slate-700">{name}</span>
    </a>
  );
}

/* ── Transaction Item ── */
function TxnItem({ data, delay }) {
  const ref = useAnimateIn(delay);
  const isCredit = data.type === 'credit';
  return (
    <div ref={ref} className="bg-white rounded-xl border border-slate-200/80 p-4 flex items-center gap-3 shadow-sm hover:shadow-md hover:-translate-y-px transition-all duration-200">
      <div className={`w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 ${isCredit ? 'bg-emerald-50 text-emerald-500' : 'bg-red-50 text-red-500'}`}>
        {isCredit 
          ? <svg className="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M12 19V5"/><polyline points="5 12 12 5 19 12"/></svg>
          : <svg className="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M12 5v14"/><polyline points="19 12 12 19 5 12"/></svg>
        }
      </div>
      <div className="flex-1 min-w-0">
        <div className="text-[13px] font-semibold text-slate-700 truncate">{data.narration}</div>
        <div className="flex items-center gap-1.5 mt-1">
          <span className={`text-[10px] font-bold px-2 py-0.5 rounded ${isCredit ? 'bg-emerald-50 text-emerald-500' : 'bg-red-50 text-red-500'}`}>{data.type.toUpperCase()}</span>
          <span className={`text-[10px] font-bold px-2 py-0.5 rounded ${data.status === 'success' ? 'bg-emerald-50 text-emerald-500' : data.status === 'pending' ? 'bg-amber-50 text-amber-500' : 'bg-slate-100 text-slate-500'}`}>{data.status.toUpperCase()}</span>
        </div>
      </div>
      <div className="text-right flex-shrink-0">
        <div className={`text-sm font-bold ${isCredit ? 'text-emerald-500' : 'text-red-500'}`}>{isCredit ? '+' : '-'}₦{data.amount}</div>
        <div className="text-[11px] text-slate-400 mt-0.5">{data.date}</div>
      </div>
    </div>
  );
}

/* ── Submission Item ── */
function SubItem({ data, delay }) {
  const ref = useAnimateIn(delay);
  const st = data.status;
  const stColor = st === 'done' ? 'bg-emerald-50 text-emerald-500' : st === 'failed' ? 'bg-red-50 text-red-500' : 'bg-amber-50 text-amber-500';
  const iconColor = st === 'done' ? 'bg-emerald-50 text-emerald-500' : st === 'failed' ? 'bg-red-50 text-red-500' : 'bg-amber-50 text-amber-500';
  return (
    <div ref={ref} className="bg-white rounded-xl border border-slate-200/80 p-4 flex items-center gap-3 shadow-sm hover:shadow-md hover:-translate-y-px transition-all duration-200">
      <div className={`w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 ${iconColor}`}>
        <svg className="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
      </div>
      <div className="flex-1 min-w-0">
        <div className="text-[13px] font-semibold text-slate-700 truncate">{data.reference}</div>
        <div className="flex items-center gap-1.5 mt-1">
          <span className="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-50 text-blue-500">{data.jobType}</span>
          <span className={`text-[10px] font-bold px-2 py-0.5 rounded ${stColor}`}>{st.toUpperCase()}</span>
        </div>
      </div>
      <div className="text-right flex-shrink-0">
        <div className="text-sm font-bold text-red-500">₦{data.amount}</div>
        <div className="text-[11px] text-slate-400 mt-0.5">{data.date}</div>
      </div>
    </div>
  );
}

/* ── Empty State ── */
function EmptyState({ icon, text }) {
  return (
    <div className="text-center py-12 text-slate-400">
      <div className="w-14 h-14 mx-auto mb-3 rounded-full bg-blue-50 flex items-center justify-center">
        <span className="text-blue-400" dangerouslySetInnerHTML={{ __html: icon }} />
      </div>
      <p className="text-sm">{text}</p>
    </div>
  );
}

/* ── Section Header ── */
function SectionBar({ title, href, linkText, delay }) {
  const ref = useAnimateIn(delay);
  return (
    <div ref={ref} className="flex items-center justify-between mb-4">
      <h2 className="text-[15px] font-bold text-slate-800">{title}</h2>
      {href && <a href={href} className="text-xs font-semibold text-blue-500 hover:underline no-underline">{linkText || 'View All →'}</a>}
    </div>
  );
}

/* ── SVG Icons ── */
const icons = {
  doc: '<svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>',
  clock: '<svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
  check: '<svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
  nin: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4"/><path d="M7 12h10"/><path d="M7 16h6"/></svg>',
  bvn: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
  ipe: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
  wallet: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 7H5a2 2 0 0 1 0-4h14"/><path d="M3 7v10a2 2 0 0 0 2 2h16V7"/><path d="M18 12a2 2 0 0 0 0 4h3v-4Z"/></svg>',
  txn: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>',
  results: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>',
  bvnVerify: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
  bvnMod: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>',
  ninMod: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>',
  dob: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/></svg>',
  agentOnboard: '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>',
};

/* ── Dashboard App ── */
function Dashboard() {
  const greetRef = useAnimateIn(0);

  return (
    <div>
      {/* Greeting */}
      <div ref={greetRef} className="mb-6">
        <h1 className="text-xl font-extrabold text-slate-800 mb-1">Welcome back, {D.firstName}</h1>
        <p className="text-sm text-slate-400">Here's your account overview for today.</p>
      </div>

      {/* Wallet */}
      <WalletCard />

      {/* Stats */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-7">
        <StatCard icon={icons.doc}   value={D.stats.total}   label="Total Submissions" color="blue"  delay={250} />
        <StatCard icon={icons.clock} value={D.stats.pending} label="Pending Jobs"       color="amber" delay={310} />
        <StatCard icon={icons.check} value={D.stats.done}    label="Completed"          color="green" delay={370} />
      </div>

      {/* Quick Actions */}
      <SectionBar title="Quick Actions" delay={400} />
      <div className="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-8">
        <ActionCard href="/dashboard/nin-submission.php"        icon={icons.nin}          name="NIN Verification"      color="blue"   delay={430} />
        <ActionCard href="/dashboard/validation-submission.php" icon={icons.bvn}          name="NIN Validation"        color="green"  delay={460} />
        <ActionCard href="/dashboard/ipe-submission.php"        icon={icons.ipe}          name="IPE Clearance"         color="amber"  delay={490} />
        <ActionCard href="/dashboard/bvn-verification.php"      icon={icons.bvnVerify}    name="BVN Verification"      color="purple" delay={520} />
        <ActionCard href="/dashboard/bvn-modification.php"      icon={icons.bvnMod}       name="BVN Modification"      color="teal"   delay={550} />
        <ActionCard href="/dashboard/nin-modification.php"      icon={icons.ninMod}       name="NIN Modification"      color="blue"   delay={580} />
        <ActionCard href="/dashboard/dob-attestation.php"       icon={icons.dob}          name="DOB Attestation"       color="amber"  delay={610} />
        <ActionCard href="/dashboard/bvn-agent-onboarding.php" icon={icons.agentOnboard} name="BVN Agent Onboarding" color="green"  delay={640} />
        <ActionCard href="/dashboard/wallet.php"                icon={icons.wallet}       name="Fund Wallet"           color="purple" delay={670} />
        <ActionCard href="/dashboard/transactions.php"          icon={icons.txn}          name="Transactions"          color="teal"   delay={700} />
        <ActionCard href="/dashboard/results.php"               icon={icons.results}      name="Results"               color="red"    delay={730} />
      </div>

      {/* Recent Transactions */}
      <SectionBar title="Recent Transactions" href="/dashboard/transactions.php" delay={620} />
      <div className="space-y-2.5 mb-8">
        {D.transactions.length === 0 ? (
          <EmptyState icon={icons.txn} text="No transactions yet. Fund your wallet to get started." />
        ) : (
          D.transactions.map((t, i) => <TxnItem key={i} data={t} delay={660 + i * 40} />)
        )}
      </div>

      {/* Recent Submissions */}
      <SectionBar title="Recent Submissions" href="/dashboard/results.php" delay={700} />
      <div className="space-y-2.5 mb-8">
        {D.submissions.length === 0 ? (
          <EmptyState icon={icons.doc} text="No submissions yet. Start verifying documents now." />
        ) : (
          D.submissions.map((s, i) => <SubItem key={i} data={s} delay={740 + i * 40} />)
        )}
      </div>

      {/* Footer */}
      <div className="mt-10 pt-6 border-t border-slate-200 text-center animate-fade-in">
        <p className="text-[11px] text-slate-400"><strong className="text-slate-500">Instant IPE</strong> — Nigeria's trusted platform for NIN verification, IPE clearance, BVN services &amp; document validation.</p>
        <p className="text-[11px] text-slate-400 mt-1">© {new Date().getFullYear()} Instant IPE — All Rights Reserved · <a href="https://instantipe.com.ng" className="text-blue-500 font-semibold no-underline hover:underline">instantipe.com.ng</a></p>
      </div>
    </div>
  );
}

ReactDOM.createRoot(document.getElementById('dashboard-root')).render(<Dashboard />);
</script>

<?php notifyJS(); ?>
<?php witechFooterJS(); ?>
</body>
</html>
