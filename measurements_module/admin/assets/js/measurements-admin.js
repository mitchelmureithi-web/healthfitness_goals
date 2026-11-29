(() => {
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;
  const rows = document.querySelector('#typeRows');
  const alertBox = document.querySelector('#alertBox');

  async function api(url, body) {
    const res = await fetch(url, {
      method: body ? 'POST' : 'GET',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'same-origin',
    });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'Something went wrong.');
    return data;
  }

  function alert(message, kind = 'danger') {
    alertBox.replaceChildren();
    if (message) {
      const div = document.createElement('div');
      div.className = `alert alert-${kind} py-2`;
      div.textContent = message;
      alertBox.append(div);
    }
  }

  async function load() {
    try {
      const data = await api('../../api/admin_measurements.php?action=list');
      rows.replaceChildren();
      data.types.forEach((type) => {
        const tr = document.createElement('tr');
        tr.innerHTML = '<td></td><td></td><td></td><td class="text-end"></td>';
        tr.cells[0].textContent = type.name;
        tr.cells[1].textContent = type.unit;
        tr.cells[2].textContent = type.usage_count;
        if (!Number(type.usage_count)) {
          const button = document.createElement('button');
          button.className = 'btn btn-sm btn-outline-danger';
          button.textContent = 'Remove';
          button.addEventListener('click', async () => {
            if (!confirm(`Remove ${type.name}?`)) return;
            try {
              await api('../../api/admin_measurements.php?action=delete', { type_id: type.type_id });
              alert('Measurement type removed.', 'success');
              await load();
            } catch (error) {
              alert(error.message);
            }
          });
          tr.cells[3].append(button);
        } else {
          tr.cells[3].textContent = 'In use';
        }
        rows.append(tr);
      });
    } catch (error) {
      alert(error.message);
    }
  }

  document.querySelector('#typeForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const name = document.querySelector('#typeName').value.trim();
    const unit = document.querySelector('#typeUnit').value.trim();
    if (!name || !unit) {
      alert('Enter both a name and unit.');
      return;
    }
    try {
      await api('../../api/admin_measurements.php?action=create', { name, unit });
      event.target.reset();
      alert('Measurement type added.', 'success');
      await load();
    } catch (error) {
      alert(error.message);
    }
  });

  load();
})();
