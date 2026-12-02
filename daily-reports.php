<?php
// ============================================================
//  daily-reports.php — Daily reports (Growth)
//  Daily channel totals + ranked top posts per channel.
//  Manual entry today; read-only analytics adapters planned.
// ============================================================

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$PAGE = ['id' => 'daily-reports', 'title' => 'Daily reports', 'js' => ['daily-reports.js']];
include __DIR__ . '/includes/layout/header.php';

$mh_metric_inputs = function (string $prefix) {
    foreach ([['views', 'Views / impressions'], ['likes', 'Likes'], ['comments', 'Comments'], ['shares', 'Shares'], ['clicks', 'Clicks']] as [$k, $l]) {
        echo '<div><label>' . e($l) . '</label>'
           . '<input type="number" min="0" step="1" id="' . e($prefix . $k) . '" placeholder="Unavailable" style="width:100%"></div>';
    }
};
?>

<div class="page-head" id="reportsPage" data-brand="<?= e($mh_current_brand) ?>">
  <div>
    <small>Growth</small>
    <h1>Daily reports</h1>
    <p class="muted">Daily counts per channel for the selected Arizona date, and the posts that drove them.
      Dash (—) means unavailable — never an implied zero. Totals are independent of the ranked posts.</p>
  </div>
</div>

<?php if ($mh_current_brand === ''): ?>
<div class="banner">Select a brand workspace (top right) to enter daily reports — channels are brand-scoped.
  With "All brands" you see every brand's channels read-only.</div>
<?php endif; ?>

<div class="panel">
  <div class="row">
    <div><label style="margin-top:0">Report date</label><input type="date" id="rpDate"></div>
    <div><label style="margin-top:0">Rank posts by</label>
      <select id="rpRank">
        <option value="views" selected>Views / impressions</option>
        <option value="likes">Likes</option>
        <option value="comments">Comments</option>
        <option value="shares">Shares</option>
        <option value="clicks">Clicks</option>
      </select>
    </div>
    <div style="align-self:flex-end" class="row">
      <button class="primary" id="btnAddChannel" type="button">Add channel</button>
      <button class="primary" id="btnAddPost" type="button">Add post</button>
      <button id="btnLoadSample" type="button">Load sample data</button>
    </div>
  </div>
</div>

<div class="panel">
  <h2>Channel totals</h2>
  <div class="scroll" id="totalsList"><span class="muted">Loading…</span></div>
</div>

<div id="topPostsArea"></div>

<div class="panel">
  <h2>Automated reporting · planned integration</h2>
  <p class="muted" style="font-size:13px;margin:0">
    Read-only analytics adapters (Meta Insights, LinkedIn, YouTube Analytics, Pinterest, X, Threads)
    will collect the prior day's metrics via the scheduler and fill these tables automatically;
    manual entry stays available for unsupported channels. The AI then analyzes normalized results
    in the Learning lab — see the Developer guide tab for the full specification.
  </p>
</div>

<!-- Modal: add channel -->
<div class="mh-overlay" id="mChannel">
  <div class="mh-modal">
    <div class="mh-modal-head"><span>Add channel</span><button type="button" data-close>✕</button></div>
    <div class="mh-modal-body">
      <div class="form-grid">
        <div><label>Platform / channel name *</label><input id="chTitle" type="text" style="width:100%" placeholder="Instagram" maxlength="100"></div>
        <div><label>Account / handle *</label><input id="chAccount" type="text" style="width:100%" placeholder="@brand" maxlength="255"></div>
      </div>
    </div>
    <div class="mh-modal-footer">
      <button type="button" data-close>Cancel</button>
      <button type="button" class="primary" id="btnSaveChannel">Save channel</button>
    </div>
  </div>
</div>

<!-- Modal: channel totals -->
<div class="mh-overlay" id="mTotals">
  <div class="mh-modal">
    <div class="mh-modal-head"><span id="mTotalsTitle">Channel totals</span><button type="button" data-close>✕</button></div>
    <div class="mh-modal-body">
      <input type="hidden" id="tChannelId">
      <div class="form-grid"><?php $mh_metric_inputs('t_'); ?>
        <div><label>Followers at end of day</label><input type="number" min="0" step="1" id="t_followers" placeholder="Unavailable" style="width:100%"></div>
      </div>
      <p class="hint" style="margin-top:10px">Leave a field blank when the platform doesn't report it — blank stores "unavailable", not zero.</p>
    </div>
    <div class="mh-modal-footer">
      <button type="button" data-close>Cancel</button>
      <button type="button" class="primary" id="btnSaveTotals">Save totals</button>
    </div>
  </div>
</div>

<!-- Modal: post metrics -->
<div class="mh-overlay" id="mRPost">
  <div class="mh-modal">
    <div class="mh-modal-head"><span id="mRPostTitle">Add post</span><button type="button" data-close>✕</button></div>
    <div class="mh-modal-body">
      <input type="hidden" id="pId">
      <label>Channel *</label>
      <select id="pChannel" style="width:100%"></select>
      <label>Post title / caption *</label>
      <input id="pTitle" type="text" style="width:100%" maxlength="500">
      <label>Post URL or external ID *</label>
      <input id="pRef" type="text" style="width:100%" maxlength="190">
      <div class="form-grid" style="margin-top:6px"><?php $mh_metric_inputs('p_'); ?></div>
    </div>
    <div class="mh-modal-footer">
      <button type="button" data-close>Cancel</button>
      <button type="button" class="primary" id="btnSaveRPost">Save post</button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/layout/footer.php'; ?>
