
// js/report.js — load the numbers from api/report.php and draw simple bars.

const message = document.getElementById('message');

// A. Draw one bar per item inside the box with this id
function drawBars(boxId, items) {

    const box = document.getElementById(boxId);
    box.innerHTML = '';

    if (items.length === 0) {
        box.textContent = 'No data yet.';
        return;
    }

    let biggest = 0;

    for (const item of items) {
        if (item.count > biggest) {
            biggest = item.count;
        }
    }

    // Draw one row per item: label, bar, number
    for (const item of items) {

        const row = document.createElement('div');
        row.className = 'bar-row';

        const label = document.createElement('span');
        label.className = 'bar-label';
        label.textContent = item.label;

        const bar = document.createElement('div');
        bar.className = 'bar';

        bar.style.width =
            (biggest > 0 ? item.count / biggest * 60 : 0) + '%';

        const value = document.createElement('span');
        value.className = 'bar-value';
        value.textContent = item.count;

        row.append(label, bar, value);
        box.append(row);
    }
}

// B. Ask the API, then fill the page
async function loadReport() {

    message.textContent = 'Loading…';

    try {

        const response = await fetch('api/report.php');
        const answer = await response.json();

        if (!answer.ok) {
            message.textContent = answer.error;
            return;
        }

        const total = document.getElementById('total');

        total.textContent = answer.data.total_students;

        drawBars(
            'by-programme',
            answer.data.students_by_programme
        );

        drawBars(
            'by-status',
            answer.data.corrections_by_status
        );

        message.textContent =
            'Updated ' + new Date().toLocaleTimeString();

    } catch (error) {

        message.textContent =
            'Could not load the report. Please try again.';
    }
}

// C. Load once now, and again when Refresh is clicked
loadReport();

document.getElementById('refresh')
    .addEventListener('click', loadReport);
