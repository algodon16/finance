<div class="modal-overlay" id="recordExpenseModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Record Actual Expense</h3>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="recordExpenseForm">
                @csrf
                <div class="form-group">
                    <label>Actual Amount (PHP) <span class="required">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="actual_amount" class="form-control" id="recordExpenseAmount" required>
                </div>
                <div class="form-group">
                    <label>Transaction Date <span class="required">*</span></label>
                    <input type="date" name="transaction_date" class="form-control" id="recordExpenseDate" required>
                </div>
                <div class="form-group">
                    <label>Vendor / Payee <span style="color:#64748b;">(optional)</span></label>
                    <input type="text" name="vendor" class="form-control" id="recordExpenseVendor">
                </div>
                <div class="form-group">
                    <label>Payment Method <span class="required">*</span></label>
                    <select name="payment_method" class="form-control" id="recordExpenseMethod" required>
                        @foreach(\App\Models\Expense::PAYMENT_METHODS as $m)
                            <option value="{{ $m }}">{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Payment Reference <span style="color:#64748b;">(optional)</span></label>
                    <input type="text" name="payment_reference" class="form-control" id="recordExpenseRef">
                </div>
                <div class="form-group">
                    <label>Remarks <span style="color:#64748b;">(optional)</span></label>
                    <textarea name="remarks" class="form-control" rows="2" id="recordExpenseRemarks"></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-simulate>Cancel</button>
            <button type="submit" form="recordExpenseForm" class="btn btn-primary">Record Actual Expense</button>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var btns = document.querySelectorAll('[data-open-record-expense]');
        btns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-expense-id');
                var form = document.getElementById('recordExpenseForm');
                if (!form) return;
                form.action = "{{ url('admin/expenses') }}/" + id + "/record-actual";
                if (!document.getElementById('recordExpenseDate').value) {
                    document.getElementById('recordExpenseDate').value = new Date().toISOString().slice(0, 10);
                }
                var modal = document.getElementById('recordExpenseModal');
                if (modal) modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        });
    });
</script>
