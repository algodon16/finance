@extends('layouts.staff')

@section('title', 'Create Budget Request')

@section('content')
<div class="br-page">

    <div class="br-header no-print">
        <h1 class="br-title">Create Budget Request</h1>
        <p class="br-subtitle">Fill out the details below to submit a budget request. Ensure that all information is accurate and complete.</p>
    </div>

    <form id="budgetRequestForm" method="POST" action="{{ route('staff.budget-requests.store') }}" enctype="multipart/form-data">
        @csrf

        <!-- REQUEST INFORMATION -->
        <section class="br-card">
            <div class="br-card-head">
                <h2 class="br-card-title">Request Information</h2>
            </div>
            <div class="br-grid br-grid-3">
                <div class="br-field">
                    <label>Request Title <span class="br-req">*</span></label>
                    <input type="text" name="budget_name" class="br-input" required value="{{ old('budget_name') }}" placeholder="e.g. Laboratory Equipment Request">
                </div>
                <div class="br-field">
                    <label>Department</label>
                    <input type="text" class="br-input" readonly value="{{ $department }}">
                    <input type="hidden" name="department" value="{{ $department }}">
                </div>
                <div class="br-field">
                    <label>Budget Category <span class="br-req">*</span></label>
                    <select name="budget_category" id="budgetCategory" class="br-input" required>
                        <option value="">Select category</option>
                        @foreach($categories as $c)
                            <option value="{{ $c }}" {{ old('budget_category') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="br-field">
                    <label>Fund Source <span class="br-req">*</span></label>
                    <select name="funding_source" class="br-input" required>
                        <option value="">Select fund source</option>
                        @foreach($fundSources as $fs)
                            <option value="{{ $fs }}" {{ old('funding_source') === $fs ? 'selected' : '' }}>{{ $fs }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="br-field">
                    <label>Academic Year / Budget Period <span class="br-req">*</span></label>
                    <input type="text" name="academic_year" class="br-input" required value="{{ old('academic_year', $academicYear) }}">
                </div>
                <div class="br-field">
                    <label>Date Needed <span class="br-req">*</span></label>
                    <input type="date" name="date_needed" class="br-input" required value="{{ old('date_needed') }}">
                </div>
                <div class="br-field">
                    <label>Estimated Total Amount</label>
                    <input type="text" id="estimatedTotal" class="br-input br-readonly" readonly value="₱0.00">
                    <input type="hidden" name="requested_amount" id="requested_amount_input" value="0">
                </div>
            </div>
        </section>

        <!-- ITEMIZED BUDGET BREAKDOWN -->
        <section class="br-card">
            <div class="br-card-head br-card-head-split">
                <div>
                    <h2 class="br-card-title">Itemized Budget Breakdown</h2>
                    <p class="br-card-desc">Add the items, quantity, and estimated cost for this request.</p>
                </div>
                <button type="button" id="addItemBtn" class="br-btn br-btn-primary br-btn-sm">+ Add Item</button>
            </div>
            <div class="br-table-wrap">
                <table class="br-table" id="itemTable">
                    <thead>
                        <tr>
                            <th class="br-col-num">#</th>
                            <th>Item Name</th>
                            <th>Item Description</th>
                            <th>Unit of Measurement</th>
                            <th class="br-col-qty">Quantity</th>
                            <th class="br-col-price">Unit Price (₱)</th>
                            <th class="br-col-sub">Subtotal (₱)</th>
                            <th class="br-col-act">Action</th>
                        </tr>
                    </thead>
                    <tbody id="itemRows"></tbody>
                </table>
            </div>
            <div id="itemEmptyState" class="br-empty">
                <p>No items added yet.</p>
                <span>Click <strong>Add Item</strong> to start building your budget breakdown.</span>
            </div>
            <div class="br-total">
                <span class="br-total-label">Total Requested Amount</span>
                <span class="br-total-value" id="grandTotal">₱0.00</span>
            </div>
            <input type="hidden" name="items" id="items_input">
            <input type="hidden" name="action" id="action_input">
        </section>

        <!-- PURPOSE + SUPPORTING DOCUMENTS (two-column) -->
        <div class="br-grid br-grid-2 br-top-grid">
            <section class="br-card">
                <div class="br-card-head">
                    <h2 class="br-card-title">Purpose and Justification</h2>
                </div>
                <div class="br-field">
                    <label>Purpose <span class="br-req">*</span></label>
                    <textarea name="purpose" id="purposeInput" class="br-input br-input-sm" rows="2" maxlength="250" required placeholder="Short description of the main objective.">{{ old('purpose') }}</textarea>
                    <span class="br-counter" id="purposeCounter">0 / 250</span>
                </div>
                <div class="br-field">
                    <label>Justification <span class="br-req">*</span></label>
                    <textarea name="justification" id="justificationInput" class="br-input br-input-tall" rows="3" maxlength="500" required placeholder="Explain why the department needs the requested budget.">{{ old('justification') }}</textarea>
                    <span class="br-counter" id="justificationCounter">0 / 500</span>
                </div>
            </section>

            <section class="br-card">
                <div class="br-card-head">
                    <h2 class="br-card-title">Supporting Documents</h2>
                </div>
                <p class="br-card-desc">Upload supplier quotations, cost estimates, project proposals, or other relevant documents.</p>
                <div id="dropzone" class="br-dropzone">
                    <div class="br-dropzone-icon">↑</div>
                    <p class="br-dropzone-title">Drag &amp; drop files here, or <span>browse</span></p>
                    <p class="br-dropzone-hint">PDF, JPG, JPEG, PNG · Max 10 MB per file</p>
                    <input type="file" name="supporting_documents[]" id="fileInput" multiple accept=".pdf,.jpg,.jpeg,.png" hidden>
                </div>
                <div id="docList" class="br-file-list"></div>
                <div id="docError" class="br-upload-error" style="display:none;"></div>
            </section>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="br-actions no-print">
            <div class="br-actions-right">
                <button type="submit" class="br-btn br-btn-secondary" id="saveDraftBtn">Save as Draft</button>
                <button type="submit" class="br-btn br-btn-primary" id="submitBtn">Submit Request</button>
            </div>
        </div>
    </form>
</div>

<style>
.br-page { --br-purple:#6d28d9; --br-purple-dark:#0f2a5a; --br-purple-soft:#f5f3ff; --br-border:#e5e7eb; --br-text:#1e293b; --br-muted:#64748b; }
.br-header { margin: 4px 0 18px; }
.br-title { margin:0; font-size:1.5rem; font-weight:700; color:var(--br-purple-dark); }
.br-subtitle { margin:6px 0 0; color:var(--br-muted); font-size:0.9rem; line-height:1.5; max-width:760px; }

.br-card { background:#fff; border:1px solid var(--br-border); border-radius:12px; padding:16px 18px; margin:0 0 14px; box-shadow:0 1px 3px rgba(15,42,90,.05); }
.br-card-head { margin:0 0 12px; }
.br-card-head-split { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; }
.br-card-title { margin:0; font-size:1.05rem; font-weight:700; color:var(--br-purple-dark); }
.br-card-desc { margin:4px 0 0; color:var(--br-muted); font-size:0.82rem; }

.br-grid { display:grid; gap:14px 18px; }
.br-grid-3 { grid-template-columns:repeat(3, 1fr); }
.br-grid-2 { grid-template-columns:repeat(2, 1fr); margin-top:14px; }
.br-top-grid { margin-top:0; align-items:stretch; }
.br-top-grid > .br-card { margin:0; height:100%; }
.br-field { display:flex; flex-direction:column; gap:6px; }
.br-field-full { grid-column:1 / -1; }
.br-field label { font-size:0.82rem; font-weight:600; color:var(--br-text); }
.br-req { color:#dc2626; }

.br-input { width:100%; box-sizing:border-box; padding:8px 12px; font-size:0.88rem; color:var(--br-text); background:#fff; border:1px solid var(--br-border); border-radius:9px; outline:none; transition:border-color .15s, box-shadow .15s; font-family:inherit; }
.br-input:focus { border-color:var(--br-purple); box-shadow:0 0 0 3px rgba(109,40,217,.12); }
.br-input[readonly] { background:var(--br-purple-soft); color:var(--br-purple-dark); font-weight:600; }
textarea.br-input { resize:vertical; }
textarea.br-input-sm { font-size:0.82rem; padding:7px 10px; line-height:1.4; resize:none; height:56px; }
textarea.br-input-tall { font-size:0.82rem; padding:7px 10px; line-height:1.4; resize:none; height:70px; }
.br-counter { align-self:flex-end; font-size:0.75rem; color:var(--br-muted); }

.br-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:10px 18px; font-size:0.88rem; font-weight:600; border-radius:9px; border:1px solid transparent; cursor:pointer; text-decoration:none; transition:all .15s; font-family:inherit; }
.br-btn-sm { padding:7px 14px; font-size:0.82rem; }
.br-btn-primary { background:var(--br-purple); color:#fff; }
.br-btn-primary:hover { background:var(--br-purple-dark); }
.br-btn-secondary { background:#fff; color:var(--br-purple-dark); border-color:var(--br-purple); }
.br-btn-secondary:hover { background:var(--br-purple-soft); }
.br-btn-ghost { background:transparent; color:var(--br-muted); border-color:var(--br-border); }
.br-btn-ghost:hover { background:#f8fafc; color:var(--br-text); }
.br-btn:disabled { opacity:.55; cursor:not-allowed; }

.br-table-wrap { overflow-x:auto; border:1px solid var(--br-border); border-radius:10px; }
.br-table { width:100%; border-collapse:collapse; min-width:720px; }
.br-table th { background:var(--br-purple-soft); color:var(--br-purple-dark); font-weight:600; font-size:0.78rem; text-align:left; padding:10px 12px; border-bottom:1px solid var(--br-border); white-space:nowrap; }
.br-table td { padding:8px 10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.br-table tbody tr:last-child td { border-bottom:none; }
.br-table .br-input { padding:7px 9px; font-size:0.82rem; border-radius:7px; }
.br-col-num { width:44px; text-align:center; }
.br-col-qty { width:90px; text-align:center; }
.br-col-price { width:130px; text-align:right; }
.br-col-sub { width:130px; text-align:right; }
.br-col-act { width:90px; text-align:center; }
.br-table td.num { text-align:center; color:var(--br-muted); font-weight:600; }
.br-table td.right .br-input { text-align:right; }
.br-subtotal { font-weight:700; color:var(--br-purple-dark); text-align:right; white-space:nowrap; }
.br-remove { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; padding:6px 10px; border-radius:7px; cursor:pointer; font-size:0.78rem; font-weight:600; }
.br-remove:hover { background:#fee2e2; }

.br-empty { text-align:center; padding:26px 12px; color:var(--br-muted); border:1px dashed var(--br-border); border-radius:10px; margin-top:12px; }
.br-empty p { margin:0 0 4px; font-weight:600; color:var(--br-text); }
.br-empty span { font-size:0.82rem; }

.br-total { display:flex; justify-content:flex-end; align-items:center; gap:14px; margin-top:14px; padding:12px 16px; background:var(--br-purple-soft); border-radius:10px; }
.br-total-label { font-size:0.85rem; color:var(--br-purple-dark); font-weight:600; }
.br-total-value { font-size:1.3rem; font-weight:700; color:var(--br-purple-dark); }

.br-dropzone { border:2px dashed #d8b4fe; border-radius:12px; padding:26px 16px; text-align:center; background:#faf5ff; cursor:pointer; transition:all .15s; }
.br-dropzone:hover, .br-dropzone.dragover { border-color:var(--br-purple); background:var(--br-purple-soft); }
.br-dropzone-icon { width:44px; height:44px; margin:0 auto 10px; border-radius:50%; background:var(--br-purple); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.3rem; font-weight:700; }
.br-dropzone-title { margin:0 0 4px; font-weight:600; color:var(--br-text); }
.br-dropzone-title span { color:var(--br-purple-dark); }
.br-dropzone-hint { margin:0; font-size:0.78rem; color:var(--br-muted); }

.br-file-list { margin-top:12px; display:flex; flex-direction:column; gap:8px; }
.br-file { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 14px; border:1px solid var(--br-border); border-radius:9px; background:#fff; }
.br-file-info { display:flex; flex-direction:column; gap:2px; min-width:0; }
.br-file-name { font-weight:600; font-size:0.85rem; color:var(--br-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.br-file-size { font-size:0.75rem; color:var(--br-muted); }
.br-file-remove { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; padding:5px 10px; border-radius:7px; cursor:pointer; font-size:0.76rem; font-weight:600; }
.br-file-remove:hover { background:#fee2e2; }
.br-upload-error { margin-top:10px; padding:10px 14px; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; border-radius:9px; font-size:0.82rem; }

.br-actions { display:flex; justify-content:flex-start; align-items:center; gap:12px; flex-wrap:wrap; margin-top:6px; }
.br-actions-right { display:flex; gap:10px; }

@media (max-width: 992px) {
    .br-grid-3 { grid-template-columns:repeat(2, 1fr); }
}
@media (max-width: 820px) {
    .br-top-grid { grid-template-columns:1fr; }
    .br-top-grid > .br-card { height:auto; }
}
@media (max-width: 640px) {
    .br-grid-3, .br-grid-2 { grid-template-columns:1fr; }
    .br-actions { flex-direction:column-reverse; align-items:stretch; }
    .br-actions-right { flex-direction:column; }
    .br-actions .br-btn { width:100%; }
    .br-total { flex-direction:column; align-items:flex-end; gap:4px; }
}
</style>

<script>
(function(){
    const form = document.getElementById('budgetRequestForm');
    const addBtn = document.getElementById('addItemBtn');
    const rowsBody = document.getElementById('itemRows');
    const emptyState = document.getElementById('itemEmptyState');
    const grandTotalEl = document.getElementById('grandTotal');
    const estimatedEl = document.getElementById('estimatedTotal');
    const grandTotalInput = document.getElementById('requested_amount_input');
    const itemsInput = document.getElementById('items_input');
    let rowCount = 0;

    const money = (v) => '₱' + Number(v || 0).toFixed(2);
    const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[c]));

    function createRow(values = {}){
        const tr = document.createElement('tr');
        tr.className = 'br-item-row';
        tr.dataset.idx = rowCount++;
        tr.innerHTML = `
            <td class="num">${tr.dataset.idx * 1 + 1}</td>
            <td><input type="text" name="item_name[]" class="br-input" value="${escapeHtml(values.item_name ?? '')}" placeholder="Item name"></td>
            <td><input type="text" name="item_description[]" class="br-input" value="${escapeHtml(values.item_description ?? '')}" placeholder="Description"></td>
            <td><input type="text" name="unit_of_measurement[]" class="br-input" value="${escapeHtml(values.unit_of_measurement ?? '')}" placeholder="Unit"></td>
            <td class="right"><input type="number" name="quantity[]" class="br-input" value="${values.quantity ?? 1}" min="1" step="1"></td>
            <td class="right"><input type="number" name="unit_price[]" class="br-input" value="${values.unit_price ?? ''}" min="0.01" step="0.01" placeholder="0.00"></td>
            <td class="br-subtotal">${money(values.subtotal ?? 0)}</td>
            <td style="text-align:center;"><button type="button" class="br-remove" onclick="removeRow(this)">Remove</button></td>
        `;
        rowsBody.appendChild(tr);
        tr.querySelectorAll('input').forEach(inp => inp.addEventListener('input', () => { updateSubtotal(tr); recompute(); }));
        updateEmptyState();
        recompute();
        return tr;
    }

    function updateSubtotal(tr){
        const qty = parseFloat(tr.querySelector('input[name="quantity[]"]').value) || 0;
        const price = parseFloat(tr.querySelector('input[name="unit_price[]"]').value) || 0;
        const sub = (qty * price).toFixed(2);
        tr.querySelector('.br-subtotal').textContent = money(sub);
        tr.dataset.subtotal = sub;
    }

    function recompute(){
        let total = 0;
        rowsBody.querySelectorAll('.br-item-row').forEach(tr => { total += parseFloat(tr.dataset.subtotal || 0); });
        grandTotalEl.textContent = money(total);
        estimatedEl.value = money(total);
        grandTotalInput.value = Number(total).toFixed(2);
    }

    function updateEmptyState(){
        const has = rowsBody.querySelectorAll('.br-item-row').length > 0;
        emptyState.style.display = has ? 'none' : 'block';
    }

    window.removeRow = (btn) => {
        const tr = btn.closest('.br-item-row');
        if(tr) tr.remove();
        renumber();
        updateEmptyState();
        recompute();
    };

    function renumber(){
        rowsBody.querySelectorAll('.br-item-row').forEach((tr, i) => { tr.querySelector('.num').textContent = i + 1; });
    }

    addBtn.addEventListener('click', () => createRow());

    function serializeItems(){
        const items = [];
        const rows = rowsBody.querySelectorAll('.br-item-row');
        rows.forEach(tr => {
            const qty = parseFloat(tr.querySelector('input[name="quantity[]"]').value) || 0;
            const price = parseFloat(tr.querySelector('input[name="unit_price[]"]').value) || 0;
            items.push({
                item_name: tr.querySelector('input[name="item_name[]"]').value.trim(),
                item_description: tr.querySelector('input[name="item_description[]"]').value.trim(),
                unit_of_measurement: tr.querySelector('input[name="unit_of_measurement[]"]').value.trim(),
                quantity: qty,
                unit_price: price,
            });
        });
        return items;
    }

    // Character counters
    const purposeInput = document.getElementById('purposeInput');
    const purposeCounter = document.getElementById('purposeCounter');
    const justificationInput = document.getElementById('justificationInput');
    const justificationCounter = document.getElementById('justificationCounter');
    function updateCounter(input, counter, max){ counter.textContent = input.value.length + ' / ' + max; }
    purposeInput.addEventListener('input', () => updateCounter(purposeInput, purposeCounter, 250));
    justificationInput.addEventListener('input', () => updateCounter(justificationInput, justificationCounter, 500));

    // Drag & drop file upload
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('fileInput');
    const docList = document.getElementById('docList');
    const docError = document.getElementById('docError');
    const MAX_SIZE = 10 * 1024 * 1024;
    const ALLOWED = ['application/pdf','image/jpeg','image/png'];
    const ALLOWED_EXT = ['pdf','jpg','jpeg','png'];
    let dt = new DataTransfer();

    function renderFiles(){
        docList.innerHTML = '';
        Array.from(fileInput.files).forEach((f, i) => {
            const size = (f.size/1024/1024).toFixed(2);
            const div = document.createElement('div');
            div.className = 'br-file';
            div.innerHTML = `<div class="br-file-info"><span class="br-file-name">${escapeHtml(f.name)}</span><span class="br-file-size">${size} MB</span></div><button type="button" class="br-file-remove" data-i="${i}">Remove</button>`;
            div.querySelector('.br-file-remove').addEventListener('click', () => removeFile(i));
            docList.appendChild(div);
        });
    }
    function removeFile(i){
        const files = Array.from(fileInput.files);
        files.splice(i, 1);
        dt = new DataTransfer();
        files.forEach(f => dt.items.add(f));
        fileInput.files = dt.files;
        renderFiles();
    }
    function addFiles(fileList){
        docError.style.display = 'none';
        const incoming = Array.from(fileList);
        const current = Array.from(fileInput.files);
        incoming.forEach(f => {
            const ext = f.name.split('.').pop().toLowerCase();
            if(!ALLOWED_EXT.includes(ext)){ showError(`"${f.name}" is not an allowed file type.`); return; }
            if(f.size > MAX_SIZE){ showError(`"${f.name}" exceeds the 10 MB limit.`); return; }
            if(!current.concat(dt.files ? Array.from(dt.files) : []).some(x => x.name === f.name && x.size === f.size)){
                dt.items.add(f);
            }
        });
        fileInput.files = dt.files;
        renderFiles();
    }
    function showError(msg){
        docError.textContent = msg;
        docError.style.display = 'block';
    }

    dropzone.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('dragover'); });
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
    dropzone.addEventListener('drop', (e) => { e.preventDefault(); dropzone.classList.remove('dragover'); addFiles(e.dataTransfer.files); });
    fileInput.addEventListener('change', () => { addFiles(fileInput.files); });

    // Submit handling
    form.addEventListener('submit', (e) => {
        const items = serializeItems();
        if(items.length === 0){ e.preventDefault(); alert('Add at least one budget item.'); return; }
        for(let i=0;i<items.length;i++){
            if(items[i].item_name === '' || items[i].unit_of_measurement === ''){ e.preventDefault(); alert('Please fill in the item name and unit for all items.'); return; }
            if(items[i].quantity <= 0){ e.preventDefault(); alert('Quantity must be greater than zero for all items.'); return; }
            if(items[i].unit_price <= 0){ e.preventDefault(); alert('Unit price must be greater than zero for all items.'); return; }
        }
        const submitBtn = document.getElementById('submitBtn');
        const actionInput = document.getElementById('action_input');
        if(e.submitter === submitBtn){
            if(!confirm('Submit this budget request for Officer review?')){ e.preventDefault(); return; }
            actionInput.value = 'submit';
        } else {
            actionInput.value = 'draft';
        }
        itemsInput.value = JSON.stringify(items);
        document.getElementById('saveDraftBtn').disabled = true;
        submitBtn.disabled = true;
    });

    // Init
    updateCounter(purposeInput, purposeCounter, 250);
    updateCounter(justificationInput, justificationCounter, 500);
    updateEmptyState();
})();
</script>
@endsection