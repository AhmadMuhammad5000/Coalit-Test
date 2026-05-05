<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Products</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h1 class="h3 m-0">Product Stock</h1>
                <a href="/" class="btn btn-outline-secondary btn-sm">Home</a>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form id="product-form" class="row g-3">
                        <input type="hidden" name="id" id="record-id" value="">

                        <div class="col-md-6">
                            <label for="product-name" class="form-label">Product name</label>
                            <input type="text" class="form-control" id="product-name" name="product_name" required>
                        </div>

                        <div class="col-md-3">
                            <label for="quantity" class="form-label">Quantity in stock</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="0" step="1" required>
                        </div>

                        <div class="col-md-3">
                            <label for="price" class="form-label">Price per item</label>
                            <input type="number" class="form-control" id="price" name="price" min="0" step="0.01" required>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary" id="submit-btn">Add</button>
                            <button type="button" class="btn btn-outline-secondary d-none" id="cancel-edit">Cancel edit</button>
                            <div class="ms-auto small text-muted" id="status"></div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0" id="products-table">
                            <thead>
                            <tr>
                                <th>Product name</th>
                                <th class="text-end">Quantity in stock</th>
                                <th class="text-end">Price per item</th>
                                <th>Datetime submitted</th>
                                <th class="text-end">Total value number</th>
                                <th class="text-end">Action</th>
                            </tr>
                            </thead>
                            <tbody id="table-body">
                            </tbody>
                            <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Sum total</th>
                                <th class="text-end" id="grand-total"></th>
                                <th></th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const initialPayload = @json(['rows' => $rows ?? [], 'grandTotal' => $grandTotal ?? 0]);
</script>
<script>
    const statusEl = document.getElementById('status');
    const tableBody = document.getElementById('table-body');
    const grandTotalEl = document.getElementById('grand-total');
    const form = document.getElementById('product-form');
    const submitBtn = document.getElementById('submit-btn');
    const cancelEditBtn = document.getElementById('cancel-edit');
    const recordIdEl = document.getElementById('record-id');

    function money(value) {
        const number = Number(value || 0);
        return number.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function setStatus(text) {
        statusEl.textContent = text || '';
    }

    function setEditMode(id) {
        recordIdEl.value = id || '';
        const isEditing = !!recordIdEl.value;
        submitBtn.textContent = isEditing ? 'Update' : 'Add';
        cancelEditBtn.classList.toggle('d-none', !isEditing);
    }

    function render(payload) {
        initialPayload.rows = payload.rows || [];
        initialPayload.grandTotal = payload.grandTotal || 0;

        const rows = initialPayload.rows || [];
        tableBody.innerHTML = '';

        for (const row of rows) {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${escapeHtml(row.product_name)}</td>
                <td class="text-end">${Number(row.quantity || 0).toLocaleString()}</td>
                <td class="text-end">${money(row.price)}</td>
                <td>${formatDate(row.created_at)}</td>
                <td class="text-end">${money(row.total_value)}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-action="edit" data-id="${row.id}">Edit</button>
                </td>
            `;
            tableBody.appendChild(tr);
        }

        grandTotalEl.textContent = money(initialPayload.grandTotal || 0);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function formatDate(iso) {
        if (!iso) return '';
        try {
            const date = new Date(iso);
            return date.toLocaleString();
        } catch (e) {
            return iso;
        }
    }

    async function fetchJson(url, options) {
        const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const response = await fetch(url, {
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
            },
            ...options,
        });

        const data = await response.json().catch(() => null);
        if (!response.ok) {
            const message = (data && (data.message || data.error)) ? (data.message || data.error) : 'Request failed.';
            throw new Error(message);
        }
        return data;
    }

    async function refresh() {
        setStatus('Refreshing...');
        try {
            const payload = await fetchJson('{{ route('products.data') }}');
            render(payload);
            setStatus('');
        } catch (e) {
            setStatus(e.message);
        }
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        setStatus('Saving...');

        const formData = new FormData(form);
        const id = recordIdEl.value;

        try {
            let payload;
            if (id) {
                formData.append('_method', 'PUT');
                payload = await fetchJson(`{{ url('/products') }}/${encodeURIComponent(id)}`, { method: 'POST', body: formData });
            } else {
                payload = await fetchJson(`{{ route('products.store') }}`, { method: 'POST', body: formData });
            }

            render(payload);
            form.reset();
            setEditMode('');
            setStatus('Saved.');
            setTimeout(() => setStatus(''), 1200);
        } catch (err) {
            setStatus(err.message || 'Could not save.');
        }
    });

    cancelEditBtn.addEventListener('click', () => {
        form.reset();
        setEditMode('');
        setStatus('');
    });

    tableBody.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-action="edit"]');
        if (!btn) return;

        const id = btn.getAttribute('data-id');
        const row = (initialPayload.rows || []).find(r => r.id === id) || null;
        if (!row) {
            // If initial list is stale, just refresh and try again.
            refresh();
            return;
        }

        document.getElementById('product-name').value = row.product_name || '';
        document.getElementById('quantity').value = row.quantity ?? '';
        document.getElementById('price').value = row.price ?? '';
        setEditMode(id);
    });

    render(initialPayload);
</script>
</body>
</html>
