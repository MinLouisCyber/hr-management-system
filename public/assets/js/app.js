(() => {
  const qs = (selector, root = document) => root.querySelector(selector);
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const dateVi = value => /^\d{4}-\d{2}-\d{2}$/.test(String(value ?? '')) ? value.split('-').reverse().join('/') : '—';
  const routeUrl = (route, params = {}) => `${window.location.pathname}?${new URLSearchParams({route, ...params})}`;
  const toast = (message, error = false) => {
    const element = qs('#app-toast');
    if (!element || !window.bootstrap) { alert(message); return; }
    qs('.toast-body', element).textContent = message;
    element.style.background = error ? '#b3344b' : '#263c61';
    bootstrap.Toast.getOrCreateInstance(element, {delay: 3500}).show();
  };
  qs('[data-sidebar-toggle]')?.addEventListener('click', () => qs('#sidebar')?.classList.toggle('sidebar--open'));
  const shell = qs('.app-shell');
  if (shell && localStorage.getItem('qlnv-sidebar-collapsed') === '1') shell.classList.add('app-shell--collapsed');
  qs('[data-sidebar-collapse]')?.addEventListener('click', () => {
    shell?.classList.toggle('app-shell--collapsed');
    localStorage.setItem('qlnv-sidebar-collapsed', shell?.classList.contains('app-shell--collapsed') ? '1' : '0');
  });
  document.querySelectorAll('.employee-detail__nav-link').forEach(link => link.addEventListener('click', () => {
    document.querySelectorAll('.employee-detail__nav-link').forEach(item => item.classList.remove('employee-detail__nav-link--active'));
    link.classList.add('employee-detail__nav-link--active');
  }));
  document.addEventListener('click', event => {
    if (!event.target.closest('#sidebar,[data-sidebar-toggle]')) qs('#sidebar')?.classList.remove('sidebar--open');
  });
  // List pages share the same top bar as the employee list. Keep module links in its title menu.
  if (document.body.classList.contains('app-body--list-header')) {
    const tabs = qs('.page-content > .module-tabs');
    const heading = qs('.page-content > .page-heading');
    const title = heading?.querySelector('h1');
    if (tabs && title) {
      const dropdown = document.createElement('div');
      dropdown.className = 'dropdown module-heading__dropdown';
      const button = document.createElement('button');
      button.className = 'module-heading__button';
      button.type = 'button';
      button.setAttribute('data-bs-toggle', 'dropdown');
      button.setAttribute('aria-expanded', 'false');
      button.setAttribute('aria-label', `Chuyển phân hệ, hiện tại ${title.textContent.trim()}`);
      title.replaceWith(dropdown);
      button.append(title);
      button.insertAdjacentHTML('beforeend', '<i class="bi bi-chevron-down" aria-hidden="true"></i>');
      dropdown.append(button);
      const menu = document.createElement('ul');
      menu.className = 'dropdown-menu module-heading__menu';
      tabs.querySelectorAll('.module-tabs__link').forEach(link => {
        const item = document.createElement('li');
        const option = link.cloneNode(true);
        option.className = `dropdown-item${link.classList.contains('module-tabs__link--active') ? ' active' : ''}`;
        item.append(option);
        menu.append(item);
      });
      dropdown.append(menu);
      tabs.remove();
    }
  }
  document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  }));
  document.querySelectorAll('[data-ajax-form]').forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = qs('[type="submit"],button', form);
    if (button) button.disabled = true;
    try {
      const response = await fetch(form.action, {method:'POST',body:new FormData(form),headers:{'X-Requested-With':'XMLHttpRequest'}});
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.error || 'Không thực hiện được.');
      toast(data.message || 'Thành công.');
      window.setTimeout(() => window.location.reload(), 550);
    } catch (error) { toast(error.message, true); if (button) button.disabled = false; }
  }));
  document.querySelectorAll('[data-fill-modal]').forEach(button => button.addEventListener('click', () => {
    const selector = button.dataset.bsTarget;
    const modal = selector ? qs(selector) : null;
    if (!modal) return;
    let values;
    try { values = JSON.parse(button.dataset.fillModal); } catch { return; }
    qs('form', modal)?.reset();
    Object.entries(values).forEach(([key, value]) => {
      const field = modal.querySelector(`[name="${CSS.escape(key)}"]`);
      if (field) field.value = value ?? '';
    });
    const name = qs('[data-review-name]', modal);
    if (name) name.textContent = values.full_name ?? '';
  }));
  const departmentModal = qs('#department-modal');
  if (departmentModal) {
    const filterManagers = () => {
      const departmentId = qs('[name="id"]', departmentModal)?.value;
      const selector = qs('[name="manager_employee_id"]', departmentModal);
      if (!selector) return;
      [...selector.options].forEach(option => {
        if (!option.value) return;
        option.hidden = !departmentId || option.dataset.departmentId !== departmentId;
      });
      if (selector.selectedOptions[0]?.hidden) selector.value = '';
    };
    departmentModal.addEventListener('show.bs.modal', filterManagers);
    departmentModal.addEventListener('hidden.bs.modal', () => qs('form', departmentModal)?.reset());
  }
  const employeeFilter = qs('[data-employee-filter]');
  if (employeeFilter) {
    let timer;
    let requestSequence = 0;
    const tableBody = qs('#employee-table-body');
    const selectAll = qs('[data-employee-select-all]');
    const selectionBar = qs('[data-employee-selection]');
    const updateSelection = () => {
      const boxes = [...tableBody.querySelectorAll('[data-employee-select]')];
      const selected = boxes.filter(box => box.checked).map(box => Number(box.value));
      const count = selected.length;
      qs('[data-employee-selected-count]').textContent = String(count);
      selectionBar.hidden = count === 0;
      const openSelected = qs('[data-employee-open-selected]');
      openSelected.hidden = count !== 1;
      if (count === 1) openSelected.href = routeUrl('employees.show', {id: selected[0]});
      const exportSelected = qs('[data-employee-export-selected]');
      if (exportSelected && count) exportSelected.href = routeUrl('report.employees', {ids: selected.join(',')});
      selectAll.checked = boxes.length > 0 && count === boxes.length;
      selectAll.indeterminate = count > 0 && count < boxes.length;
    };
    selectAll?.addEventListener('change', () => {
      tableBody.querySelectorAll('[data-employee-select]').forEach(box => { box.checked = selectAll.checked; });
      updateSelection();
    });
    tableBody?.addEventListener('change', event => {
      if (event.target.matches('[data-employee-select]')) updateSelection();
    });
    tableBody?.addEventListener('click', event => {
      if (event.target.closest('a,button,input,label,select,textarea')) return;
      const row = event.target.closest('[data-employee-href]');
      if (row && !window.getSelection()?.toString()) window.location.assign(row.dataset.employeeHref);
    });
    tableBody?.addEventListener('keydown', event => {
      if (event.target.matches('[data-employee-href]') && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        window.location.assign(event.target.dataset.employeeHref);
      }
    });
    qs('[data-employee-clear-selection]')?.addEventListener('click', () => {
      tableBody.querySelectorAll('[data-employee-select]').forEach(box => { box.checked = false; });
      updateSelection();
    });
    const renderRow = row => {
      const detail = routeUrl('employees.show', {id: row.id});
      const avatar = row.avatar ? `<img src="${escapeHtml(row.avatar)}" alt="">` : escapeHtml(row.full_name).slice(0, 1);
      const gender = {male: 'Nam', female: 'Nữ', other: 'Khác'}[row.gender] || '—';
      const email = row.email ? `<a class="employee-list__email" href="mailto:${escapeHtml(row.email)}" title="${escapeHtml(row.email)}">${escapeHtml(row.email)}</a>` : '—';
      return `<tr class="employee-list__row" data-employee-href="${detail}" tabindex="0" aria-label="Xem hồ sơ ${escapeHtml(row.full_name)}"><td class="employee-list__check"><input class="form-check-input" type="checkbox" data-employee-select value="${Number(row.id)}" aria-label="Chọn ${escapeHtml(row.full_name)}"></td><td><a class="employee-list__code" href="${detail}">${escapeHtml(row.employee_code)}</a></td><td><a class="person-cell employee-list__person" href="${detail}"><span class="person-cell__avatar employee-list__avatar employee-list__avatar--tone${Number(row.id) % 6}">${avatar}</span><strong>${escapeHtml(row.full_name)}</strong></a></td><td>${gender}</td><td>${dateVi(row.birthday)}</td><td>${escapeHtml(row.phone || '—')}</td><td>${email}</td><td>${escapeHtml(row.department_name)}</td><td>${escapeHtml(row.position_name)}</td></tr>`;
    };
    const update = async () => {
      const params = new URLSearchParams(new FormData(employeeFilter));
      params.set('page', '1');
      const sequence = ++requestSequence;
      try {
        const response = await fetch(`${window.location.pathname}?${params}`, {headers:{'X-Requested-With':'XMLHttpRequest'}});
        if (!response.ok) return;
        const result = await response.json();
        if (sequence !== requestSequence) return;
        qs('#employee-total').textContent = result.total;
        tableBody.innerHTML = result.rows.map(renderRow).join('');
        updateSelection();
        const empty = qs('#employee-empty');
        if (empty) empty.hidden = result.rows.length > 0;
        qs('[data-employee-page-status]').textContent = `Trang 1 / ${result.pages}`;
        const previous = qs('[data-employee-prev]');
        const next = qs('[data-employee-next]');
        const setLink = (link, page, disabled) => {
          if (!link) return;
          const linkParams = new URLSearchParams(params);
          linkParams.set('page', String(page));
          link.href = `${window.location.pathname}?${linkParams}`;
          link.classList.toggle('table-pagination__button--disabled', disabled);
          link.setAttribute('aria-disabled', String(disabled));
          link.tabIndex = disabled ? -1 : 0;
        };
        setLink(previous, 1, true);
        setLink(next, 2, result.pages <= 1);
        window.history.replaceState(null, '', `${window.location.pathname}?${params}`);
      } catch { /* Keep the existing table if the request fails. */ }
    };
    employeeFilter.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(update, 300); });
    employeeFilter.addEventListener('change', update);
    qs('[data-employee-page-size]')?.addEventListener('change', event => {
      qs('[data-employee-page-size-field]').value = event.target.value;
      update();
    });
  }
  document.querySelectorAll('.app-body--module .surface-card .data-table').forEach(table => {
    if (table.closest('.employee-list__card')) return;
    const wrapper = table.closest('.table-responsive');
    const body = table.tBodies[0];
    if (!wrapper || !body) return;
    const rows = [...body.rows];
    const card = table.closest('.surface-card');
    const filterBar = qs('.filter-bar', card);
    const search = document.createElement('label');
    search.className = 'module-list__search';
    search.innerHTML = '<i class="bi bi-search" aria-hidden="true"></i><input type="search" placeholder="Tìm nhanh trong danh sách" aria-label="Tìm nhanh trong danh sách">';
    if (filterBar) filterBar.prepend(search);
    else {
      const toolbar = document.createElement('div');
      toolbar.className = 'module-list__toolbar';
      toolbar.append(search);
      toolbar.insertAdjacentHTML('beforeend', '<span class="module-list__hint">Tìm theo thông tin đang hiển thị</span>');
      wrapper.insertAdjacentElement('beforebegin', toolbar);
    }
    const searchInput = qs('input', search);
    const normalizeText = value => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').toLocaleLowerCase('vi');
    let query = '';
    const route = new URLSearchParams(window.location.search).get('route') || 'table';
    const storageKey = `qlnv-page-size-${route}`;
    let perPage = 10;
    try {
      const saved = Number(sessionStorage.getItem(storageKey));
      if ([10,20,50,100].includes(saved)) perPage = saved;
    } catch { /* Browsers may disable session storage. */ }
    let page = 1;
    const pager = document.createElement('div');
    pager.className = 'table-pagination';
    pager.innerHTML = `<div class="table-pagination__summary"><span>Tổng số: <strong data-pagination-total>${rows.length}</strong></span><label class="table-pagination__size">Hiển thị <select data-pagination-size aria-label="Số dòng mỗi trang"><option value="10">10 dòng</option><option value="20">20 dòng</option><option value="50">50 dòng</option><option value="100">100 dòng</option></select></label></div><div class="table-pagination__navigation"><span data-pagination-status aria-live="polite"></span><div class="table-pagination__buttons"><button class="table-pagination__button" type="button" data-pagination-prev aria-label="Trang trước"><i class="bi bi-chevron-left" aria-hidden="true"></i></button><button class="table-pagination__button" type="button" data-pagination-next aria-label="Trang sau"><i class="bi bi-chevron-right" aria-hidden="true"></i></button></div></div>`;
    wrapper.insertAdjacentElement('afterend', pager);
    const searchEmpty = document.createElement('div');
    searchEmpty.className = 'empty-state';
    searchEmpty.textContent = 'Không tìm thấy dữ liệu phù hợp.';
    searchEmpty.hidden = true;
    wrapper.insertAdjacentElement('afterend', searchEmpty);
    const sizeSelect = qs('[data-pagination-size]', pager);
    const previous = qs('[data-pagination-prev]', pager);
    const next = qs('[data-pagination-next]', pager);
    sizeSelect.value = String(perPage);
    const render = () => {
      const filtered = query ? rows.filter(row => normalizeText(row.textContent).includes(query)) : rows;
      const pages = Math.max(1, Math.ceil(filtered.length / perPage));
      page = Math.min(Math.max(1, page), pages);
      rows.forEach(row => { row.hidden = true; });
      filtered.slice((page - 1) * perPage, page * perPage).forEach(row => { row.hidden = false; });
      wrapper.scrollTop = 0;
      qs('[data-pagination-total]', pager).textContent = String(filtered.length);
      searchEmpty.hidden = !query || filtered.length > 0 || rows.length === 0;
      qs('[data-pagination-status]', pager).textContent = `Trang ${page} / ${pages}`;
      previous.disabled = page <= 1;
      next.disabled = page >= pages;
    };
    searchInput.addEventListener('input', () => { query = normalizeText(searchInput.value.trim()); page = 1; render(); });
    searchInput.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); });
    sizeSelect.addEventListener('change', () => {
      perPage = Number(sizeSelect.value);
      page = 1;
      try { sessionStorage.setItem(storageKey, String(perPage)); } catch { /* Optional preference. */ }
      render();
    });
    previous.addEventListener('click', () => { page--; render(); });
    next.addEventListener('click', () => { page++; render(); });
    if (['attendance', 'leaves', 'payroll', 'reports', 'users'].includes(route)) {
      rows.forEach(row => {
        const link = route === 'payroll' ? row.querySelector('a[href*="route=payroll.show"]') : row.querySelector('a.employee-name-link');
        if (!link) return;
        row.classList.add('module-list__row');
        row.dataset.rowHref = link.href;
        row.tabIndex = 0;
        row.setAttribute('aria-label', route === 'payroll' ? 'Xem phiếu lương' : 'Xem hồ sơ nhân viên');
      });
      body.addEventListener('click', event => {
        if (event.target.closest('a,button,input,form,label,select,textarea')) return;
        const row = event.target.closest('[data-row-href]');
        if (row && !window.getSelection()?.toString()) window.location.assign(row.dataset.rowHref);
      });
      body.addEventListener('keydown', event => {
        if (event.target.matches('[data-row-href]') && (event.key === 'Enter' || event.key === ' ')) {
          event.preventDefault();
          window.location.assign(event.target.dataset.rowHref);
        }
      });
    }
    render();
  });
  document.querySelectorAll('[data-unique-field]').forEach(field => field.addEventListener('blur', async () => {
    const message = document.querySelector(`[data-unique-message="${field.dataset.uniqueField}"]`);
    if (!message || !field.value.trim()) { if (message) message.textContent=''; return; }
    const form = field.closest('form');
    const id = form?.querySelector('[name="id"]')?.value || 0;
    try {
      const response = await fetch(routeUrl('employees.unique',{field:field.dataset.uniqueField,value:field.value.trim(),id}));
      const result = await response.json();
      message.textContent = result.available ? 'Có thể sử dụng' : 'Giá trị này đã tồn tại';
      message.style.color = result.available ? '#12845d' : '#c0394d';
      field.setCustomValidity(result.available ? '' : 'Giá trị đã tồn tại');
    } catch { message.textContent=''; }
  }));
  const username = qs('[data-username-check]');
  username?.addEventListener('blur', async () => {
    const message = qs('[data-username-message]');
    if (!username.value.trim()) return;
    try {
      const response = await fetch(routeUrl('users.unique',{username:username.value.trim()}));
      const result = await response.json();
      message.textContent = result.available ? 'Có thể sử dụng' : 'Tên đăng nhập đã tồn tại';
      message.style.color = result.available ? '#12845d' : '#c0394d';
      username.setCustomValidity(result.available ? '' : 'Tên đăng nhập đã tồn tại');
    } catch { message.textContent=''; }
  });
})();
