<!-- Modal Tambah Customer (langsung simpan per customer) -->
<button type="button" id="btn-show-add-customer" style="display: none;" data-bs-toggle="modal"
    data-bs-target="#modal-add-customer"></button>
<div class="modal fade" id="modal-add-customer" aria-hidden="true" tabindex="-1"
    aria-labelledby="modal-add-customer-title">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-add-customer-title">Tambah Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="form-add-customer" onsubmit="SalesPlan.saveCustomer(this, event)">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Customer</label>
                        <select id="add_customer_id" class="form-control" style="width: 100%;"></select>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="mb-3">
                                <label class="form-label">Type</label>
                                <select id="add_visit_type" class="form-control">
                                    @foreach ($visit_types as $v)
                                        <option value="{{ $v['id'] }}">{{ $v['term_id'] . ' - ' . $v['keterangan'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="mb-3">
                                <label class="form-label">Kategori</label>
                                <select id="add_type" class="form-control">
                                    <option value="PERMANEN">PERMANEN</option>
                                    <option value="EXTRA CALL">EXTRA CALL</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Visit Day</label>
                        @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $day => $label)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="add_visit_{{ $day }}">
                                <label class="form-check-label" for="add_visit_{{ $day }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Note</label>
                        <input type="text" id="add_note" class="form-control" placeholder="Optional">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success">Simpan Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>
