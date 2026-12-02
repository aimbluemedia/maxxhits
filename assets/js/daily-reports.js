/* ============================================================
   daily-reports.js — Daily reports page
   ============================================================ */
(function () {
  'use strict';

  const page = document.getElementById('reportsPage');
  if (!page) return;
  const HAS_BRAND = page.dataset.brand !== '';
  const METRICS = ['views', 'likes', 'comments', 'shares', 'clicks'];
  const LABELS = { views: 'Views / impressions', likes: 'Likes', comments: 'Comments', shares: 'Shares', clicks: 'Clicks' };

  let data = { channels: [], totals: [], posts: [] };
  let rank = 'views';

  const fmt = function (n) { return n == null ? '—' : Number(n).toLocaleString('en-US'); };
  const curDate = function () { return document.getElementById('rpDate').value; };

  function azToday() {
    return new Intl.DateTimeFormat('en-CA', {
      timeZone: 'America/Phoenix', year: 'numeric', month: '2-digit', day: '2-digit'
    }).format(new Date());
  }

  async function load() {
    try { data = await MH.api('reports', { action: 'overview', date: curDate() }); }
    catch (e) { MH.toast(e.message, 'err'); return; }
    renderTotals();
    renderTopPosts();
  }

  function totalFor(channelId) {
    return data.totals.find(function (t) { return t.channel_id === channelId; }) || {};
  }

  function renderTotals() {
    const el = document.getElementById('totalsList');
    if (!data.channels.length) {
      el.innerHTML = '<div class="empty">' +
        (HAS_BRAND ? 'No channels yet — add the accounts you report on.' : 'No channels anywhere yet. Select a brand to add one.') +
        '</div>';
      return;
    }
    el.innerHTML =
      '<table><thead><tr><th>Channel</th><th>Source</th>' +
      METRICS.map(function (k) { return '<th>' + LABELS[k] + '</th>'; }).join('') +
      '<th>Followers</th><th></th></tr></thead><tbody>' +
      data.channels.map(function (c) {
        const t = totalFor(c.id);
        return '<tr>' +
          '<td><strong>' + MH.esc(c.title) + '</strong><br><small class="muted">' + MH.esc(c.account) + ' · ' + MH.esc(c.brand_name) + '</small></td>' +
          '<td style="font-size:12px">' + MH.esc(t.source || 'Not entered') + '</td>' +
          METRICS.map(function (k) { return '<td>' + fmt(t[k]) + '</td>'; }).join('') +
          '<td>' + fmt(t.followers) + '</td>' +
          '<td style="text-align:right;white-space:nowrap">' +
            '<button data-totals="' + MH.esc(c.id) + '">Edit totals</button> ' +
            '<button data-addpost="' + MH.esc(c.id) + '">Add post</button> ' +
            '<button class="danger" data-delch="' + MH.esc(c.id) + '">Delete</button>' +
          '</td></tr>';
      }).join('') + '</tbody></table>';

    el.querySelectorAll('[data-totals]').forEach(function (b) {
      b.addEventListener('click', function () { openTotals(b.dataset.totals); });
    });
    el.querySelectorAll('[data-addpost]').forEach(function (b) {
      b.addEventListener('click', function () { openPost(null, b.dataset.addpost); });
    });
    el.querySelectorAll('[data-delch]').forEach(function (b) {
      b.addEventListener('click', async function () {
        const c = data.channels.find(function (x) { return x.id === b.dataset.delch; });
        if (!await MH.confirm('Delete channel "' + (c ? c.title + ' · ' + c.account : '') + '" and ALL of its daily records?', 'Delete')) return;
        try {
          await MH.api('reports', { action: 'delete_channel', id: b.dataset.delch }, 'POST');
          MH.toast('Channel deleted.');
          load();
        } catch (e) { MH.toast(e.message, 'err'); }
      });
    });
  }

  function renderTopPosts() {
    const area = document.getElementById('topPostsArea');
    area.innerHTML = data.channels.map(function (c) {
      const rows = data.posts
        .filter(function (p) { return p.channel_id === c.id; })
        .sort(function (a, b) { return (b[rank] == null ? -1 : +b[rank]) - (a[rank] == null ? -1 : +a[rank]); });
      return '<div class="panel"><h2>' + MH.esc(c.title) + ' · Top posts by ' + LABELS[rank] + '</h2>' +
        '<div class="scroll">' +
        (rows.length
          ? '<table><thead><tr><th>Rank</th><th>Post</th><th>Source</th>' +
            METRICS.map(function (k) { return '<th>' + LABELS[k] + '</th>'; }).join('') +
            '<th></th></tr></thead><tbody>' +
            rows.map(function (p, i) {
              return '<tr><td>' + (p[rank] == null ? '—' : String(i + 1)) + '</td>' +
                '<td><strong>' + MH.esc(p.title) + '</strong><br><small class="muted">' + MH.esc(p.ref) + '</small></td>' +
                '<td style="font-size:12px">' + MH.esc(p.source) + '</td>' +
                METRICS.map(function (k) { return '<td>' + fmt(p[k]) + '</td>'; }).join('') +
                '<td style="text-align:right;white-space:nowrap">' +
                  '<button data-editpost="' + MH.esc(p.id) + '">Edit</button> ' +
                  '<button class="danger" data-delpost="' + MH.esc(p.id) + '">Delete</button></td></tr>';
            }).join('') + '</tbody></table>'
          : '<div class="empty">No posts recorded for this date.</div>') +
        '</div></div>';
    }).join('');

    area.querySelectorAll('[data-editpost]').forEach(function (b) {
      b.addEventListener('click', function () { openPost(b.dataset.editpost, null); });
    });
    area.querySelectorAll('[data-delpost]').forEach(function (b) {
      b.addEventListener('click', async function () {
        if (!await MH.confirm('Delete this daily post record?', 'Delete')) return;
        try {
          await MH.api('reports', { action: 'delete_post', id: b.dataset.delpost }, 'POST');
          load();
        } catch (e) { MH.toast(e.message, 'err'); }
      });
    });
  }

  // ── Modals ────────────────────────────────────────────────

  function openTotals(channelId) {
    const c = data.channels.find(function (x) { return x.id === channelId; });
    const t = totalFor(channelId);
    document.getElementById('mTotalsTitle').textContent =
      'Channel totals · ' + (c ? c.title + ' · ' + c.account : '') + ' · ' + curDate();
    document.getElementById('tChannelId').value = channelId;
    METRICS.forEach(function (k) {
      document.getElementById('t_' + k).value = t[k] == null ? '' : t[k];
    });
    document.getElementById('t_followers').value = t.followers == null ? '' : t.followers;
    MH.openModal('mTotals');
  }

  async function saveTotals() {
    const payload = { action: 'save_day', channel_id: document.getElementById('tChannelId').value, date: curDate() };
    METRICS.forEach(function (k) { payload[k] = document.getElementById('t_' + k).value.trim(); });
    payload.followers = document.getElementById('t_followers').value.trim();
    try {
      await MH.api('reports', payload, 'POST');
      MH.closeModal('mTotals');
      MH.toast('Totals saved for ' + curDate() + '.');
      load();
    } catch (e) { MH.toast(e.message, 'err'); }
  }

  function openPost(postId, channelId) {
    if (!data.channels.length) { MH.toast('Add a channel first.', 'err'); return; }
    const p = postId ? data.posts.find(function (x) { return x.id === postId; }) : null;
    document.getElementById('mRPostTitle').textContent = p ? 'Edit post counts' : 'Add post · ' + curDate();
    document.getElementById('pId').value = p ? p.id : '';
    document.getElementById('pChannel').innerHTML = data.channels.map(function (c) {
      return '<option value="' + MH.esc(c.id) + '">' + MH.esc(c.title + ' · ' + c.account) + '</option>';
    }).join('');
    document.getElementById('pChannel').value = p ? p.channel_id : (channelId || data.channels[0].id);
    document.getElementById('pTitle').value = p ? p.title : '';
    document.getElementById('pRef').value = p ? p.ref : '';
    METRICS.forEach(function (k) {
      document.getElementById('p_' + k).value = p && p[k] != null ? p[k] : '';
    });
    MH.openModal('mRPost');
  }

  async function savePost() {
    const payload = {
      action: 'save_post',
      id: document.getElementById('pId').value || null,
      channel_id: document.getElementById('pChannel').value,
      date: curDate(),
      title: document.getElementById('pTitle').value.trim(),
      ref: document.getElementById('pRef').value.trim()
    };
    METRICS.forEach(function (k) { payload[k] = document.getElementById('p_' + k).value.trim(); });
    if (!payload.title || !payload.ref) { MH.toast('Post title and URL/ID are required.', 'err'); return; }
    try {
      await MH.api('reports', payload, 'POST');
      MH.closeModal('mRPost');
      MH.toast('Post saved.');
      load();
    } catch (e) { MH.toast(e.message, 'err'); }
  }

  async function saveChannel() {
    const payload = {
      action: 'save_channel',
      title: document.getElementById('chTitle').value.trim(),
      account: document.getElementById('chAccount').value.trim()
    };
    if (!payload.title || !payload.account) { MH.toast('Channel name and account are required.', 'err'); return; }
    try {
      await MH.api('reports', payload, 'POST');
      MH.closeModal('mChannel');
      MH.toast('Channel added.');
      load();
    } catch (e) { MH.toast(e.message, 'err'); }
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('rpDate').value = azToday();
    document.getElementById('rpDate').addEventListener('change', function () { if (this.value) load(); });
    document.getElementById('rpRank').addEventListener('change', function () { rank = this.value; renderTopPosts(); });
    document.getElementById('btnAddChannel').addEventListener('click', function () {
      if (!HAS_BRAND) { MH.toast('Select a brand workspace first (top right).', 'err'); return; }
      document.getElementById('chTitle').value = '';
      document.getElementById('chAccount').value = '';
      MH.openModal('mChannel');
    });
    document.getElementById('btnAddPost').addEventListener('click', function () { openPost(null, null); });
    document.getElementById('btnLoadSample').addEventListener('click', async function () {
      if (!HAS_BRAND) { MH.toast('Select a brand workspace first (top right).', 'err'); return; }
      const yes = await MH.confirm(
        'Add illustrative sample channels and metrics for ' + curDate() + '? ' +
        'Rows are tagged "Sample" and existing entries are preserved.', 'Load sample');
      if (!yes) return;
      try {
        await MH.api('reports', { action: 'load_sample', date: curDate() }, 'POST');
        MH.toast('Sample data loaded for ' + curDate() + '.');
        load();
      } catch (e) { MH.toast(e.message, 'err'); }
    });
    document.getElementById('btnSaveChannel').addEventListener('click', saveChannel);
    document.getElementById('btnSaveTotals').addEventListener('click', saveTotals);
    document.getElementById('btnSaveRPost').addEventListener('click', savePost);
    load();
  });
})();
