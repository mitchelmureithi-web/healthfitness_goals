// Goals and progress screen. Talks to ../api/goals.php and ../api/weight_history.php.
(() => {
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;
  const $ = (id) => document.getElementById(id);
  const UNIT_LABEL = { weight: 'Target weight (kg)', weekly_distance: 'Target distance per week (km)', weekly_active_minutes: 'Target minutes per week' };
  let chart = null;

  // ---- tiny DOM helper: builds elements with textContent, so user text can never inject HTML ----
  function el(tag, attrs = {}, ...kids) {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'class') n.className = v;
      else if (k === 'style') n.setAttribute('style', v);
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
      else n.setAttribute(k, v);
    }
    kids.flat().forEach((c) => n.append(c));
    return n;
  }

  async function api(path, opts = {}) {
    let res;
    try {
      res = await fetch(path, {
        method: opts.body ? 'POST' : 'GET',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: opts.body ? JSON.stringify(opts.body) : undefined,
        credentials: 'same-origin',
      });
    } catch { throw new Error('Cannot reach the server. Check your connection.'); }
    if (res.status === 401) { location.href = 'login.php'; throw new Error('Please log in.'); }
    let data;
    try { data = await res.json(); } catch { throw new Error('Unexpected server response.'); }
    if (!data.ok) throw new Error(data.error || 'Something went wrong.');
    return data;
  }

  function showAlert(msg, kind = 'danger') {
    const box = $('alertBox');
    box.replaceChildren(msg ? el('div', { class: `alert alert-${kind} py-2` }, msg) : '');
  }

  // ---- rendering ----
  function fmtDate(iso) { return new Date(iso + 'T00:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short' }); }

  function goalCard(g) {
    const actions = el('div', { class: 'ms-auto text-nowrap' },
      el('button', { class: 'icon-btn', 'aria-label': `Edit ${g.title}`, onclick: () => openEdit(g) }, 'Edit'),
      el('button', { class: 'icon-btn', 'aria-label': `Remove ${g.title}`, onclick: () => removeGoal(g) }, 'Remove'));
    const tags = [];
    if (g.status === 'achieved') tags.push(el('span', { class: 'tag achieved' }, 'Achieved'));
    if (g.overdue) tags.push(el('span', { class: 'tag overdue' }, 'Overdue'));

    if (g.goal_type === 'weight') {
      const sub = (g.deadline ? `By ${fmtDate(g.deadline)} · ` : '') + g.detail;
      return el('section', { class: 'cardx' },
        el('div', { class: 'd-flex align-items-center gap-3' },
          el('div', { class: 'ring' + (g.percent >= 100 ? ' done' : ''), style: `--p:${g.percent}`, role: 'img', 'aria-label': `${g.percent} percent` },
            el('span', {}, `${g.percent}%`)),
          el('div', {}, el('div', { class: 'fw-bold' }, g.title, ...tags), el('div', { class: 'text-secondary small' }, sub)),
          actions));
    }
    return el('section', { class: 'cardx' },
      el('div', { class: 'd-flex align-items-center gap-3 mb-2' },
        el('div', { class: 'rounded-3 d-grid', style: 'width:44px;height:44px;place-items:center;background:#f97316;color:#fff;font-size:1.3rem' }, '🏃'),
        el('div', {}, el('div', { class: 'fw-bold' }, g.title, ...tags), el('div', { class: 'text-secondary small' }, g.detail)),
        el('span', { class: 'pill ms-auto' + (g.percent >= 100 ? ' green' : '') }, `${g.percent}%`)),
      el('div', { class: 'bar-track', role: 'progressbar', 'aria-valuenow': g.percent, 'aria-valuemin': 0, 'aria-valuemax': 100 },
        el('div', { class: 'bar-fill', style: `width:${g.percent}%` })),
      el('div', { class: 'text-end mt-1' }, actions));
  }

  async function loadGoals() {
    const list = $('goalList');
    try {
      const { goals } = await api('../api/goals.php?action=list');
      if (!goals.length) {
        list.replaceChildren(el('div', { class: 'cardx text-center text-secondary' },
          el('p', { class: 'mb-1 fw-semibold' }, 'No goals yet'), 'Tap “New goal” to set your first target.'));
      } else list.replaceChildren(...goals.map(goalCard));
      showAlert('');
    } catch (e) { showAlert(e.message); list.replaceChildren(); }
    list.removeAttribute('aria-busy');
  }

  async function loadChart() {
    try {
      const { points, target } = await api('../api/weight_history.php');
      $('chartEmpty').classList.toggle('d-none', points.length > 0);
      if (chart) chart.destroy();
      if (!points.length) return;
      const labels = points.map((p) => fmtDate(p.day));
      const datasets = [{ label: 'Weight (kg)', data: points.map((p) => p.value), borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.15)',
                          fill: true, tension: .25, pointBackgroundColor: '#fff', pointBorderWidth: 2, pointRadius: 4 }];
      if (target) datasets.push({ label: `Target ${target}`, data: points.map(() => target), borderColor: '#f97316', borderDash: [6, 5], pointRadius: 0, fill: false });
      chart = new Chart($('weightChart'), { type: 'line', data: { labels, datasets },
        options: { maintainAspectRatio: false, plugins: { legend: { display: !!target, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
                   scales: { x: { grid: { display: false } }, y: { grace: '10%', ticks: { precision: 1 } } } } });
    } catch (e) { showAlert(e.message); }
  }

  // ---- add / edit / remove ----
  const modal = () => bootstrap.Modal.getOrCreateInstance($('goalModal'));
  function formError(msg) { const b = $('formError'); b.textContent = msg || ''; b.classList.toggle('d-none', !msg); }
  function syncTypeUI() {
    const t = $('goalType').value;
    $('targetLabel').textContent = UNIT_LABEL[t];
    $('deadlineWrap').classList.toggle('d-none', t !== 'weight');
  }

  $('goalType').addEventListener('change', syncTypeUI);
  $('btnNew').addEventListener('click', () => {
    $('goalForm').reset(); $('goalId').value = ''; $('goalType').disabled = false;
    $('goalModalTitle').textContent = 'New goal'; formError(''); syncTypeUI();
    $('goalDeadline').min = new Date().toISOString().slice(0, 10);
  });
  function openEdit(g) {
    $('goalForm').reset(); formError('');
    $('goalId').value = g.goal_id; $('goalType').value = g.goal_type; $('goalType').disabled = true;
    $('goalTarget').value = g.target_value; $('goalDeadline').value = g.deadline || ''; $('goalTitle').value = g.title;
    $('goalModalTitle').textContent = 'Edit goal'; syncTypeUI(); modal().show();
  }

  $('goalForm').addEventListener('submit', async (ev) => {
    ev.preventDefault(); formError('');
    const id = $('goalId').value, type = $('goalType').value;
    const body = { target_value: $('goalTarget').value.trim(), title: $('goalTitle').value.trim() };
    if (type === 'weight') body.deadline = $('goalDeadline').value;
    if (!id) body.goal_type = type; else body.goal_id = Number(id);
    // quick client-side checks (the server repeats every check - never trust the browser)
    if (body.target_value === '' || Number.isNaN(Number(body.target_value))) return formError('Enter a number for the target.');
    if (Number(body.target_value) <= 0) return formError('Target must be greater than zero.');
    if (type === 'weight' && !body.deadline) return formError('Choose a deadline.');
    const btn = $('saveBtn'); btn.disabled = true;
    try {
      await api(`../api/goals.php?action=${id ? 'update' : 'create'}`, { body });
      modal().hide(); await Promise.all([loadGoals(), loadChart()]);
    } catch (e) { formError(e.message); }
    btn.disabled = false;
  });

  async function removeGoal(g) {
    if (!confirm(`Remove "${g.title}"?`)) return;
    try { await api('../api/goals.php?action=delete', { body: { goal_id: g.goal_id } }); await Promise.all([loadGoals(), loadChart()]); }
    catch (e) { showAlert(e.message); }
  }

  loadGoals(); loadChart();
})();
