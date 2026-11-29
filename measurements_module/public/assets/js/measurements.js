(() => {
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;
  const $ = (id) => document.getElementById(id);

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
    $('alertBox').replaceChildren();
    if (message) {
      const div = document.createElement('div');
      div.className = `alert alert-${kind} py-2`;
      div.textContent = message;
      $('alertBox').append(div);
    }
  }

  function bmiLabel(bmi) {
    if (bmi === null) return '';
    if (bmi < 18.5) return 'Underweight';
    if (bmi < 25) return 'Healthy range';
    if (bmi < 30) return 'Overweight';
    return 'High';
  }

  async function loadHistory() {
    try {
      const data = await api('../api/history.php');
      const latest = data.latest || {};
      const names = ['Weight', 'Height', 'BMI', 'Heart rate', 'Systolic blood pressure', 'Diastolic blood pressure'];
      const summary = $('summary');
      summary.replaceChildren();

      for (const name of names) {
        const item = document.createElement('div');
        item.className = 'metric';
        let label = name;
        let value = 'Not recorded';

        if (name === 'BMI' && data.bmi !== null) {
          value = `${data.bmi} (${bmiLabel(data.bmi)})`;
          if (data.bmi < 18.5 || data.bmi >= 25) item.classList.add('warning');
        } else if (latest[name]) {
          value = `${latest[name].value} ${latest[name].unit}`;
          if (name === 'Heart rate' && (latest[name].value < 60 || latest[name].value > 100)) item.classList.add('warning');
          if (name === 'Systolic blood pressure' && latest[name].value >= 140) item.classList.add('warning');
          if (name === 'Diastolic blood pressure' && latest[name].value >= 90) item.classList.add('warning');
        }
        item.innerHTML = `<span>${label}</span><strong></strong>`;
        item.querySelector('strong').textContent = value;
        summary.append(item);
      }

      const table = document.createElement('table');
      table.className = 'table table-sm align-middle';
      table.innerHTML = '<thead><tr><th>Reading</th><th>Value</th><th>Date</th></tr></thead><tbody></tbody>';
      const tbody = table.querySelector('tbody');
      if (!data.rows.length) {
        tbody.innerHTML = '<tr><td colspan="3" class="text-secondary">No measurements yet.</td></tr>';
      } else {
        data.rows.slice(0, 30).forEach((row) => {
          const tr = document.createElement('tr');
          const date = new Date(row.measured_at).toLocaleString();
          tr.innerHTML = '<td></td><td></td><td></td>';
          tr.cells[0].textContent = row.name;
          tr.cells[1].textContent = `${row.value} ${row.unit}`;
          tr.cells[2].textContent = date;
          tbody.append(tr);
        });
      }
      $('history').replaceChildren(table);
    } catch (error) {
      alert(error.message);
    }
  }

  $('measurementForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const fields = {
      Height: ['height', 30, 300],
      Weight: ['weight', 1, 500],
      'Heart rate': ['heartRate', 30, 250],
      'Systolic blood pressure': ['systolic', 50, 300],
      'Diastolic blood pressure': ['diastolic', 30, 200],
    };
    const values = {};
    for (const [name, [id, min, max]] of Object.entries(fields)) {
      const input = $(id);
      if (input.value.trim() !== '') {
        const number = Number(input.value);
        if (!Number.isFinite(number) || number < min || number > max) {
          alert(`${name} must be between ${min} and ${max}.`);
          return;
        }
        values[name] = number;
      }
    }
    if (!Object.keys(values).length) {
      alert('Enter at least one measurement.');
      return;
    }
    try {
      const data = await api('../api/measurements.php', { values });
      alert(data.message, 'success');
      $('measurementForm').reset();
      await loadHistory();
    } catch (error) {
      alert(error.message);
    }
  });

  loadHistory();
})();
