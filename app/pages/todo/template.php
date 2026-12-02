<div id="page-todo" class="todo-page py-4" x-data="{
    todos: [],
    loading: false,
    saving: false,
    newTitle: '',
    filter: 'all',
    apiBase: '<?php echo site_url('/api/todo'); ?>',
    modal: null,
    editId: null,
    form: { title: '', status: 'pending' },
    formError: '',
    formLoading: false,

    get doneCount() {
        return this.todos.filter(todo => todo.status === 'done').length;
    },

    init() {
        this.load();
    },

    async setFilter(filter) {
        this.filter = filter;
        await this.load();
    },

    async load() {
        this.loading = true;
        try {
            const params = new URLSearchParams({ per_page: 100 });
            if (this.filter !== 'all') params.set('status', this.filter);

            const data = await this.request('?' + params.toString(), null, 'GET');
            this.todos = data.data || [];
        } catch (e) {
            this.showToast(e.message || 'Gagal memuat todo.', 'danger');
        } finally {
            this.loading = false;
        }
    },

    async create() {
        const title = this.newTitle.trim();
        if (!title) {
            this.showToast('Judul todo wajib diisi.', 'danger');
            return;
        }

        this.saving = true;
        try {
            await this.request('', { title });
            this.newTitle = '';
            await this.load();
            this.showToast('Todo ditambahkan.', 'success');
        } catch (e) {
            this.showToast(e.message, 'danger');
        } finally {
            this.saving = false;
        }
    },

    openCreate() {
        this.editId = null;
        this.form = { title: '', status: 'pending' };
        this.formError = '';
        this.getModal().show();
    },

    openEdit(todo) {
        this.editId = todo.id;
        this.form = { title: todo.title || '', status: todo.status || 'pending' };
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
            const path = this.editId ? '/' + this.editId + '/update' : '';
            await this.request(path, this.form);
            this.getModal().hide();
            await this.load();
            this.showToast(this.editId ? 'Todo diperbarui.' : 'Todo ditambahkan.', 'success');
        } catch (e) {
            this.formError = e.message;
        } finally {
            this.formLoading = false;
        }
    },

    async toggle(todo) {
        try {
            await this.request('/' + todo.id + '/toggle', {});
            this.showToast('Status todo diperbarui.', 'success');
        } catch (e) {
            this.showToast(e.message, 'danger');
        }
        await this.load();
    },

    async remove(todo) {
        if (!confirm('Hapus todo ini?')) return;

        try {
            await this.request('/' + todo.id + '/delete', {});
            await this.load();
            this.showToast('Todo dihapus.', 'success');
        } catch (e) {
            this.showToast(e.message, 'danger');
        }
    },

    async request(path, payload, method = 'POST') {
        const options = {
            method: method,
            headers: { Accept: 'application/json' },
        };
        if (method === 'POST') {
            options.headers['Content-Type'] = 'application/x-www-form-urlencoded';
            options.body = new URLSearchParams(payload || {});
        }

        const res = await fetch(this.apiBase + path, options);
        const data = await res.json().catch(() => null);
        if (!res.ok || !data || !data.success) {
            throw new Error((data && data.message) || 'Terjadi kesalahan.');
        }
        return data;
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

    showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast align-items-center text-bg-' + type + ' border-0 position-fixed bottom-0 end-0 m-3';
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `<div class='d-flex'><div class='toast-body'>${message}</div><button type='button' class='btn-close me-2 m-auto' data-bs-dismiss='toast'></button></div>`;
        document.body.appendChild(toast);
        const instance = new bootstrap.Toast(toast, { delay: 2500 });
        instance.show();
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
    }
}">
    <div class="container">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1">Todo List</h1>
                <p class="text-muted mb-0 small">Kelola daftar tugas harian Anda.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="/" class="btn btn-outline-secondary">
                    <i class="bi bi-house-door me-1"></i> Beranda
                </a>
                <button type="button" class="btn btn-primary" @click="openCreate()">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Todo
                </button>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 text-uppercase text-muted mb-3">Tambah cepat</h2>
                        <form @submit.prevent="create()">
                            <div class="mb-2">
                                <input type="text" class="form-control" placeholder="Apa yang mau dikerjakan?"
                                    x-model="newTitle" maxlength="255">
                            </div>
                            <button type="submit" class="btn btn-primary w-100" :disabled="saving">
                                <span x-show="!saving">Tambah</span>
                                <span x-show="saving" x-cloak>Menyimpan...</span>
                            </button>
                        </form>

                        <hr>

                        <h2 class="h6 text-uppercase text-muted mb-2">Filter</h2>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm"
                                :class="filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'"
                                @click="setFilter('all')">Semua</button>
                            <button type="button" class="btn btn-sm"
                                :class="filter === 'pending' ? 'btn-primary' : 'btn-outline-secondary'"
                                @click="setFilter('pending')">Aktif</button>
                            <button type="button" class="btn btn-sm"
                                :class="filter === 'done' ? 'btn-primary' : 'btn-outline-secondary'"
                                @click="setFilter('done')">Selesai</button>
                        </div>

                        <p class="mb-0 mt-3 small text-muted">
                            <span x-text="doneCount"></span> dari <span x-text="todos.length"></span> todo selesai
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">

                        <div x-show="loading" x-cloak class="text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <div class="text-muted small mt-2">Memuat todo...</div>
                        </div>

                        <div x-show="!loading && todos.length === 0" x-cloak class="text-center py-5 text-muted">
                            <i class="bi bi-check2-circle fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada todo pada filter ini.
                        </div>

                        <ul class="list-group list-group-flush" x-show="!loading && todos.length > 0" x-cloak>
                            <template x-for="todo in todos" :key="todo.id">
                                <li class="list-group-item px-0 d-flex align-items-start gap-3">
                                    <button type="button" class="btn btn-link p-0 text-decoration-none"
                                        @click="toggle(todo)"
                                        :title="todo.status === 'done' ? 'Aktifkan kembali' : 'Tandai selesai'">
                                        <i class="bi fs-5"
                                            :class="todo.status === 'done' ? 'bi-check-circle-fill text-success' : 'bi-circle'"></i>
                                    </button>

                                    <div class="flex-grow-1" style="min-width:0">
                                        <div class="fw-semibold" :class="{ 'todo-title-done': todo.status === 'done' }"
                                            x-text="todo.title"></div>
                                        <div class="todo-meta mt-1">
                                            <span class="badge" :class="statusClass(todo.status)"
                                                x-text="statusLabel(todo.status)"></span>
                                            <span class="ms-2" x-text="formatDate(todo.created_at)"></span>
                                        </div>
                                    </div>

                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-secondary"
                                            @click="openEdit(todo)" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger"
                                            @click="remove(todo)" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </li>
                            </template>
                        </ul>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah / Edit -->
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

<style>
    [x-cloak] { display: none !important; }
    #page-todo { min-height: 100vh; background: var(--ultra-light-primary, #f9f9f4); }
    #page-todo .todo-title-done { text-decoration: line-through; opacity: .6; }
    #page-todo .todo-meta { font-size: .8rem; color: #8e8e93; }
</style>
