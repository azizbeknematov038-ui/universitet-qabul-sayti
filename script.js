document.addEventListener('DOMContentLoaded', () => {
    // 1. Yo'nalishlarni soha bo'yicha filtrlash
    const filterBtns = document.querySelectorAll('.filter-btn');
    const dirCards = document.querySelectorAll('.dir-card');

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const category = btn.getAttribute('data-filter');

            dirCards.forEach(card => {
                if (category === 'all' || card.getAttribute('data-category') === category) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // 2. Yo'nalish kartochkasidan "Ariza topshirish" bosilganda formaga o'tkazish
    const selectDirBtns = document.querySelectorAll('.select-dir-btn');
    const directionSelect = document.getElementById('directionSelect');

    selectDirBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const selectedDir = btn.getAttribute('data-dir');
            directionSelect.value = selectedDir;
            document.getElementById('apply').scrollIntoView({ behavior: 'smooth' });
        });
    });

    // 3. DTM ball kalkulyatori
    const sub1 = document.getElementById('sub1');
    const sub2 = document.getElementById('sub2');
    const sub3 = document.getElementById('sub3');
    const calculatedScore = document.getElementById('calculatedScore');

    function updateScore() {
        const s1 = Math.min(30, Math.max(0, parseInt(sub1.value, 10) || 0));
        const s2 = Math.min(30, Math.max(0, parseInt(sub2.value, 10) || 0));
        const s3 = Math.min(30, Math.max(0, parseInt(sub3.value, 10) || 0));

        const total = (s1 * 3.1) + (s2 * 2.1) + (s3 * 1.1);
        calculatedScore.textContent = total.toFixed(1) + ' ball';
    }

    [sub1, sub2, sub3].forEach(input => input.addEventListener('input', updateScore));
    updateScore();

    // 4. Onlayn ariza yuborish
    const admissionForm = document.getElementById('admissionForm');
    const applyResult = document.getElementById('applyResult');

    admissionForm.addEventListener('submit', (e) => {
        e.preventDefault();

        const name = document.getElementById('applicantName').value;
        const phone = document.getElementById('phone').value;
        const passport = document.getElementById('passport').value;
        const direction = directionSelect.value;
        const studyForm = document.getElementById('studyForm').value;
        const appId = 'ABT-' + Math.floor(100000 + Math.random() * 900000);

        applyResult.innerHTML = `
            <h4>✅ Arizangiz qabul komissiyasiga yuborildi!</h4>
            <p><strong>Abituriyent ID:</strong> #${appId}</p>
            <p><strong>F.I.Sh:</strong> ${name}</p>
            <p><strong>Pasport / ID:</strong> ${passport} | <strong>Tel:</strong> ${phone}</p>
            <p><strong>Yo‘nalish:</strong> ${direction} (${studyForm})</p>
            <p><em>Hujjatlar holati bo‘yicha SMS xabarnoma yuboriladi.</em></p>
        `;
        applyResult.classList.remove('hidden');
        admissionForm.reset();
    });
});