export function setupResources(root, { apiFetch, statusBadge, showToast }) {
    if (!root) return;
    const find = selector => root.querySelector(selector);
    const dialog = find('dialog');
    const form = find('form');
    const save = find('[type=submit]');
    const add = find('#resource-add');
    const search = find('#resource-search');
    const note = find('#resource-note');
    const tabs = root.querySelectorAll('[data-resource-kind]');
    const labels = { labs: 'lab', categories: 'category', equipment: 'device' };
    const headers = {
        labs: ['Room', 'Building', 'Seats', 'Hours (MYT)', 'Status'],
        categories: ['Category', 'Description', 'Devices'],
        equipment: ['Asset tag', 'Device', 'Category', 'Purchased', 'Status'],
    };
    let kind = 'labs';
    let records;
    let editId;
    let deleting;
    let loading = false;

    function cells(row) {
        if (kind === 'labs') return [row.name, row.building, row.capacity,
            row.opening_time.slice(0, 5) + ' – ' + row.closing_time.slice(0, 5),
            row.is_active ? 'active' : 'disabled'];
        if (kind === 'categories') return [row.name, row.description || '—', row.equipment_count];
        return [row.asset_tag, row.name, records.categories.find(c => c.id === row.category_id)?.name,
            row.purchased_on?.slice(0, 10) || '—', row.status];
    }

    function render() {
        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab.dataset.resourceKind === kind)));
        add.textContent = 'Add ' + labels[kind];
        const needsCategory = kind === 'equipment' && !records?.categories.length;
        add.disabled = loading || !records || needsCategory;
        find('thead').innerHTML = '<tr>' + [...headers[kind], 'Actions'].map(label =>
            '<th class="px-4 py-3">' + label + '</th>').join('') + '</tr>';
        const body = find('tbody');
        body.replaceChildren();
        if (!records || loading) {
            note.textContent = loading ? 'Loading resources…' : 'Could not load resources. Please refresh.';
            return;
        }
        const query = search.value.toLowerCase().trim();
        const rows = records[kind].filter(row => cells(row).join(' ').toLowerCase().includes(query));
        note.textContent = needsCategory ? 'Add a category before registering devices.' :
            rows.length ? rows.length + ' of ' + records[kind].length + ' shown' : 'No matching resources.';
        for (const row of rows) {
            const tr = body.insertRow();
            const values = cells(row);
            values.forEach((value, index) => {
                const cell = tr.insertCell();
                cell.className = 'px-4 py-3 break-words max-w-xs';
                if (kind !== 'categories' && index === values.length - 1) cell.innerHTML = statusBadge(value);
                else cell.textContent = value;
            });
            const actions = tr.insertCell();
            actions.className = 'px-4 py-3 whitespace-nowrap';
            for (const text of kind === 'categories' && !row.equipment_count ? ['Edit', 'Delete'] : ['Edit']) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cursor-pointer mr-3 font-medium ' + (text === 'Edit' ? 'text-indigo-700' : 'text-rose-700');
                btn.textContent = text;
                btn.setAttribute('aria-label', text + ' ' + (row.asset_tag || row.name));
                btn.onclick = () => openEditor(row, text === 'Delete');
                actions.append(btn);
            }
        }
    }

    async function reload() {
        if (loading) return;
        loading = true;
        render();
        try {
            records = (await apiFetch(root.dataset.url)).data;
        } catch (error) {
            records = null;
            showToast(error.message, 'error');
        } finally {
            loading = false;
            render();
        }
    }

    function openEditor(row = {}, remove = false) {
        editId = row.id;
        deleting = remove;
        find('#resource-title').textContent = (remove ? 'Delete ' : editId ? 'Edit ' : 'Add ') + labels[kind];
        save.textContent = remove ? 'Delete category' : 'Save changes';
        find('[role=alert]').textContent = '';
        const fields = find('#resource-fields');
        fields.replaceChildren();
        function field(name, title, type = 'text', options = null, initial = row[name] ?? '') {
            const label = document.createElement('label');
            label.className = 'grid gap-1 text-sm font-medium';
            label.textContent = title;
            const input = document.createElement(options ? 'select' : 'input');
            if (options) {
                for (const [value, caption] of options) input.add(new Option(caption, value));
            } else {
                input.type = type;
                if (type === 'number') input.min = 1;
                if (type === 'text') input.maxLength = name === 'asset_tag' ? 50 : name === 'description' ? 2000 : 100;
            }
            input.name = name;
            input.className = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal';
            input.required = !['description', 'purchased_on'].includes(name);
            if (initial !== '') input.value = initial;
            label.append(input);
            fields.append(label);
        }
        if (remove) {
            fields.textContent = 'Remove the unused category “' + row.name + '”? This cannot be undone.';
        } else {
            field('name', 'Name');
            if (kind === 'categories') field('description', 'Description (optional)');
            if (kind === 'labs') {
                field('building', 'Building');
                field('capacity', 'Capacity', 'number');
                field('opening_time', 'Opens (MYT)', 'time', null, row.opening_time?.slice(0, 5) ?? '08:00');
                field('closing_time', 'Closes (MYT)', 'time', null, row.closing_time?.slice(0, 5) ?? '18:00');
                field('is_active', 'Status', 'select', [[1, 'Active'], [0, 'Disabled']], row.is_active === false ? 0 : 1);
            }
            if (kind === 'equipment') {
                field('asset_tag', 'Asset tag');
                field('category_id', 'Category', 'select', records.categories.map(c => [c.id, c.name]));
                field('purchased_on', 'Purchase date (optional)', 'date', null, row.purchased_on?.slice(0,10));
                if (row.status === 'maintenance') {
                    fields.append('Finish the inspection or repair under Equipment & Maintenance to change status.');
                } else if (editId) {
                    field('status', 'Status', 'select', [['active', 'Active'], ['retired', 'Retired']]);
                }
            }
        }
        dialog.showModal();
    }

    form.onsubmit = async event => {
        event.preventDefault();
        if (save.disabled) return;
        save.disabled = true;
        find('#resource-cancel').disabled = true;
        try {
            const url = root.dataset.url + '/' + kind + (editId ? '/' + editId : '');
            await apiFetch(url, {
                method: deleting ? 'DELETE' : editId ? 'PUT' : 'POST',
                body: Object.fromEntries(new FormData(form)),
            });
            dialog.close();
            search.value = '';
            showToast(deleting ? 'Category deleted.' : 'Resource saved.', 'success');
            await reload();
        } catch (error) {
            find('[role=alert]').textContent = error.message;
        } finally {
            save.disabled = false;
            find('#resource-cancel').disabled = false;
        }
    };
    dialog.oncancel = event => { if (save.disabled) event.preventDefault(); };
    find('#resource-cancel').onclick = () => dialog.close();
    tabs.forEach(tab => tab.onclick = () => {
        kind = tab.dataset.resourceKind;
        search.value = '';
        render();
    });
    search.oninput = render;
    add.onclick = () => openEditor();
    find('#resource-refresh').onclick = reload;
    return reload;
}
