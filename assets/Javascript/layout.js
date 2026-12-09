// จำนวนแถว/คอลัมน์ของแปลน
const ROWS = 10;
const COLS = 14;

const gridEl = document.getElementById('layoutGrid');

if (gridEl) {
    for (let i = 0; i < ROWS * COLS; i++) {
        const cell = document.createElement('div');
        cell.className = 'layout-cell';

        // คลิกเพื่อสลับ เทา ↔ เขียว
        cell.addEventListener('click', () => {
            cell.classList.toggle('layout-cell--active');
        });

        gridEl.appendChild(cell);
    }
}

// แสดงปีใน footer
const yearSpan = document.getElementById('year');
if (yearSpan) {
    yearSpan.textContent = new Date().getFullYear();
}
