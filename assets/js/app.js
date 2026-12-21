(function () {
  'use strict';

  const FLASH_KEY = 'smk_flash_message';

  function setFlash(type, message) {
    try {
      sessionStorage.setItem(FLASH_KEY, JSON.stringify({ type, message }));
    } catch (_) {}
  }

  function consumeFlash() {
    try {
      const raw = sessionStorage.getItem(FLASH_KEY);
      if (!raw) return null;
      sessionStorage.removeItem(FLASH_KEY);
      return JSON.parse(raw);
    } catch (_) {
      return null;
    }
  }

  function showAlert(type, message) {
    const container = document.getElementById('alert-container');
    if (!container || !message) return;

    container.innerHTML = '';
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.setAttribute('role', 'alert');

    const textSpan = document.createElement('span');
    textSpan.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'alert-close';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.textContent = '×';
    closeBtn.addEventListener('click', () => {
      alertDiv.remove();
    });

    alertDiv.appendChild(textSpan);
    alertDiv.appendChild(closeBtn);
    container.appendChild(alertDiv);
  }

  function renderStoredFlash() {
    const flash = consumeFlash();
    if (flash && flash.message) {
      showAlert(flash.type || 'info', flash.message);
    }
  }

  function clearFieldErrors(form) {
    form.querySelectorAll('.field-error').forEach((el) => {
      el.textContent = '';
    });
  }

  function showFieldErrors(form, errors) {
    if (!errors || typeof errors !== 'object') return;
    Object.entries(errors).forEach(([field, msg]) => {
      const target = form.querySelector(`[data-error-for="${field}"]`);
      if (target) {
        target.textContent = String(msg);
      }
    });
  }

  async function apiFetch(url, options = {}) {
    const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
    const fetchOptions = {
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
      },
      ...options,
    };

    const response = await fetch(url, fetchOptions);
    let data = null;
    try {
      data = await response.json();
    } catch (_) {
      data = { success: false, message: 'Respons server tidak valid.' };
    }

    if (response.status === 401 && !options.skipAuthRedirect) {
      setFlash('error', data.message || 'Silakan login terlebih dahulu.');
      window.location.href = 'login.html';
      throw new Error('Unauthorized');
    }

    return { ok: response.ok, status: response.status, data };
  }

  async function loadCurrentUser() {
    const { ok, data } = await apiFetch('api/auth/me.php', { method: 'GET' });
    if (!ok || !data.success) {
      window.location.href = 'login.html';
      return null;
    }

    const userBadge = document.getElementById('nav-user-name');
    if (userBadge && data.data) {
      userBadge.textContent = `${data.data.full_name} (${data.data.email})`;
    }

    const userAvatar = document.querySelector('.account-avatar');
    if (userAvatar && data.data && data.data.full_name) {
      userAvatar.textContent = data.data.full_name.trim().charAt(0).toUpperCase();
    }

    const logoutBtn = document.getElementById('btn-logout');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', async () => {
        logoutBtn.disabled = true;
        try {
          const res = await apiFetch('api/auth/logout.php', {
            method: 'POST',
            skipAuthRedirect: true,
          });
          setFlash('success', res.data.message || 'Logout berhasil.');
        } catch (_) {
          setFlash('info', 'Sesi diakhiri.');
        }
        window.location.href = 'login.html';
      });
    }

    return data.data;
  }

  function confirmDeleteDialog(contactName) {
    return new Promise((resolve) => {
      const backdrop = document.getElementById('delete-modal');
      const nameTarget = document.getElementById('delete-modal-name');
      const cancelBtn = document.getElementById('delete-modal-cancel');
      const confirmBtn = document.getElementById('delete-modal-confirm');

      if (!backdrop || !cancelBtn || !confirmBtn) {
        resolve(window.confirm(`Apakah Anda yakin ingin menghapus kontak "${contactName}"?`));
        return;
      }

      if (nameTarget) {
        nameTarget.textContent = contactName;
      }
      backdrop.classList.add('open');

      const cleanup = (result) => {
        backdrop.classList.remove('open');
        cancelBtn.removeEventListener('click', onCancel);
        confirmBtn.removeEventListener('click', onConfirm);
        backdrop.removeEventListener('click', onBackdropClick);
        document.removeEventListener('keydown', onKeyDown);
        resolve(result);
      };

      const onCancel = () => cleanup(false);
      const onConfirm = () => cleanup(true);
      const onBackdropClick = (e) => {
        if (e.target === backdrop) cleanup(false);
      };
      const onKeyDown = (e) => {
        if (e.key === 'Escape') cleanup(false);
      };

      cancelBtn.addEventListener('click', onCancel);
      confirmBtn.addEventListener('click', onConfirm);
      backdrop.addEventListener('click', onBackdropClick);
      document.addEventListener('keydown', onKeyDown);
    });
  }

  async function initIndexPage() {
    try {
      const res = await apiFetch('api/auth/me.php', {
        method: 'GET',
        skipAuthRedirect: true,
      });
      if (res.ok && res.data.success) {
        window.location.replace('contacts.html');
        return;
      }
    } catch (_) {}
    window.location.replace('login.html');
  }

  function initLoginPage() {
    renderStoredFlash();

    const form = document.getElementById('login-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearFieldErrors(form);

      const submitBtn = form.querySelector('button[type="submit"]');
      submitBtn.disabled = true;

      const payload = {
        email: form.email.value.trim(),
        password: form.password.value,
      };

      try {
        const res = await apiFetch('api/auth/login.php', {
          method: 'POST',
          body: JSON.stringify(payload),
          skipAuthRedirect: true,
        });

        if (!res.ok || !res.data.success) {
          showAlert('error', res.data.message || 'Login gagal.');
          showFieldErrors(form, res.data.errors);
          return;
        }

        setFlash('success', res.data.message || 'Login berhasil.');
        window.location.href = 'contacts.html';
      } catch (_) {
        showAlert('error', 'Tidak dapat terhubung ke server.');
      } finally {
        submitBtn.disabled = false;
      }
    });
  }

  function initRegisterPage() {
    renderStoredFlash();

    const form = document.getElementById('register-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearFieldErrors(form);

      const submitBtn = form.querySelector('button[type="submit"]');
      submitBtn.disabled = true;

      const payload = {
        full_name: form.full_name.value.trim(),
        email: form.email.value.trim(),
        password: form.password.value,
        password_confirmation: form.password_confirmation.value,
      };

      try {
        const res = await apiFetch('api/auth/register.php', {
          method: 'POST',
          body: JSON.stringify(payload),
          skipAuthRedirect: true,
        });

        if (!res.ok || !res.data.success) {
          showAlert('error', res.data.message || 'Registrasi gagal.');
          showFieldErrors(form, res.data.errors);
          return;
        }

        setFlash('success', res.data.message || 'Registrasi berhasil! Silakan login.');
        window.location.href = 'login.html';
      } catch (_) {
        showAlert('error', 'Tidak dapat terhubung ke server.');
      } finally {
        submitBtn.disabled = false;
      }
    });
  }

  async function initContactsPage() {
    renderStoredFlash();
    const user = await loadCurrentUser();
    if (!user) return;

    const params = new URLSearchParams(window.location.search);
    const state = {
      keyword: params.get('keyword') || '',
      page: Math.max(1, parseInt(params.get('page') || '1', 10) || 1),
      page_size: Math.min(100, Math.max(1, parseInt(params.get('page_size') || '20', 10) || 20)),
    };

    const searchForm = document.getElementById('search-form');
    const keywordInput = document.getElementById('search-keyword');
    const pageSizeSelect = document.getElementById('page-size');
    const resetBtn = document.getElementById('btn-reset-search');
    const exportPdfBtn = document.getElementById('btn-export-pdf');
    const importPdfInput = document.getElementById('import-pdf-file');

    if (keywordInput) keywordInput.value = state.keyword;
    if (pageSizeSelect) pageSizeSelect.value = String(state.page_size);

    function syncUrlAndExportLink() {
      const q = new URLSearchParams();
      if (state.keyword) q.set('keyword', state.keyword);
      if (state.page > 1) q.set('page', String(state.page));
      if (state.page_size !== 20) q.set('page_size', String(state.page_size));
      const queryStr = q.toString();
      const newUrl = queryStr ? `${window.location.pathname}?${queryStr}` : window.location.pathname;
      window.history.replaceState({}, '', newUrl);

      if (exportPdfBtn) {
        const exportQuery = state.keyword ? `?keyword=${encodeURIComponent(state.keyword)}` : '';
        exportPdfBtn.href = `api/contacts/print.php${exportQuery}`;
      }
      if (resetBtn) {
        resetBtn.style.display = state.keyword ? 'inline-flex' : 'none';
      }
    }

    async function fetchAndRenderContacts() {
      syncUrlAndExportLink();

      const tbody = document.getElementById('contacts-tbody');
      const paginationBar = document.getElementById('pagination-bar');
      if (!tbody) return;

      tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Memuat data kontak...</td></tr>';

      const query = new URLSearchParams({
        keyword: state.keyword,
        page: String(state.page),
        page_size: String(state.page_size),
      });

      try {
        const res = await apiFetch(`api/contacts/index.php?${query.toString()}`, { method: 'GET' });
        if (!res.ok || !res.data.success) {
          showAlert('error', res.data.message || 'Gagal memuat daftar kontak.');
          tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Gagal memuat data.</td></tr>';
          return;
        }

        const items = res.data.data || [];
        const meta = res.data.meta || { page: 1, page_size: state.page_size, total: 0, total_pages: 1 };
        state.page = meta.page;

        tbody.innerHTML = '';

        if (items.length === 0) {
          const emptyRow = document.createElement('tr');
          const emptyCell = document.createElement('td');
          emptyCell.colSpan = 6;
          emptyCell.className = 'empty-state';
          emptyCell.textContent = state.keyword
            ? `Tidak ada kontak yang cocok dengan kata kunci "${state.keyword}".`
            : 'Belum ada data kontak. Klik "+ Tambah Kontak" untuk menambahkan.';
          emptyRow.appendChild(emptyCell);
          tbody.appendChild(emptyRow);
        } else {
          const startNumber = (meta.page - 1) * meta.page_size + 1;

          items.forEach((contact, idx) => {
            const tr = document.createElement('tr');

            const tdNo = document.createElement('td');
            tdNo.textContent = String(startNumber + idx);

            const tdName = document.createElement('td');
            tdName.textContent = contact.name;

            const tdPhone = document.createElement('td');
            tdPhone.textContent = contact.phone;

            const tdEmail = document.createElement('td');
            tdEmail.textContent = contact.email;

            const tdAddress = document.createElement('td');
            tdAddress.textContent = contact.address || '-';

            const tdActions = document.createElement('td');
            tdActions.className = 'actions-cell';

            const viewLink = document.createElement('a');
            viewLink.className = 'btn btn-secondary btn-sm';
            viewLink.href = `contact-detail.html?id=${encodeURIComponent(contact.id)}`;
            viewLink.textContent = 'Detail';

            const editLink = document.createElement('a');
            editLink.className = 'btn btn-primary btn-sm';
            editLink.href = `contact-form.html?id=${encodeURIComponent(contact.id)}`;
            editLink.textContent = 'Edit';

            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-danger btn-sm';
            delBtn.textContent = 'Hapus';
            delBtn.addEventListener('click', async () => {
              const confirmed = await confirmDeleteDialog(contact.name);
              if (!confirmed) return;

              delBtn.disabled = true;
              try {
                const delRes = await apiFetch(`api/contacts/delete.php?id=${encodeURIComponent(contact.id)}`, {
                  method: 'DELETE',
                });
                if (!delRes.ok || !delRes.data.success) {
                  showAlert('error', delRes.data.message || 'Gagal menghapus kontak.');
                  delBtn.disabled = false;
                  return;
                }
                showAlert('success', delRes.data.message || 'Kontak berhasil dihapus.');
                await fetchAndRenderContacts();
              } catch (_) {
                showAlert('error', 'Gagal terhubung ke server saat menghapus kontak.');
                delBtn.disabled = false;
              }
            });

            tdActions.appendChild(viewLink);
            tdActions.appendChild(editLink);
            tdActions.appendChild(delBtn);

            tr.appendChild(tdNo);
            tr.appendChild(tdName);
            tr.appendChild(tdPhone);
            tr.appendChild(tdEmail);
            tr.appendChild(tdAddress);
            tr.appendChild(tdActions);
            tbody.appendChild(tr);
          });
        }

        renderPagination(paginationBar, meta);
      } catch (err) {
        if (err.message !== 'Unauthorized') {
          showAlert('error', 'Terjadi kesalahan saat menghubungi server.');
        }
      }
    }

    function renderPagination(container, meta) {
      if (!container) return;
      container.innerHTML = '';

      const info = document.createElement('div');
      if (meta.total === 0) {
        info.textContent = 'Menampilkan 0 kontak';
      } else {
        const from = (meta.page - 1) * meta.page_size + 1;
        const to = Math.min(meta.total, meta.page * meta.page_size);
        info.textContent = `Menampilkan ${from}–${to} dari ${meta.total} kontak (Halaman ${meta.page} dari ${meta.total_pages})`;
      }

      const controls = document.createElement('div');
      controls.className = 'pagination-controls';

      const prevBtn = document.createElement('button');
      prevBtn.type = 'button';
      prevBtn.className = 'btn btn-secondary btn-sm';
      prevBtn.textContent = '← Sebelumnya';
      prevBtn.disabled = meta.page <= 1;
      prevBtn.addEventListener('click', () => {
        state.page = Math.max(1, meta.page - 1);
        fetchAndRenderContacts();
      });

      const nextBtn = document.createElement('button');
      nextBtn.type = 'button';
      nextBtn.className = 'btn btn-secondary btn-sm';
      nextBtn.textContent = 'Berikutnya →';
      nextBtn.disabled = meta.page >= meta.total_pages;
      nextBtn.addEventListener('click', () => {
        state.page = Math.min(meta.total_pages, meta.page + 1);
        fetchAndRenderContacts();
      });

      controls.appendChild(prevBtn);
      controls.appendChild(nextBtn);
      container.appendChild(info);
      container.appendChild(controls);
    }

    if (searchForm) {
      searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        state.keyword = keywordInput ? keywordInput.value.trim() : '';
        state.page_size = pageSizeSelect ? parseInt(pageSizeSelect.value, 10) || 20 : 20;
        state.page = 1;
        fetchAndRenderContacts();
      });
    }

    if (pageSizeSelect) {
      pageSizeSelect.addEventListener('change', () => {
        state.page_size = parseInt(pageSizeSelect.value, 10) || 20;
        state.page = 1;
        fetchAndRenderContacts();
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        state.keyword = '';
        state.page = 1;
        if (keywordInput) keywordInput.value = '';
        fetchAndRenderContacts();
      });
    }

    if (importPdfInput) {
      importPdfInput.addEventListener('change', async () => {
        const file = importPdfInput.files && importPdfInput.files[0];
        if (!file) return;

        const formData = new FormData();
        formData.append('pdf', file);
        importPdfInput.disabled = true;

        try {
          const res = await apiFetch('api/contacts/import-pdf.php', {
            method: 'POST',
            body: formData,
          });
          if (!res.ok || !res.data.success) {
            showAlert('error', res.data.message || 'Gagal mengimpor PDF kontak.');
            return;
          }

          showAlert('success', res.data.message || 'Import PDF selesai.');
          await fetchAndRenderContacts();
        } catch (err) {
          if (err.message !== 'Unauthorized') {
            showAlert('error', 'Terjadi kesalahan saat mengimpor PDF kontak.');
          }
        } finally {
          importPdfInput.value = '';
          importPdfInput.disabled = false;
        }
      });
    }

    await fetchAndRenderContacts();
  }

  async function initContactDetailPage() {
    renderStoredFlash();
    const user = await loadCurrentUser();
    if (!user) return;

    const params = new URLSearchParams(window.location.search);
    const id = parseInt(params.get('id') || '0', 10);
    if (!id || id < 1) {
      setFlash('error', 'ID kontak tidak valid.');
      window.location.href = 'contacts.html';
      return;
    }

    try {
      const res = await apiFetch(`api/contacts/show.php?id=${encodeURIComponent(id)}`, { method: 'GET' });
      if (!res.ok || !res.data.success) {
        setFlash('error', res.data.message || 'Kontak tidak ditemukan.');
        window.location.href = 'contacts.html';
        return;
      }

      const c = res.data.data;
      document.getElementById('detail-name').textContent = c.name;
      document.getElementById('detail-phone').textContent = c.phone;
      document.getElementById('detail-email').textContent = c.email;
      document.getElementById('detail-address').textContent = c.address || '-';
      document.getElementById('detail-notes').textContent = c.notes || '-';
      document.getElementById('detail-created').textContent = c.created_at;
      document.getElementById('detail-updated').textContent = c.updated_at;

      const editBtn = document.getElementById('btn-edit-contact');
      if (editBtn) {
        editBtn.href = `contact-form.html?id=${encodeURIComponent(c.id)}`;
      }

      const delBtn = document.getElementById('btn-delete-contact');
      if (delBtn) {
        delBtn.addEventListener('click', async () => {
          const confirmed = await confirmDeleteDialog(c.name);
          if (!confirmed) return;

          delBtn.disabled = true;
          try {
            const delRes = await apiFetch(`api/contacts/delete.php?id=${encodeURIComponent(c.id)}`, {
              method: 'DELETE',
            });
            if (!delRes.ok || !delRes.data.success) {
              showAlert('error', delRes.data.message || 'Gagal menghapus kontak.');
              delBtn.disabled = false;
              return;
            }
            setFlash('success', delRes.data.message || 'Kontak berhasil dihapus.');
            window.location.href = 'contacts.html';
          } catch (_) {
            showAlert('error', 'Gagal terhubung ke server.');
            delBtn.disabled = false;
          }
        });
      }
    } catch (err) {
      if (err.message !== 'Unauthorized') {
        showAlert('error', 'Gagal memuat detail kontak.');
      }
    }
  }

  async function initContactFormPage() {
    renderStoredFlash();
    const user = await loadCurrentUser();
    if (!user) return;

    const params = new URLSearchParams(window.location.search);
    const id = parseInt(params.get('id') || '0', 10);
    const isEdit = id > 0;

    const titleEl = document.getElementById('form-title');
    const submitBtn = document.getElementById('btn-submit-contact');
    const form = document.getElementById('contact-form');
    if (!form) return;

    if (isEdit) {
      if (titleEl) titleEl.textContent = 'Edit Kontak';
      if (submitBtn) submitBtn.textContent = 'Simpan Perubahan';

      try {
        const res = await apiFetch(`api/contacts/show.php?id=${encodeURIComponent(id)}`, { method: 'GET' });
        if (!res.ok || !res.data.success) {
          setFlash('error', res.data.message || 'Kontak tidak ditemukan.');
          window.location.href = 'contacts.html';
          return;
        }
        const c = res.data.data;
        form.name.value = c.name || '';
        form.phone.value = c.phone || '';
        form.email.value = c.email || '';
        form.address.value = c.address || '';
        form.notes.value = c.notes || '';
      } catch (err) {
        if (err.message !== 'Unauthorized') {
          showAlert('error', 'Gagal memuat data kontak.');
        }
        return;
      }
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearFieldErrors(form);
      submitBtn.disabled = true;

      const payload = {
        name: form.name.value.trim(),
        phone: form.phone.value.trim(),
        email: form.email.value.trim(),
        address: form.address.value.trim(),
        notes: form.notes.value.trim(),
      };

      const url = isEdit
        ? `api/contacts/update.php?id=${encodeURIComponent(id)}`
        : 'api/contacts/create.php';
      const method = isEdit ? 'PUT' : 'POST';

      try {
        const res = await apiFetch(url, {
          method,
          body: JSON.stringify(payload),
        });

        if (!res.ok || !res.data.success) {
          showAlert('error', res.data.message || 'Gagal menyimpan data kontak.');
          showFieldErrors(form, res.data.errors);
          return;
        }

        setFlash('success', res.data.message || 'Kontak berhasil disimpan.');
        window.location.href = 'contacts.html';
      } catch (err) {
        if (err.message !== 'Unauthorized') {
          showAlert('error', 'Tidak dapat terhubung ke server.');
        }
      } finally {
        submitBtn.disabled = false;
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const page = document.body.getAttribute('data-page');
    switch (page) {
      case 'index':
        initIndexPage();
        break;
      case 'login':
        initLoginPage();
        break;
      case 'register':
        initRegisterPage();
        break;
      case 'contacts':
        initContactsPage();
        break;
      case 'contact-detail':
        initContactDetailPage();
        break;
      case 'contact-form':
        initContactFormPage();
        break;
      default:
        renderStoredFlash();
    }
  });
})();
