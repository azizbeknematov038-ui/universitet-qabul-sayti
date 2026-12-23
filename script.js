const API_URL = 'api/applications.php';

const directionFilter = document.getElementById('directionFilter');
const subject1Input = document.getElementById('subject1');
const subject2Input = document.getElementById('subject2');
const totalScoreEl = document.getElementById('totalScore');
const form = document.getElementById('applicationForm');
const resultBox = document.getElementById('resultBox');
const tbody = document.getElementById('applicationsBody');

const editModal = document.getElementById('editModal');
const editForm = document.getElementById('editForm');
const editIdInput = document.getElementById('editId');
const editDirectionSelect = document.getElementById('editDirection');
const editSubject1Input = document.getElementById('editSubject1');
const editSubject2Input = document.getElementById('editSubject2');
const editStatusSelect = document.getElementById('editStatus');
const editErrorEl = document.getElementById('editError');
const cancelEditBtn = document.getElementById('cancelEditBtn');

const STATUS_LABELS = {
  pending: 'Kutilmoqda',
  approved: 'Tasdiqlangan',
  rejected: 'Rad etilgan',
};

function calculateScore() {
  const s1 = Number.parseFloat(subject1Input?.value ?? '0') || 0;
  const s2 = Number.parseFloat(subject2Input?.value ?? '0') || 0;
  const total = Math.max(0, Math.min(189, s1 + s2));
  if (totalScoreEl) {
    totalScoreEl.textContent = total.toFixed(2);
  }
  return total;
}

function renderResult(app) {
  if (!resultBox) return;
  resultBox.replaceChildren();

  const title = document.createElement('p');
  title.textContent = 'Ariza qabul qilindi';

  const numberLine = document.createElement('p');
  numberLine.textContent = `Ariza raqami: ${app.app_number}`;

  const nameLine = document.createElement('p');
  nameLine.textContent = `Abituriyent: ${app.full_name}`;

  const scoreLine = document.createElement('p');
  scoreLine.textContent = `Yo‘nalish: ${app.direction} | Jami ball: ${app.total_score}`;

  resultBox.append(title, numberLine, nameLine, scoreLine);
}

function openEditModal(app) {
  if (!editModal) return;
  editIdInput.value = String(app.id);
  editDirectionSelect.value = app.direction;
  editSubject1Input.value = String(app.subject1_score);
  editSubject2Input.value = String(app.subject2_score);
  editStatusSelect.value = app.status;
  if (editErrorEl) editErrorEl.textContent = '';

  if (typeof editModal.showModal === 'function') {
    editModal.showModal();
  } else {
    editModal.setAttribute('open', '');
  }
}

function closeEditModal() {
  if (!editModal) return;
  if (typeof editModal.close === 'function') {
    editModal.close();
  } else {
    editModal.removeAttribute('open');
  }
}

function renderRows(rows) {
  if (!tbody) return;
  tbody.replaceChildren();

  for (const row of rows) {
    const tr = document.createElement('tr');

    const cells = [
      row.app_number,
      row.full_name,
      row.direction,
      String(row.total_score),
      STATUS_LABELS[row.status] ?? row.status,
    ];

    for (const value of cells) {
      const td = document.createElement('td');
      td.textContent = value;
      tr.appendChild(td);
    }

    const actionsTd = document.createElement('td');

    const editBtn = document.createElement('button');
    editBtn.type = 'button';
    editBtn.textContent = 'Tahrirlash';
    editBtn.addEventListener('click', () => openEditModal(row));

    const approveBtn = document.createElement('button');
    approveBtn.type = 'button';
    approveBtn.textContent = 'Tasdiqlash';
    approveBtn.addEventListener('click', () => updateApplication(row.id, { status: 'approved' }).then(({ ok }) => ok && loadApplications()));

    const deleteBtn = document.createElement('button');
    deleteBtn.type = 'button';
    deleteBtn.textContent = 'O‘chirish';
    deleteBtn.addEventListener('click', () => deleteApplication(row.id));

    actionsTd.append(editBtn, approveBtn, deleteBtn);
    tr.appendChild(actionsTd);
    tbody.appendChild(tr);
  }
}

async function loadApplications() {
  const direction = directionFilter?.value || 'all';
  const url = `${API_URL}?direction=${encodeURIComponent(direction)}`;
  const res = await fetch(url);
  const json = await res.json();
  if (res.ok && Array.isArray(json.data)) {
    renderRows(json.data);
  }
}

async function updateApplication(id, payload) {
  const res = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  const json = await res.json();
  return { ok: res.ok, json };
}

async function deleteApplication(id) {
  const res = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, {
    method: 'DELETE',
  });
  if (res.ok) {
    await loadApplications();
  }
}

subject1Input?.addEventListener('input', calculateScore);
subject2Input?.addEventListener('input', calculateScore);
directionFilter?.addEventListener('change', loadApplications);

cancelEditBtn?.addEventListener('click', closeEditModal);

editForm?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const id = editIdInput.value;
  const payload = {
    direction: editDirectionSelect.value,
    subject1_score: Number.parseFloat(editSubject1Input.value),
    subject2_score: Number.parseFloat(editSubject2Input.value),
    status: editStatusSelect.value,
  };

  const { ok, json } = await updateApplication(id, payload);
  if (!ok) {
    const firstError = json.errors ? Object.values(json.errors)[0] : json.error;
    if (editErrorEl) {
      editErrorEl.textContent = firstError || 'Yangilashda xatolik yuz berdi.';
    }
    return;
  }

  closeEditModal();
  await loadApplications();
});

form?.addEventListener('submit', async (event) => {
  event.preventDefault();
  const data = Object.fromEntries(new FormData(form).entries());

  const res = await fetch(API_URL, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });

  const json = await res.json();
  if (!res.ok) {
    const firstError = json.errors ? Object.values(json.errors)[0] : json.error;
    if (resultBox) {
      resultBox.textContent = firstError || 'Validatsiya xatosi yuz berdi.';
    }
    return;
  }

  renderResult(json.data);
  form.reset();
  calculateScore();
  await loadApplications();
});

calculateScore();
loadApplications();
