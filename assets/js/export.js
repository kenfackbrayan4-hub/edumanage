/* ================================================================
   EduManage — Universal Export Helper
   Provides CSV, printable PDF (via browser print), and table copy
   ================================================================ */

// ── CSV export from any HTML table ───────────────────────────────
function exportTableCSV(tableId, filename) {
  const table = document.getElementById(tableId);
  if (!table) { console.error('Table not found:', tableId); return; }
  const rows  = [...table.querySelectorAll('tr')];
  const csv   = rows.map(row => {
    const cells = [...row.querySelectorAll('th, td')];
    return cells.map(c => {
      const text = c.innerText.replace(/"/g, '""').replace(/\n/g, ' ').trim();
      return `"${text}"`;
    }).join(',');
  }).join('\n');
  downloadCSV(csv, filename);
}

// ── CSV export from a JS data array ──────────────────────────────
function exportDataCSV(headers, rows, filename) {
  const csv = [
    headers.map(h => `"${h}"`).join(','),
    ...rows.map(r => r.map(c => `"${String(c||'').replace(/"/g,'""')}"`).join(','))
  ].join('\n');
  downloadCSV(csv, filename);
}

function downloadCSV(csv, filename) {
  const bom  = '\uFEFF'; // UTF-8 BOM for Excel compatibility
  const blob = new Blob([bom + csv], { type: 'text/csv;charset=utf-8;' });
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a');
  a.href     = url;
  a.download = filename.endsWith('.csv') ? filename : filename + '.csv';
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

// ── Print-to-PDF: wrap a section in a print-friendly layout ──────
function printSection(title, contentId) {
  const content = document.getElementById(contentId);
  if (!content) return;

  const printWin = window.open('', '_blank', 'width=900,height=700');
  printWin.document.write(`
    <!DOCTYPE html>
    <html>
    <head>
      <meta charset="UTF-8">
      <title>${title} — EduManage</title>
      <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { padding: 24px; font-size: 12px; color: #0f172a; }
        h1   { font-size: 18px; font-weight: 800; margin-bottom: 4px; color: #1e3a8a; }
        .subtitle { font-size: 11px; color: #64748b; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th { background: #1e3a8a; color: white; padding: 7px 10px; text-align: left; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-size: 12px; }
        tr:nth-child(even) td { background: #f8fafc; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 10px; font-weight: 700; }
        .print-footer { margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 10px; color: #94a3b8; display: flex; justify-content: space-between; }
        @media print { body { padding: 0; } }
      </style>
    </head>
    <body>
      <h1>${title}</h1>
      <div class="subtitle">IME University, Douala — EduManage v3.0 — Printed: ${new Date().toLocaleString('en-GB')}</div>
      ${content.innerHTML}
      <div class="print-footer">
        <span>EduManage — IME University</span>
        <span>Generated: ${new Date().toLocaleString('en-GB')}</span>
      </div>
    </body>
    </html>`);
  printWin.document.close();
  printWin.focus();
  setTimeout(() => { printWin.print(); }, 600);
}

// ── Add export toolbar to any card ───────────────────────────────
// Usage: addExportBar('card-id', 'table-id', 'filename', 'Report Title')
function addExportBar(cardHeaderId, tableId, filename, title) {
  const header = document.getElementById(cardHeaderId);
  if (!header) return;
  const bar = document.createElement('div');
  bar.style.cssText = 'display:flex;gap:6px;';
  bar.innerHTML = `
    <button class="btn btn-sm btn-outline" onclick="exportTableCSV('${tableId}','${filename}')" title="Export to CSV / Excel">
      <i class="fas fa-file-csv"></i> CSV
    </button>
    <button class="btn btn-sm btn-outline" onclick="printSection('${title}','${tableId}')" title="Print / Save as PDF">
      <i class="fas fa-print"></i> Print
    </button>`;
  header.appendChild(bar);
}
