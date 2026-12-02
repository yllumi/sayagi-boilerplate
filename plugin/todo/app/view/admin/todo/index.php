<div class="content" x-data="todoApp()" x-init="load()">

    <div class="page-heading">
        <div class="d-flex justify-content-between align-items-center">
            <h3><?php echo $page_title; ?></h3>
            <div class="d-flex gap-2">
                <a href="<?php echo site_url('/todo'); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                    <i class="bi bi-box-arrow-up-right"></i> Lihat Frontend
                </a>
                <button class="btn btn-primary" @click="openCreate()">
                    <i class="bi bi-plus-lg"></i> Tambah Todo
                </button>
            </div>
        </div>
    </div>

    <div class="page-content">
        <div class="card">
            <div class="card-body">

                <!-- Toolbar -->
                <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="text-muted">Tampilkan</span>
                        <select class="form-select" style="width:80px" x-model.number="perPage" @change="goPage(1)">
                            <option>10</option>
                            <option>25</option>
                            <option>50</option>
                        </select>
                        <span class="text-muted">data</span>

                        <select class="form-select ms-2" style="width:160px" x-model="statusFilter" @change="goPage(1)">
                            <option value="">Semua status</option>
                            <option value="pending">Aktif</option>
                            <option value="done">Selesai</option>
                        </select>
                    </div>
                    <div class="input-group" style="max-width:280px">
                        <input type="text" class="form-control" placeholder="Cari judul todo..."
                            x-model="search" @input.debounce.350ms="goPage(1)">
                        <button class="btn btn-outline-secondary" x-show="search" @click="search=''; goPage(1)">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width:60px">ID</th>
                                <th>Judul</th>
                                <th style="width:120px">Status</th>
                                <th style="width:170px">Dibuat</th>
                                <th style="width:140px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="loading">
                                <tr><td colspan="5">
                                    <div class="d-flex flex-column align-items-center py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <span class="text-muted mt-2">Memuat data...</span>
                                    </div>
                                </td></tr>
                            </template>

                            <template x-if="!loading && rows.length === 0">
                                <tr><td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                    Tidak ada data
                                </td></tr>
                            </template>

                            <template x-for="row in rows" :key="row.id">
                                <tr>
                                    <td class="text-muted" x-text="row.id"></td>
                                    <td>
                                        <span class="fw-semibold"
                                            :class="{ 'text-decoration-line-through text-muted': row.status === 'done' }"
                                            x-text="row.title"></span>
                                    </td>
                                    <td>
                                        <span class="badge" :class="statusClass(row.status)" x-text="statusLabel(row.status)"></span>
                                    </td>
                                    <td class="text-muted small" x-text="formatDate(row.created_at)"></td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-sm me-1"
                                                :class="row.status === 'done' ? 'btn-success' : 'btn-outline-success'"
                                                @click="toggleRow(row)"
                                                :title="row.status === 'done' ? 'Aktifkan kembali' : 'Tandai selesai'">
                                                <i class="bi" :class="row.status === 'done' ? 'bi-arrow-counterclockwise' : 'bi-check2'"></i>
                                            </button>
                                            <button class="btn btn-sm btn-warning me-1" @click="openEdit(row)" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" @click="deleteRow(row)" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="text-muted small">
                        Menampilkan <strong x-text="filtered === 0 ? 0 : (page - 1) * perPage + 1"></strong> ke
                        <strong x-text="Math.min(page * perPage, filtered)"></strong> dari
                        <strong x-text="filtered"></strong> data
                    </span>
                    <nav aria-label="Page navigation">
                        <ul class="pagination mb-0">
                            <li class="page-item" :class="page === 1 ? 'disabled' : ''">
                                <button class="page-link" @click="goPage(1)" :disabled="page === 1">
                                    <i class="bi bi-skip-backward"></i>
                                </button>
                            </li>
                            <li class="page-item" :class="page === 1 ? 'disabled' : ''">
                                <button class="page-link" @click="goPage(page - 1)" :disabled="page === 1">
                                    Sebelumnya
                                </button>
                            </li>
                            <li class="page-item" :class="page >= pages ? 'disabled' : ''">
                                <button class="page-link" @click="goPage(page + 1)" :disabled="page >= pages">
                                    Selanjutnya
                                </button>
                            </li>
                            <li class="page-item" :class="page >= pages ? 'disabled' : ''">
                                <button class="page-link" @click="goPage(pages)" :disabled="page >= pages">
                                    <i class="bi bi-skip-forward"></i>
                                </button>
                            </li>
                        </ul>
                    </nav>
                </div>

            </div>
        </div>
    </div>

    <!-- Modal Create / Edit -->
    <div class="modal fade" id="todoModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" x-text="editId ? 'Edit Todo' : 'Tambah Todo'"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" x-show="formError" x-text="formError"></div>

                    <div class="mb-3">
                        <label class="form-label">Judul <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" x-model="form.title" maxlength="255"
                            placeholder="Contoh: Menyusun laporan bulanan">
                    </div>

                    <div class="mb-0">
                        <label class="form-label">Status</label>
                        <select class="form-select" x-model="form.status">
                            <option value="pending">Aktif</option>
                            <option value="done">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" @click="save()" :disabled="formLoading">
                        <span x-show="formLoading" class="spinner-border spinner-border-sm me-1"></span>
                        <span x-text="editId ? 'Simpan' : 'Tambah'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function todoApp() {
    return {
        rows: [],
        loading: false,
        page: 1,
        perPage: 10,
        total: 0,
        filtered: 0,
        pages: 0,
        search: '',
        statusFilter: '',

        modal: null,
        editId: null,
        form: { title: '', status: 'pending' },
        formError: '',
        formLoading: false,

        load() {
            this.goPage(1);
        },

        goPage(p) {
            if (p < 1 || (this.pages > 0 && p > this.pages)) return;
            this.page = p;
            this.loadData();
        },

        async loadData() {
            this.loading = true;
            const params = new URLSearchParams({
                page: this.page,
                per_page: this.perPage,
                search: this.search,
                status: this.statusFilter,
            });
            try {
                const res  = await fetch(`<?php echo site_url('/app/todo/data'); ?>?` + params, {
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                this.rows     = data.rows || [];
                this.total    = data.total || 0;
                this.filtered = data.filtered || 0;
                this.pages    = data.pages || 0;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        openCreate() {
            this.editId    = null;
            this.form      = { title: '', status: 'pending' };
            this.formError = '';
            this.getModal().show();
        },

        openEdit(row) {
            this.editId    = row.id;
            this.form      = { title: row.title || '', status: row.status || 'pending' };
            this.formError = '';
            this.getModal().show();
        },

        getModal() {
            if (!this.modal) this.modal = new bootstrap.Modal(document.getElementById('todoModal'));
            return this.modal;
        },

        async save() {
            this.formError = '';
            if (!this.form.title.trim()) {
                this.formError = 'Judul todo wajib diisi.';
                return;
            }

            this.formLoading = true;
            try {
                const base = `<?php echo site_url('/app/todo'); ?>`;
                const url  = this.editId ? `${base}/${this.editId}/update` : `${base}/store`;
                const res  = await fetch(url, {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json' },
                    body:    new URLSearchParams(this.form),
                });
                const data = await res.json();
                if (data.success) {
                    this.getModal().hide();
                    this.loadData();
                    this.showToast(data.message, 'success');
                } else {
                    this.formError = data.message || 'Gagal menyimpan todo.';
                }
            } catch (e) {
                this.formError = 'Terjadi kesalahan. Coba lagi.';
            } finally {
                this.formLoading = false;
            }
        },

        toggleRow(row) {
            fetch(`<?php echo site_url('/app/todo'); ?>/${row.id}/toggle`, { method: 'POST' })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        this.loadData();
                        this.showToast(data.message, 'success');
                    } else {
                        alert('Error: ' + (data.message || 'Gagal memperbarui todo.'));
                    }
                })
                .catch(err => alert('Error: ' + err.message));
        },

        deleteRow(row) {
            if (!confirm(`Hapus todo "${row.title}"?`)) return;
            fetch(`<?php echo site_url('/app/todo'); ?>/${row.id}/delete`, { method: 'POST' })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        this.loadData();
                        this.showToast(data.message, 'success');
                    } else {
                        alert('Error: ' + (data.message || 'Gagal menghapus todo.'));
                    }
                })
                .catch(err => alert('Error: ' + err.message));
        },

        statusLabel(status) {
            return { pending: 'Aktif', done: 'Selesai' }[status] || status;
        },

        statusClass(status) {
            return { pending: 'text-bg-secondary', done: 'text-bg-success' }[status] || 'text-bg-light';
        },

        formatDate(date) {
            if (!date) return '-';
            return new Date(date).toLocaleDateString('id-ID', {
                year: 'numeric', month: 'short', day: 'numeric'
            });
        },

        showToast(msg, type) {
            const toast = document.createElement('div');
            toast.className = `toast align-items-center text-bg-${type} border-0 position-fixed bottom-0 end-0 m-3`;
            toast.setAttribute('role', 'alert');
            toast.innerHTML = `<div class="d-flex"><div class="toast-body">${msg}</div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
            document.body.appendChild(toast);
            const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
            bsToast.show();
            toast.addEventListener('hidden.bs.toast', () => toast.remove());
        },
    };
}
</script>
