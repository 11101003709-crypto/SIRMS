
// js/live_search.js — Week 11 live search using Fetch.

const box = document.getElementById('q');
const results = document.getElementById('results');
const message = document.getElementById('message');

box.addEventListener('input', async function () {

    const q = box.value.trim();

    if (q === '') {
        results.innerHTML = '';
        message.textContent = 'Start typing to search.';
        return;
    }

    message.textContent = 'Searching…';

    try {
        const url = 'api/students.php?q=' + encodeURIComponent(q);

        const response = await fetch(url);
        const answer = await response.json();

        // Ignore an older response.
        if (q !== box.value.trim()) {
            return;
        }

        if (!answer.ok) {
            results.innerHTML = '';
            message.textContent = answer.error;
            return;
        }

        results.innerHTML = '';

        for (const student of answer.data) {

            const row = document.createElement('tr');

            const numberCell = document.createElement('td');
            const link = document.createElement('a');

            link.href = 'view_student.php?number='
                + encodeURIComponent(student.student_number);

            link.textContent = student.student_number;

            numberCell.append(link);

            const nameCell = document.createElement('td');
            nameCell.textContent = student.full_name;

            row.append(numberCell, nameCell);
            results.append(row);
        }

        message.textContent =
            answer.meta.total + ' student(s) found.';

    } catch (error) {
        message.textContent =
            'Could not reach SIRMS. Please try again.';
    }
});
