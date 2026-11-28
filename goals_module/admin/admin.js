// Admin > Goals. Talks to ../api/admin_goals.php (server re-checks that the caller is an admin).
(() => {
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;
  const $ = (id) => document.getElementById(id);
  const LABEL = { active: 'Active', achieved: 'Achieved', abandoned: 'Removed' };

  function el(tag, attrs = {}, ...kids) {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'class') n.className = v; else if (k === 'style') n.setAttribute('style', v);
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v); else n.setAttribute(k, v);
    }
    kids.flat().forEach((c) => n.append(c));
    return n;
  }
  async function api(path, body) {
    let res;
    try {
      res = await fetch(path, { method: body ? 'POST' : 'GET', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: body ? JSON.stringify(body) : undefined });
    } catch { throw new Error('Cannot reach the server.'); }
    if (res.status === 401) { location.href = '../public/login.php'; throw new Error('Please log in.'); }
    let data; try { data = await res.json(); } catch { throw new Error('Unexpected server response.'); }
    if (!data.ok) throw new Error(data.error || 'Something went wrong.');
    return data;
  }
  const alertBox = (m) => $('alertBox').replaceChildren(m ? el('div', { class: 'alert alert-danger py-2' }, m) : '');

  async function loadStats() {
    const { stats } = await api('../api/admin_goals.php?action=stats');
    $('stTotal').textContent = stats.total; $('stActive').textContent = stats.active_goals;
    $('stAchieved').textContent = stats.achieved; $('stUsers').textContent = stats.users_with_goals;
  }

  async function setStatus(g, status) {
    try { await api('../api/admin_goals.php?action=set_status', { goal_id: g.goal_id, status }); await refresh(); }
    catch (e) { alertBox(e.message); }
  }
  async function del(g) {
    if (!confirm(`Permanently delete "${g.title}" for ${g.full_name}? This cannot be undone.`)) return;
    try { await api('../api/admin_goals.php?action=delete', { goal_id: g.goal_id }); await refresh(); }
    catch (e) { alertBox(e.message); }
  }

  function row(g) {
    const btn = (txt, cls, fn) => el('button', { class: `btn btn-sm ${cls} ms-1`, onclick: fn }, txt);
    const acts = el('td', { class: 'text-end text-nowrap' });
    if (g.status !== 'achieved') acts.append(btn('Mark achieved', 'btn-outline-success', () => setStatus(g, 'achieved')));
    if (g.status !== 'active') acts.append(btn('Reactivate', 'btn-outline-primary', () => setStatus(g, 'active')));
    acts.append(btn('Delete', 'btn-outline-danger', () => del(g)));
    return el('tr', {},
      el('td', {}, el('div', { class: 'fw-semibold' }, g.full_name + (g.user_status === 'blocked' ? ' (blocked)' : '')), el('div', { class: 'small text-secondary' }, g.email)),
      el('td', {}, g.title),
      el('td', {}, el('div', { class: 'mini-bar' }, el('i', { style: `width:${g.percent}%` })), el('small', { class: 'text-secondary' }, `${g.percent}% · ${g.detail}`)),
      el('td', {}, el('span', { class: `badge-st st-${g.status}` }, LABEL[g.status])),
      acts);
  }

  async function refresh() {
    alertBox('');
    try {
      const q = $('filter').value ? `&status=${encodeURIComponent($('filter').value)}` : '';
      const [{ goals }] = await Promise.all([api(`../api/admin_goals.php?action=list${q}`), loadStats()]);
      $('rows').replaceChildren(...(goals.length ? goals.map(row)
        : [el('tr', {}, el('td', { colspan: 5, class: 'text-center text-secondary py-4' }, 'No goals match this filter.'))]));
    } catch (e) { alertBox(e.message); $('rows').replaceChildren(); }
  }
  $('filter').addEventListener('change', refresh);
  refresh();
})();
