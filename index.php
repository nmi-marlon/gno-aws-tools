<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AWS Admin Tools</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
  body { background:#f4f6f9; }
  .sidebar { min-height:100vh; background:#1a1a2e; color:#eee; width:230px; flex-shrink:0; }
  .sidebar .nav-link { color:#aaa; border-radius:6px; }
  .sidebar .nav-link.active, .sidebar .nav-link:hover { color:#fff; background:#16213e; }
  .sidebar h5 { color:#e94560; }
  pre { background:#1e1e1e; color:#d4d4d4; padding:12px; border-radius:6px; max-height:380px; overflow:auto; font-size:12px; }
  .list-item { cursor:pointer; }
  .list-item:hover { background:#e9f0ff; }
  .list-item.active { background:#dce8ff; font-weight:600; }
  #toast-container { position:fixed; bottom:20px; right:20px; z-index:9999; min-width:260px; }
  .conn-badge { font-size:10px; }
</style>
</head>
<body>
<div class="d-flex">

  <!-- Sidebar -->
  <div class="sidebar p-3 d-flex flex-column gap-1">
    <h5 class="mb-3">⚙ AWS Tools</h5>
    <a class="nav-link active" href="#" data-tab="dashboard">📊 Dashboard</a>
    <a class="nav-link" href="#" data-tab="sqs">📨 SQS</a>
    <a class="nav-link" href="#" data-tab="ssm">🔑 SSM</a>
    <hr class="border-secondary">
    <a class="nav-link secret-nav" href="#" data-tab="connections" style="display:none">🔌 Connections</a>
  </div>

  <!-- Main -->
  <div class="flex-grow-1 p-4" style="min-width:0">

    <!-- ── SQS Panel ── -->
    <div id="panel-sqs" style="display:none">
      <div class="d-flex align-items-center gap-3 mb-3">
        <h4 class="mb-0">SQS</h4>
        <select class="form-select form-select-sm w-auto" id="sqs-conn-select">
          <option value="">— select connection —</option>
        </select>
        <input class="form-control form-control-sm w-auto" id="queue-prefix" placeholder="Prefix filter (optional)" style="width:200px!important">
        <button class="btn btn-sm btn-primary" id="btn-list-queues">Refresh Queues</button>
      </div>
      <div class="row g-3">
        <div class="col-md-4">
          <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              Queues <span class="badge bg-secondary" id="queue-count"></span>
            </div>
            <div class="p-2 border-bottom">
              <input class="form-control form-control-sm" id="queue-search" placeholder="Filter queues...">
            </div>
            <ul class="list-group list-group-flush" id="queue-list" style="max-height:480px;overflow-y:auto">
              <li class="list-group-item text-muted small">Select a connection and click Refresh</li>
            </ul>
          </div>
        </div>
        <div class="col-md-8">
          <div class="card mb-3">
            <div class="card-header">Queue Actions</div>
            <div class="card-body">
              <input class="form-control mb-1" id="selected-queue" placeholder="Queue URL (click queue or type manually)">
              <div class="mb-2"><small class="text-muted" id="selected-queue-count"></small></div>
              <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-sm btn-outline-secondary" id="btn-get-attrs">Attributes</button>
                <button class="btn btn-sm btn-outline-info" id="btn-receive">Receive Messages</button>
                <button class="btn btn-sm btn-outline-danger" id="btn-purge">Purge</button>
              </div>
            </div>
          </div>
          <div class="card mb-3">
            <div class="card-header">Send Message</div>
            <div class="card-body">
              <textarea class="form-control mb-2" id="msg-body" rows="3" placeholder="Message body (JSON or plain text)"></textarea>
              <button class="btn btn-sm btn-success" id="btn-send-msg">Send</button>
            </div>
          </div>
          <div class="card" id="messages-card" style="display:none">
            <div class="card-header">Received Messages</div>
            <ul class="list-group list-group-flush" id="messages-list"></ul>
          </div>
        </div>
      </div>
      <div class="mt-3"><label class="fw-bold small">Response</label><pre id="sqs-output">—</pre></div>
    </div>

    <!-- ── SSM Panel ── -->
    <div id="panel-ssm" style="display:none">
      <div class="d-flex align-items-center gap-3 mb-3">
        <h4 class="mb-0">SSM Parameter Store</h4>
        <select class="form-select form-select-sm w-auto" id="ssm-conn-select">
          <option value="">— select connection —</option>
        </select>
      </div>
      <div class="row g-3">
        <div class="col-md-5">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              Parameters
              <div class="input-group input-group-sm" style="width:auto">
                <input class="form-control" id="ssm-path" value="/" style="width:120px">
                <button class="btn btn-primary" id="btn-list-params">Browse</button>
              </div>
            </div>
            <ul class="list-group list-group-flush" id="param-list" style="max-height:420px;overflow:auto">
              <li class="list-group-item text-muted small">Select a connection and browse</li>
            </ul>
          </div>
        </div>
        <div class="col-md-7">
          <div class="card">
            <div class="card-header">Parameter Detail</div>
            <div class="card-body">
              <input class="form-control mb-2" id="param-name" placeholder="/path/to/param">
              <textarea class="form-control mb-2" id="param-value" rows="4" placeholder="Value"></textarea>
              <select class="form-select mb-2" id="param-type">
                <option>String</option><option>StringList</option><option>SecureString</option>
              </select>
              <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-secondary" id="btn-get-param">Get</button>
                <button class="btn btn-sm btn-success" id="btn-put-param">Save</button>
                <button class="btn btn-sm btn-danger" id="btn-del-param">Delete</button>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="mt-3"><label class="fw-bold small">Response</label><pre id="ssm-output">—</pre></div>
    </div>

    <!-- ── Dashboard Panel ── -->
    <div id="panel-dashboard">
      <div class="d-flex align-items-center gap-3 mb-2">
        <h4 class="mb-0">📊 Queue Health Dashboard</h4>
        <select class="form-select form-select-sm w-auto" id="dash-conn-select">
          <option value="">— select connection —</option>
        </select>
        <input class="form-control form-control-sm" id="dash-prefix" placeholder="Prefix (e.g. gno_)" style="width:180px">
        <button class="btn btn-sm btn-primary" id="btn-dash-scan">Scan Queues</button>
        <span class="text-muted small" id="dash-status"></span>
      </div>

      <!-- Non-tech notes -->
      <div class="alert alert-info py-2 mb-3 small">
        <strong>📖 How to read this table (for non-technical users):</strong><br>
        <b>Messages Available</b> — jobs waiting to be processed. High numbers mean the system is behind. <br>
        <b>In-Flight</b> — jobs currently being processed right now. Normal to see some. <br>
        <b>Oldest Message</b> — how long the oldest waiting job has been sitting. If this is hours/days, something may be broken. <br>
        <b>Status</b> — 🟢 Healthy (empty or draining normally) &nbsp; 🟡 Warning (messages building up) &nbsp; 🔴 Critical (very backed up or stale messages).
      </div>

      <div class="mb-2 d-flex gap-2 align-items-center">
        <input class="form-control form-control-sm w-auto" id="dash-filter" placeholder="Filter by name…" style="width:220px">
        <span class="text-muted small" id="dash-count"></span>
      </div>

      <div class="table-responsive">
        <table class="table table-sm table-hover table-bordered bg-white" id="dash-table">
          <thead class="table-dark">
            <tr>
              <th class="sortable" data-col="name" style="cursor:pointer">Queue ▲</th>
              <th class="sortable text-end" data-col="available" style="cursor:pointer">Available ⇅</th>
              <th class="sortable text-end" data-col="inflight" style="cursor:pointer">In-Flight ⇅</th>
              <th class="sortable text-end" data-col="age" style="cursor:pointer">Oldest Msg ⇅</th>
              <th class="text-center">Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="dash-tbody">
            <tr><td colspan="6" class="text-muted text-center">Select a connection and click Scan</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ── Connections Panel ── -->
    <div id="panel-connections" style="display:none">
      <h4 class="mb-3">Connections Manager</h4>
      <div class="row g-4">

        <!-- SQS Connections -->
        <div class="col-md-6">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span>📨 SQS Connections</span>
              <button class="btn btn-sm btn-success" onclick="openConnForm('sqs')">+ Add</button>
            </div>
            <ul class="list-group list-group-flush" id="sqs-conn-list"></ul>
          </div>
        </div>

        <!-- SSM Connections -->
        <div class="col-md-6">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span>🔑 SSM Connections</span>
              <button class="btn btn-sm btn-success" onclick="openConnForm('ssm')">+ Add</button>
            </div>
            <ul class="list-group list-group-flush" id="ssm-conn-list"></ul>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>

<!-- Connection Form Modal -->
<div class="modal fade" id="conn-modal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="conn-modal-title">Connection</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="conn-id">
        <input type="hidden" id="conn-service">
        <div class="mb-2"><label class="form-label small">Label</label>
          <input class="form-control" id="conn-label" placeholder="e.g. Production SQS"></div>
        <div class="mb-2"><label class="form-label small">Access Key</label>
          <input class="form-control" id="conn-key" placeholder="AKIA..."></div>
        <div class="mb-2"><label class="form-label small">Secret Key</label>
          <input class="form-control" id="conn-secret" type="password" placeholder="Secret"></div>
        <div class="mb-2"><label class="form-label small">Region</label>
          <input class="form-control" id="conn-region" placeholder="us-east-1"></div>
        <div class="mb-2"><label class="form-label small">Default Queue URL <span class="text-muted">(optional — leave blank to list all queues)</span></label>
          <input class="form-control" id="conn-url" placeholder="https://sqs.region.amazonaws.com/account/queue-name"></div>
        <div class="mb-2" id="conn-queue-filter-wrap"><label class="form-label small">Queue name contains <span class="text-muted">(optional — comma or line separated)</span></label>
          <textarea class="form-control" id="conn-queue-filter" rows="2" placeholder="gno_, _test"></textarea>
          <div class="form-text">All values must appear in the queue name. Example: gno_, _test</div></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" id="btn-save-conn">Save</button>
      </div>
    </div>
  </div>
</div>

<div id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const connModal = new bootstrap.Modal('#conn-modal');
const pretty = d => JSON.stringify(d, null, 2);
var allQueues = [];
const urlParams = new URLSearchParams(window.location.search);
const showConnectionSecrets = urlParams.get('show_secrets') === '1';

if (showConnectionSecrets) {
  $('.secret-nav').show();
}

function escapeHtml(value) {
  return String(value || '').replace(/[&<>"']/g, function(ch) {
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];
  });
}

function toast(msg, type='success') {
  const t = $(`<div class="alert alert-${type} alert-dismissible py-2 px-3 mb-1 shadow-sm">${msg}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`);
  $('#toast-container').append(t);
  setTimeout(() => t.fadeOut(400, () => t.remove()), 3000);
}

function api(data, cb) {
  $.post('api.php', data, cb, 'json').fail(e => toast('Request failed: ' + e.statusText, 'danger'));
}

function connApi(data, cb) {
  $.post('connections.php', data).done(res => {
    let parsed;
    try { parsed = (typeof res === 'string') ? JSON.parse(res) : res; } catch(e) {
      return toast('Invalid response: ' + res.substring(0, 200), 'danger');
    }
    cb(parsed);
  }).fail(e => toast('Connection API failed (' + e.status + '): ' + e.responseText.substring(0,200), 'danger'));
}

// ── Sidebar nav ──────────────────────────────────────────────────────────────
$(document).on('click', '.nav-link[data-tab]', function(e) {
  e.preventDefault();
  $('.nav-link').removeClass('active');
  $(this).addClass('active');
  $('[id^=panel-]').hide();
  $(`#panel-${$(this).data('tab')}`).show();
});

// ── Load connections into selects and lists ──────────────────────────────────
function loadConnections(cb) {
  const listPayload = {action:'list'};
  if (showConnectionSecrets) listPayload.include_secrets = '1';
  connApi(listPayload, data => {
    // Populate switcher dropdowns
    ['sqs','ssm'].forEach(svc => {
      const sel = $(`#${svc}-conn-select`);
      const cur = sel.val();
      sel.find('option:not(:first)').remove();
      (data[svc]||[]).forEach(c => sel.append(`<option value="${c.id}">${c.label}</option>`));
      if (cur) sel.val(cur);
    });
    // Also populate dashboard connection select
    const dashSel = $('#dash-conn-select');
    const dashCur = dashSel.val();
    dashSel.find('option:not(:first)').remove();
    (data['sqs']||[]).forEach(c => dashSel.append(`<option value="${c.id}">${c.label}</option>`));
    if (dashCur) dashSel.val(dashCur);

    // Populate connection manager lists
    ['sqs','ssm'].forEach(svc => {
      const ul = $(`#${svc}-conn-list`).empty();
      if (!(data[svc]||[]).length) {
        ul.append('<li class="list-group-item text-muted small">No connections</li>');
        return;
      }
      data[svc].forEach(c => {
        const queueFilter = c.queue_filter || '';
        const secretsHidden = !!c.secrets_hidden;
        const editKey = secretsHidden ? '' : (c.key || '');
        const editSecret = secretsHidden ? '' : (c.secret || '');
        ul.append(`<li class="list-group-item d-flex justify-content-between align-items-center">
          <div>
            <strong>${escapeHtml(c.label)}</strong>
            <span class="badge bg-secondary conn-badge ms-1">${escapeHtml(c.region)}</span>
            <div class="text-muted small">${escapeHtml(c.url || 'default endpoint')}</div>
            ${svc === 'sqs' && queueFilter ? `<div class="text-muted small">Queue filter: ${escapeHtml(queueFilter)}</div>` : ''}
            ${secretsHidden ? '<div class="text-muted small">Credentials hidden</div>' : ''}
          </div>
          <div class="d-flex gap-1">
            <button class="btn btn-xs btn-sm btn-outline-secondary btn-edit-conn"
              data-svc="${escapeHtml(svc)}" data-id="${escapeHtml(c.id)}" data-label="${escapeHtml(c.label)}"
              data-key="${escapeHtml(editKey)}" data-secret="${escapeHtml(editSecret)}"
              data-region="${escapeHtml(c.region)}" data-url="${escapeHtml(c.url)}"
              data-queue-filter="${escapeHtml(queueFilter)}"
              data-secrets-hidden="${secretsHidden ? '1' : '0'}">Edit</button>
            <button class="btn btn-xs btn-sm btn-outline-danger btn-del-conn"
              data-svc="${escapeHtml(svc)}" data-id="${escapeHtml(c.id)}">Del</button>
          </div>
        </li>`);
      });
    });

    if (cb) cb(data);
  });
}

loadConnections();

// ── Connection form ──────────────────────────────────────────────────────────
function openConnForm(svc, conn) {
  $('#conn-service').val(svc);
  $('#conn-modal-title').text((conn ? 'Edit' : 'Add') + ' ' + svc.toUpperCase() + ' Connection');
  $('#conn-id').val(conn?.id || '');
  $('#conn-label').val(conn?.label || '');
  $('#conn-key').val(conn?.key || '');
  $('#conn-secret').val(conn?.secret || '');
  $('#conn-region').val(conn?.region || 'us-east-1');
  $('#conn-url').val(conn?.url || '');
  $('#conn-queue-filter').val(conn?.queue_filter || '');
  $('#conn-queue-filter-wrap').toggle(svc === 'sqs');
  $('#conn-key').attr('placeholder', conn?.secrets_hidden ? 'Hidden - leave blank to keep existing key' : 'AKIA...');
  $('#conn-secret').attr('placeholder', conn?.secrets_hidden ? 'Hidden - leave blank to keep existing secret' : 'Secret');
  connModal.show();
}

$(document).on('click', '.btn-edit-conn', function() {
  openConnForm($(this).data('svc'), {
    id: $(this).data('id'), label: $(this).data('label'),
    key: $(this).data('key'), secret: $(this).data('secret'),
    region: $(this).data('region'), url: $(this).data('url'),
    queue_filter: $(this).data('queue-filter'),
    secrets_hidden: $(this).data('secrets-hidden') === 1,
  });
});

$(document).on('click', '.btn-del-conn', function() {
  const svc = $(this).data('svc'), id = $(this).data('id');
  if (!confirm('Delete this connection?')) return;
  connApi({action:'delete', service:svc, id}, () => { toast('Deleted', 'warning'); loadConnections(); });
});

$('#btn-save-conn').on('click', () => {
  connApi({
    action:'save',
    service: $('#conn-service').val(),
    id:      $('#conn-id').val(),
    label:   $('#conn-label').val(),
    key:     $('#conn-key').val(),
    secret:  $('#conn-secret').val(),
    region:  $('#conn-region').val(),
    url:     $('#conn-url').val(),
    queue_filter: $('#conn-queue-filter').val(),
  }, data => {
    if (data.error) return toast(data.error, 'danger');
    connModal.hide();
    toast('Connection saved');
    loadConnections();
  });
});

// ── SQS ─────────────────────────────────────────────────────────────────────
function sqsConn() {
  const id = $('#sqs-conn-select').val();
  if (!id) { toast('Select an SQS connection first', 'warning'); return null; }
  return id;
}


function renderQueues(filter) {
  filter = (filter || '').toLowerCase();
  const filtered = filter ? allQueues.filter(function(u){ return u.toLowerCase().indexOf(filter) !== -1; }) : allQueues;
  $('#queue-list').empty();
  if (!filtered.length) { $('#queue-list').append('<li class="list-group-item text-muted small">No queues match</li>'); return; }
  filtered.forEach(function(url) {
    const name = url.split('/').pop();
    $('#queue-list').append('<li class="list-group-item list-item py-1" data-url="' + url + '">' + name + '</li>');
  });
}

$('#queue-search').on('input', function(){ renderQueues($(this).val()); });


$('#btn-list-queues').on('click', () => {
  const id = sqsConn(); if (!id) return;
  const prefix = $('#queue-prefix').val().trim();
  const payload = {service:'sqs', action:'list_queues', conn_id:id};
  if (prefix) payload.prefix = prefix;
  api(payload, data => {
    $('#sqs-output').text(pretty(data));
    const result = (data && data.ListQueuesResponse && data.ListQueuesResponse.ListQueuesResult)
                || (data && data.ListQueuesResult) || {};
    const raw = result.QueueUrl || [];
    allQueues = Array.isArray(raw) ? raw : (raw ? [raw] : []);
    $('#queue-count').text(allQueues.length);
    $('#queue-search').val('');
    renderQueues('');
  });
});

$(document).on('click', '#queue-list .list-item', function() {
  $('#queue-list .list-item').removeClass('active');
  $(this).addClass('active');
  const url = $(this).data('url');
  $('#selected-queue').val(url);
  // Fetch message count for selected queue only
  const id = sqsConn(); if (!id) return;
  api({service:'sqs', action:'get_attributes', conn_id:id, queue_url:url}, function(data) {
    var attrs = (data.GetQueueAttributesResponse && data.GetQueueAttributesResponse.GetQueueAttributesResult && data.GetQueueAttributesResponse.GetQueueAttributesResult.Attribute)
             || (data.GetQueueAttributesResult && data.GetQueueAttributesResult.Attribute) || [];
    if (!Array.isArray(attrs)) attrs = [attrs];
    var count = '?';
    attrs.forEach(function(a){ if (a.Name === 'ApproximateNumberOfMessages') count = a.Value; });
    $('#selected-queue-count').text('~' + count + ' messages');
  });
});

$('#btn-get-attrs').on('click', () => {
  const id = sqsConn(), q = $('#selected-queue').val(); if (!id || !q) return toast('Select connection and queue', 'warning');
  api({service:'sqs', action:'get_attributes', conn_id:id, queue_url:q}, d => $('#sqs-output').text(pretty(d)));
});

$('#btn-receive').on('click', () => {
  const id = sqsConn(), q = $('#selected-queue').val(); if (!id || !q) return toast('Select connection and queue', 'warning');
  api({service:'sqs', action:'receive_messages', conn_id:id, queue_url:q}, data => {
    $('#sqs-output').text(pretty(data));
    if (data && data.error) return toast('Error: ' + data.error, 'danger');
    const result = (data && data.ReceiveMessageResponse && data.ReceiveMessageResponse.ReceiveMessageResult)
                || (data && data.ReceiveMessageResult)
                || null;
    if (!result) return toast('Unexpected response — check Response box below', 'warning');
    let msgs = result.Message || [];
    if (!Array.isArray(msgs)) msgs = [msgs];
    msgs = msgs.filter(function(m){ return m && m.Body; });
    $('#messages-list').empty();
    if (!msgs.length) {
      $('#messages-card').hide();
      return toast('Queue is empty or messages are in-flight (being processed by a consumer)', 'info');
    }
    $('#messages-card').show();
    msgs.forEach(function(m) {
      $('#messages-list').append(
        '<li class="list-group-item">' +
          '<div class="d-flex justify-content-between align-items-start">' +
            '<small class="text-muted">' + (m.MessageId||'') + '</small>' +
            '<button class="btn btn-sm btn-outline-danger btn-del-msg" data-rh="' + (m.ReceiptHandle||'') + '" data-q="' + q + '" data-conn="' + id + '">Delete</button>' +
          '</div>' +
          '<div class="mt-1 small" style="word-break:break-all">' + (m.Body||'') + '</div>' +
        '</li>');
    });
  });
});

$(document).on('click', '.btn-del-msg', function() {
  api({service:'sqs', action:'delete_message', conn_id:$(this).data('conn'),
       queue_url:$(this).data('q'), receipt_handle:$(this).data('rh')}, d => {
    $('#sqs-output').text(pretty(d)); toast('Message deleted');
    $('#btn-receive').trigger('click');
  });
});

$('#btn-purge').on('click', () => {
  const id = sqsConn(), q = $('#selected-queue').val(); if (!id || !q) return;
  if (!confirm('Purge all messages?')) return;
  api({service:'sqs', action:'purge', conn_id:id, queue_url:q}, d => { $('#sqs-output').text(pretty(d)); toast('Purged', 'warning'); });
});

$('#btn-send-msg').on('click', () => {
  const id = sqsConn(), q = $('#selected-queue').val(), m = $('#msg-body').val();
  if (!id || !q || !m) return toast('Connection, queue and message required', 'warning');
  api({service:'sqs', action:'send_message', conn_id:id, queue_url:q, message:m}, d => {
    $('#sqs-output').text(pretty(d));
    if (d.SendMessageResult || (d.SendMessageResponse && d.SendMessageResponse.SendMessageResult)) {
      toast('Message sent — receiving in 1s…');
      $('#msg-body').val('');
      setTimeout(function(){ $('#btn-receive').trigger('click'); }, 1000);
    } else {
      toast('Send may have failed — check Response', 'warning');
    }
  });
});

// ── SSM ─────────────────────────────────────────────────────────────────────
function ssmConn() {
  const id = $('#ssm-conn-select').val();
  if (!id) { toast('Select an SSM connection first', 'warning'); return null; }
  return id;
}

$('#btn-list-params').on('click', () => {
  const id = ssmConn(); if (!id) return;
  api({service:'ssm', action:'list_parameters', conn_id:id, path:$('#ssm-path').val()||'/'}, data => {
    $('#ssm-output').text(pretty(data));
    const params = data?.Parameters || [];
    $('#param-list').empty();
    if (!params.length) return $('#param-list').append('<li class="list-group-item text-muted small">No parameters</li>');
    params.forEach(p => $('#param-list').append(
      `<li class="list-group-item list-item ssm-param" data-name="${p.Name}">
        ${p.Name} <span class="badge bg-secondary conn-badge">${p.Type}</span>
      </li>`));
  });
});

$(document).on('click', '.ssm-param', function() {
  $('.ssm-param').removeClass('active'); $(this).addClass('active');
  $('#param-name').val($(this).data('name'));
  $('#btn-get-param').trigger('click');
});

$('#btn-get-param').on('click', () => {
  const id = ssmConn(), name = $('#param-name').val(); if (!id || !name) return;
  api({service:'ssm', action:'get_parameter', conn_id:id, name}, data => {
    $('#ssm-output').text(pretty(data));
    if (data?.Parameter) { $('#param-value').val(data.Parameter.Value); $('#param-type').val(data.Parameter.Type); }
  });
});

$('#btn-put-param').on('click', () => {
  const id = ssmConn(), name = $('#param-name').val(), value = $('#param-value').val();
  if (!id || !name || !value) return toast('Connection, name and value required', 'warning');
  api({service:'ssm', action:'put_parameter', conn_id:id, name, value, type:$('#param-type').val()}, d => {
    $('#ssm-output').text(pretty(d)); toast('Parameter saved');
  });
});

$('#btn-del-param').on('click', () => {
  const id = ssmConn(), name = $('#param-name').val(); if (!id || !name) return;
  if (!confirm(`Delete "${name}"?`)) return;
  api({service:'ssm', action:'delete_parameter', conn_id:id, name}, d => {
    $('#ssm-output').text(pretty(d)); toast('Deleted', 'warning');
    $('#btn-list-params').trigger('click');
  });
});

// ── Dashboard ────────────────────────────────────────────────────────────────
var dashRows = [];
var dashSort = {col:'available', dir:-1};

function fmtAge(secs) {
  secs = parseInt(secs)||0;
  if (!secs) return '<span class="text-muted">—</span>';
  if (secs < 60)    return secs+'s';
  if (secs < 3600)  return Math.floor(secs/60)+'m '+(secs%60)+'s';
  if (secs < 86400) return Math.floor(secs/3600)+'h '+Math.floor((secs%3600)/60)+'m';
  return Math.floor(secs/86400)+'d '+Math.floor((secs%86400)/3600)+'h';
}

function healthStatus(available, ageSecs) {
  available = parseInt(available)||0; ageSecs = parseInt(ageSecs)||0;
  if (available === 0 && ageSecs === 0) return {icon:'🟢', label:'Healthy',  cls:'success'};
  if (available > 1000 || ageSecs > 3600) return {icon:'🔴', label:'Critical', cls:'danger'};
  if (available > 100  || ageSecs > 300)  return {icon:'🟡', label:'Warning',  cls:'warning'};
  return {icon:'🟢', label:'Healthy', cls:'success'};
}

function renderDashTable() {
  var filter = $('#dash-filter').val().toLowerCase();
  var rows = filter ? dashRows.filter(function(r){ return r.name.toLowerCase().indexOf(filter) !== -1; }) : dashRows;
  rows = rows.slice().sort(function(a,b){
    var av = a[dashSort.col], bv = b[dashSort.col];
    if (dashSort.col !== 'name') { av = parseFloat(av)||0; bv = parseFloat(bv)||0; }
    return av < bv ? dashSort.dir : av > bv ? -dashSort.dir : 0;
  });
  var html = '';
  rows.forEach(function(r) {
    var s = healthStatus(r.available, r.age);
    var rowCls = parseInt(r.available) > 1000 ? 'table-danger' : parseInt(r.available) > 100 ? 'table-warning' : '';
    html += '<tr class="'+rowCls+'">' +
      '<td><small>'+r.name+'</small></td>' +
      '<td class="text-end fw-bold">'+(r.available==='…'?'<span class="text-muted">…</span>':parseInt(r.available)||0)+'</td>' +
      '<td class="text-end text-muted">'+(r.inflight==='…'?'<span class="text-muted">…</span>':parseInt(r.inflight)||0)+'</td>' +
      '<td class="text-end">'+(r.age==='…'?'<span class="text-muted">…</span>':fmtAge(r.age))+'</td>' +
      '<td class="text-center">'+(r.available==='…'?'<span class="text-muted">scanning…</span>':'<span class="badge bg-'+s.cls+'">'+s.icon+' '+s.label+'</span>')+'</td>' +
      '<td><button class="btn btn-sm btn-outline-secondary py-0 dash-use-queue" data-url="'+r.url+'">Use</button></td>' +
    '</tr>';
  });
  $('#dash-tbody').html(html || '<tr><td colspan="6" class="text-muted text-center">No results</td></tr>');
  $('#dash-count').text(rows.length + ' queues');
}

$('#dash-filter').on('input', renderDashTable);

$(document).on('click', '.sortable', function() {
  var col = $(this).data('col');
  dashSort.dir = (dashSort.col === col) ? -dashSort.dir : -1;
  dashSort.col = col;
  renderDashTable();
});

$(document).on('click', '.dash-use-queue', function() {
  $('[data-tab="sqs"]').trigger('click');
  $('#selected-queue').val($(this).data('url'));
  toast('Queue URL set in SQS tab');
});

$('#btn-dash-scan').on('click', function() {
  var id = $('#dash-conn-select').val();
  if (!id) return toast('Select a connection first', 'warning');
  var prefix = $('#dash-prefix').val().trim();
  var payload = {service:'sqs', action:'list_queues', conn_id:id};
  if (prefix) payload.prefix = prefix;
  $('#dash-status').text('Loading queue list…');
  $('#dash-tbody').html('<tr><td colspan="6" class="text-center text-muted">Scanning…</td></tr>');
  dashRows = [];
  api(payload, function(data) {
    var result = (data.ListQueuesResponse && data.ListQueuesResponse.ListQueuesResult)
              || data.ListQueuesResult || {};
    var raw = result.QueueUrl || [];
    var urls = Array.isArray(raw) ? raw : (raw ? [raw] : []);
    if (!urls.length) { $('#dash-status').text('No queues found'); return; }
    var total = urls.length, done = 0;
    $('#dash-status').text('0 / '+total+' scanned…');
    urls.forEach(function(url) {
      dashRows.push({name:url.split('/').pop(), url:url, available:'…', inflight:'…', age:'…'});
    });
    renderDashTable();
    var i = 0;
    function nextBatch() {
      if (i >= urls.length) return;
      var batch = urls.slice(i, i+8); i += 8;
      batch.forEach(function(url) {
        api({service:'sqs', action:'get_attributes', conn_id:id, queue_url:url}, function(d) {
          var attrs = (d.GetQueueAttributesResponse && d.GetQueueAttributesResponse.GetQueueAttributesResult && d.GetQueueAttributesResponse.GetQueueAttributesResult.Attribute)
                   || (d.GetQueueAttributesResult && d.GetQueueAttributesResult.Attribute) || [];
          if (!Array.isArray(attrs)) attrs = [attrs];
          var map = {};
          attrs.forEach(function(a){ if(a && a.Name) map[a.Name]=a.Value; });
          var row = null;
          for (var j=0;j<dashRows.length;j++) { if (dashRows[j].url===url){row=dashRows[j];break;} }
          if (row) { row.available=map['ApproximateNumberOfMessages']||'0'; row.inflight=map['ApproximateNumberOfMessagesNotVisible']||'0'; row.age=map['ApproximateAgeOfOldestMessage']||'0'; }
          done++;
          $('#dash-status').text(done+' / '+total+' scanned…');
          if (done % 8 === 0 || done === total) renderDashTable();
          if (done === total) $('#dash-status').text('✅ Done — '+total+' queues scanned');
        });
      });
      setTimeout(nextBatch, 250);
    }
    nextBatch();
  });
});
</script>
</body>
</html>
