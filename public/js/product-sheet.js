(() => {
    const sheet = document.getElementById('product-sheet');
    if (!sheet) return;
    const rows = [...sheet.querySelectorAll('tr[data-id]')];
    const cells = row => [...row.querySelectorAll('[data-field]')];
    const save = document.getElementById('sheet-save');
    const reset = document.getElementById('sheet-reset');
    const message = document.getElementById('sheet-message');
    let busy = false;
    rows.forEach(row => cells(row).forEach(cell => { cell.dataset.original = cell.value; }));
    const dirty = () => rows.filter(row => cells(row).some(cell => cell.value !== cell.dataset.original));
    function refresh() {
        rows.forEach(row => cells(row).forEach(cell => cell.classList.toggle('changed', cell.value !== cell.dataset.original)));
        const count = dirty().length;
        document.getElementById('sheet-count').textContent = count ? `${count} product(s) with unsaved changes` : 'No unsaved changes';
        save.disabled = reset.disabled = busy || !count;
    }
    sheet.addEventListener('input', event => {
        event.target.removeAttribute('aria-invalid');
        refresh();
    });
    sheet.addEventListener('keydown', event => {
        if (!event.target.matches('[data-field]') || event.key !== 'Enter' || event.altKey) return;
        event.preventDefault();
        const row = event.target.closest('tr');
        const next = rows[rows.indexOf(row) + (event.shiftKey ? -1 : 1)];
        if (next) cells(next)[cells(row).indexOf(event.target)].focus();
    });
    // Parse tab-separated clipboard data, including quoted multiline Excel cells.
    function parseClipboard(text) {
        const result = [[]]; let value = ''; let quoted = false;
        text = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n');
        for (let i = 0; i < text.length; i++) {
            const char = text[i];
            if (char === '"' && (quoted || value === '')) {
                if (quoted && text[i + 1] === '"') { value += '"'; i++; }
                else quoted = !quoted;
            } else if (!quoted && (char === '\t' || char === '\n')) {
                result[result.length - 1].push(value); value = '';
                if (char === '\n') result.push([]);
            } else value += char;
        }
        result[result.length - 1].push(value);
        if (text.endsWith('\n')) result.pop();
        return result;
    }
    sheet.addEventListener('paste', event => {
        if (!event.target.matches('[data-field]') || busy) return;
        const text = event.clipboardData.getData('text/plain');
        if (!/[\t\r\n]/.test(text)) return;
        event.preventDefault();
        const grid = parseClipboard(text);
        const row = event.target.closest('tr');
        const startRow = rows.indexOf(row), startCol = cells(row).indexOf(event.target);
        if (startRow + grid.length > rows.length || grid.some(values => startCol + values.length > 6)) {
            message.textContent = 'Paste exceeds the visible sheet. Paste fewer rows or columns. Nothing was pasted.'; return;
        }
        const assignments = [];
        for (let r = 0; r < grid.length; r++) {
            for (let c = 0; c < grid[r].length; c++) {
                const cell = cells(rows[startRow + r])[startCol + c];
                const value = grid[r][c];
                if (cell.type === 'number' && (value.trim() === '' || !Number.isFinite(Number(value)) || Number(value) < 0 || (cell.dataset.field === 'stock' && !Number.isInteger(Number(value))))) {
                    message.textContent = 'Paste contains an invalid price or quantity. Use plain numbers without currency symbols. Nothing was pasted.'; return;
                }
                assignments.push([cell, value]);
            }
        }
        assignments.forEach(([cell, value]) => { cell.value = value; });
        message.textContent = 'Pasted. Review the highlighted cells, then save.';
        refresh();
    });
    reset.addEventListener('click', () => {
        if (!confirm('Discard all unsaved changes on this page?')) return;
        rows.forEach(row => cells(row).forEach(cell => { cell.value = cell.dataset.original; cell.removeAttribute('aria-invalid'); }));
        message.textContent = ''; refresh();
    });
    window.addEventListener('beforeunload', event => {
        if (dirty().length || busy) { event.preventDefault(); event.returnValue = ''; }
    });
    save.addEventListener('click', async () => {
        const changed = dirty();
        const invalid = changed.flatMap(cells).find(cell => !cell.checkValidity());
        if (invalid) { invalid.reportValidity(); return; }
        const payload = changed.map(row => Object.assign({id: Number(row.dataset.id), revision: row.dataset.revision}, ...cells(row).map(cell => ({[cell.dataset.field]: cell.value}))));
        busy = true; refresh();
        sheet.querySelectorAll('input,textarea,button').forEach(control => { control.disabled = true; });
        message.textContent = 'Saving changes…';
        try {
            const response = await fetch(sheet.dataset.url, {
                method: 'PATCH', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': sheet.dataset.token},
                body: JSON.stringify({branch_id: Number(sheet.dataset.branch), rows: payload})
            });
            const result = await response.json();
            if (!response.ok) {
                Object.keys(result.errors || {}).forEach(key => {
                    const [, index, field] = key.split('.');
                    const row = changed[Number(index)];
                    if (row) cells(row).filter(cell => cell.dataset.field === field || field === 'revision').forEach(cell => cell.setAttribute('aria-invalid', 'true'));
                });
                throw new Error(Object.values(result.errors || {}).flat().join('\n') || result.message || 'Could not save changes.');
            }
            result.rows.forEach(saved => {
                const row = rows.find(row => Number(row.dataset.id) === saved.id);
                row.dataset.revision = saved.revision;
                cells(row).forEach(cell => { cell.value = saved[cell.dataset.field] ?? ''; cell.dataset.original = cell.value; cell.removeAttribute('aria-invalid'); });
            });
            message.textContent = result.message;
        } catch (error) {
            message.textContent = `Changes remain in the sheet. ${error.message} If the connection was lost, reload and check the saved values before retrying.`;
        } finally {
            busy = false;
            sheet.querySelectorAll('input,textarea,button').forEach(control => { control.disabled = false; });
            refresh();
        }
    });
    sheet.dataset.ready = 'true';
    message.textContent = '';
    refresh();
})();
