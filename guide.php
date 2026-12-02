<?php
// ============================================================
//  guide.php?m=<slug> — Developer guide tab
//  The production implementation specification every module
//  carries (ported from the prototype, adapted to this stack).
// ============================================================

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$slug = $_GET['m'] ?? '';
$mods = mh_modules();
$mod  = $mods[$slug] ?? null;
$d    = $mod ? mh_guide($slug) : null;
if (!$mod || !$d) {
    header('Location: dashboard.php');
    exit;
}

$group = '';
foreach (mh_groups() as $g => $slugs) {
    if (in_array($slug, $slugs, true)) { $group = $g; break; }
}

$PAGE = ['id' => $slug, 'title' => $mod['label'] . ' — Developer guide', 'js' => [], 'guide_tab' => true];
include __DIR__ . '/includes/layout/header.php';

$steps = function (string $text): string {
    $out = '<ol>';
    foreach (explode('; ', $text) as $t) $out .= '<li>' . e(rtrim($t, '.')) . '.</li>';
    return $out . '</ol>';
};
?>

<div class="devintro">
  <small>PRODUCTION IMPLEMENTATION SPECIFICATION · <?= e(strtoupper($group)) ?></small>
  <h2><?= e($mod['label']) ?></h2>
  <p><?= e($d['overview']) ?></p>
  <span class="tag"><?= e(mh_guide_role($group)) ?></span>
  <span class="tag"><?= empty($mod['page']) ? 'Planned module' : 'Implemented module' ?></span>
</div>

<div class="devgrid">
  <section class="devsection"><h3>01 · Functional overview</h3>
    <p><?= e($mod['goal'] ?? '') ?></p><p><?= e($d['overview']) ?></p></section>
  <section class="devsection"><h3>02 · Required inputs &amp; configuration</h3>
    <p><?= e($d['inputs']) ?></p></section>
  <section class="devsection"><h3>03 · User workflow</h3>
    <?= $steps($d['workflow']) ?></section>
  <section class="devsection"><h3>04 · Expected outputs &amp; handoff</h3>
    <p><?= e($d['outputs']) ?></p></section>
</div>

<h2 class="devheading">Programming summary</h2>

<section class="devsection"><h3>05 · Backend implementation</h3>
  <p><?= e($d['backend']) ?></p>
  <?php if (!empty($mod['workflow'])): ?><p>Production workflow: <?= e($mod['workflow']) ?></p><?php endif; ?>
</section>

<section class="devsection"><h3>06 · MySQL data model</h3>
  <?php if (!empty($mod['entities'])): ?><p><?= e($mod['entities']) ?></p><?php endif; ?>
  <p>Use immutable primary keys, brand_id where scoped, created_at/updated_at, and appropriate
  foreign keys. Store provider IDs and external references separately from internal IDs.
  Define indexes for brand, state and due-time queries. Unique keys enforce idempotency
  (occurrence keys, account/date, post/date).</p>
</section>

<section class="devsection"><h3>07 · REST API contracts</h3>
  <?php if (!empty($mod['api'])): ?>
  <div class="devcode"><?php foreach (explode(';', $mod['api']) as $a): ?><code><?= e(trim($a)) ?></code><?php endforeach; ?></div>
  <?php endif; ?>
  <p>Resolve brand authorization server-side; validate request bodies, return
  <code>{ok, data}</code> / <code>{ok, error}</code>, and require CSRF on every mutation.
  Endpoint names shown as REST verbs map to this app's <code>api/*.php?action=</code> convention.</p>
</section>

<section class="devsection"><h3>08 · Security, permissions &amp; policy</h3>
  <?php if (!empty($mod['checks'])): ?><p><?= e($mod['checks']) ?></p><?php endif; ?>
  <p>Use least-privilege roles, encrypted server-side credentials, audit events, redacted logs
  and explicit approval before regulated or external actions. Treat model output and retrieved
  content as untrusted.</p>
</section>

<section class="devsection"><h3>09 · Acceptance tests</h3>
  <?= $steps($d['tests']) ?>
  <p>Also test unauthorized access, cross-brand isolation, validation errors, concurrency,
  retry behavior and audit traceability.</p>
</section>

<section class="devsection"><h3>10 · Integration &amp; operational requirements</h3>
  <p>PHP 8 + PDO/MySQL on shared hosting (no frameworks, no Composer), cron-driven scheduler
  (<code>cron/scheduler.php</code>, CLI or keyed URL). AI through a provider adapter
  (Claude default, Grok alternate) with encrypted keys; official platform adapters for all
  external actions. Arizona timezone throughout, bounded retries, append-only audit log and
  the server-enforced emergency stop on every outbound path.</p>
</section>

<?php if (empty($mod['page'])): ?>
<div class="banner">
  <strong>Implementation status:</strong> this module is a planned workspace — the specification
  above is its build plan. Its workspace already collects records; the live behavior described
  here arrives when the module is built out.
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/layout/footer.php'; ?>
