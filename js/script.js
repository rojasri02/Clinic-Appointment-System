
/**
 * ROJA – Clinic Appointment System
 * Frontend UI Enhancements
 */

(function () {
  'use strict';

  /* ------------------------------------------------------------------------
     1. Mobile Sidebar Toggle
     ------------------------------------------------------------------------ */
  function initSidebar() {
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openBtn = document.getElementById('sidebarToggleBtn');
    const closeBtn = document.getElementById('sidebarCloseBtn');

    if (!sidebar) return;

    function openSidebar() {
      sidebar.classList.add('open');
      if (backdrop) backdrop.classList.add('show');
      if (openBtn) openBtn.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
      sidebar.classList.remove('open');
      if (backdrop) backdrop.classList.remove('show');
      if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
    }

    if (openBtn) openBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && sidebar.classList.contains('open')) {
        closeSidebar();
      }
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth >= 992 && sidebar.classList.contains('open')) {
        closeSidebar();
      }
    });
  }

  /* ------------------------------------------------------------------------
     2. Password Visibility Toggle
     ------------------------------------------------------------------------ */
  function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const targetSelector = btn.getAttribute('data-toggle-password');
        const input = document.querySelector(targetSelector);
        if (!input) return;

        const icon = btn.querySelector('i');
        const isPassword = input.getAttribute('type') === 'password';

        input.setAttribute('type', isPassword ? 'text' : 'password');
        btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');

        if (icon) {
          icon.classList.toggle('bi-eye', !isPassword);
          icon.classList.toggle('bi-eye-slash', isPassword);
        }
      });
    });
  }

  /* ------------------------------------------------------------------------
     3. Login Page Helper
     ------------------------------------------------------------------------ */
  function initLoginHelpers() {
    const forgotLink = document.getElementById('forgotPasswordLink');
    const alertBox = document.getElementById('loginAlert');

    if (!forgotLink || !alertBox) return;

    forgotLink.addEventListener('click', function (event) {
      event.preventDefault();

      alertBox.innerHTML =
        '<div class="roja-alert roja-alert-info" role="alert">' +
        '<i class="bi bi-info-circle-fill mt-1 flex-shrink-0"></i>' +
        '<div>This PHP session demo has no email server. Clear your browser cookies or start a new session in XAMPP to reset the session password.</div>' +
        '</div>';

      alertBox.classList.remove('d-none');
    });
  }

  /* ------------------------------------------------------------------------
     4. Booking Form Helper
     ------------------------------------------------------------------------ */
  function initBookingHelpers() {
    const form = document.getElementById('bookingForm');
    if (!form) return;

    const doctorSelect = document.getElementById('bookingDoctor');
    const specInput = document.getElementById('bookingSpecialization');
    const resetBtn = document.getElementById('bookingResetBtn');

    function syncSpecialization() {
      if (!doctorSelect || !specInput) return;

      const selectedOption = doctorSelect.options[doctorSelect.selectedIndex];
      const specialization = selectedOption
        ? selectedOption.getAttribute('data-specialization')
        : '';

      specInput.value = specialization || '';
    }

    if (doctorSelect) {
      doctorSelect.addEventListener('change', syncSpecialization);
      syncSpecialization();
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', function (event) {
        event.preventDefault();

        form.querySelectorAll('input:not([type="hidden"]), textarea').forEach(function (el) {
          el.value = el.id === 'bookingDate' ? (el.min || '') : '';
          el.classList.remove('is-invalid');
        });

        form.querySelectorAll('select').forEach(function (sel) {
          sel.selectedIndex = 0;
          sel.classList.remove('is-invalid');
        });

        form.querySelectorAll('.invalid-feedback').forEach(function (fb) {
          fb.remove();
        });

        const alertBox = document.getElementById('bookingAlert');
        if (alertBox) alertBox.classList.add('d-none');

        syncSpecialization();
      });
    }
  }

  /* ------------------------------------------------------------------------
     5. Appointments: AJAX Search, Filter, Sorting and Pagination
     ------------------------------------------------------------------------ */
  function initAppointmentsTable() {
    const tableBody = document.getElementById('appointmentsTableBody');
    if (!tableBody) return;

    const searchInput = document.getElementById('appointmentSearch');
    const statusSelect = document.getElementById('appointmentStatusSelect');
    const sortSelect = document.getElementById('appointmentSort');
    const pageSizeSelect = document.getElementById('appointmentPageSize');

    const filterTabs = document.querySelectorAll('[data-status-filter]');
    const countLabel = document.getElementById('appointmentResultCount');
    const emptyState = document.getElementById('appointmentsEmptyState');
    const pageInfo = document.getElementById('appointmentPageInfo');
    const prevBtn = document.getElementById('appointmentPrevPage');
    const nextBtn = document.getElementById('appointmentNextPage');

    let originalRows = Array.from(tableBody.querySelectorAll('tr'))
      .filter(row => row.dataset.id);

    let activeStatus = 'all';
    let currentPage = 1;
    let pageSize = pageSizeSelect ? Number(pageSizeSelect.value) : 10;

    let searchTimer = null;
    let searchRequestId = 0;
    let searchController = null;

    const searchUrl = searchInput
      ? (searchInput.dataset.searchUrl || 'search_appointments.php')
      : '';

    function getSortValue(row, key) {
      switch (key) {
        case 'id':
          return Number(row.dataset.id || 0);
        case 'patient':
          return (row.dataset.patient || '').toLowerCase();
        case 'doctor':
          return (row.dataset.doctor || '').toLowerCase();
        case 'date':
          return row.dataset.date || '';
        case 'status':
          return (row.dataset.status || '').toLowerCase();
        default:
          return Number(row.dataset.id || 0);
      }
    }

    function getFilteredRows() {
      const query = searchInput
        ? searchInput.value.trim().toLowerCase()
        : '';

      let rows = originalRows.filter(function (row) {
        const searchText = [
          row.dataset.id,
          row.dataset.patient,
          row.dataset.email,
          row.dataset.phone,
          row.dataset.doctor,
          row.dataset.date,
          row.dataset.time,
          row.dataset.reason,
          row.dataset.status
        ].join(' ').toLowerCase();

        const matchesSearch = !query || searchText.includes(query);
        const rowStatus = (row.dataset.status || '').toLowerCase();

        const matchesStatus =
          activeStatus === 'all' || rowStatus === activeStatus;

        return matchesSearch && matchesStatus;
      });

      const sortValue = sortSelect ? sortSelect.value : 'id-desc';
      const parts = sortValue.split('-');
      const sortKey = parts[0];
      const direction = parts[1] === 'desc' ? -1 : 1;

      rows.sort(function (a, b) {
        const valueA = getSortValue(a, sortKey);
        const valueB = getSortValue(b, sortKey);

        if (typeof valueA === 'number' && typeof valueB === 'number') {
          return (valueA - valueB) * direction;
        }

        return String(valueA).localeCompare(String(valueB)) * direction;
      });

      return rows;
    }

    /* ----------------------------------------------------------------------
       Reverse Serial Numbering

       Latest appointment = Highest number
       Oldest appointment = 1
       Cancelled appointment = —

       Numbering is calculated across ALL filtered rows,
       before pagination is applied.
       ---------------------------------------------------------------------- */
    function updateSerialNumbers(rows) {

      // First count all non-cancelled appointments.
      let activeAppointmentCount = 0;

      rows.forEach(function (row) {
        const rowStatus = (row.dataset.status || '').toLowerCase();

        if (rowStatus !== 'cancelled') {
          activeAppointmentCount++;
        }
      });

      // Start from the highest number and move downwards.
      let serialNumber = activeAppointmentCount;

      rows.forEach(function (row) {
        const serialCell = row.querySelector('.appointment-serial');
        const rowStatus = (row.dataset.status || '').toLowerCase();

        if (!serialCell) return;

        if (rowStatus === 'cancelled') {
          row.dataset.serial = '';
          serialCell.textContent = '—';
        } else {
          row.dataset.serial = String(serialNumber);
          serialCell.textContent = String(serialNumber);

          serialNumber--;
        }
      });
    }

    function updateTable() {
      const filteredRows = getFilteredRows();
      const totalRows = filteredRows.length;
      const totalPages = Math.ceil(totalRows / pageSize);

      if (totalRows === 0) {
        currentPage = 1;
      } else {
        currentPage = Math.max(1, Math.min(currentPage, totalPages));
      }

      // Number all filtered rows before pagination.
      // This keeps numbering continuous across pages.
      updateSerialNumbers(filteredRows);

      const startIndex = (currentPage - 1) * pageSize;
      const pageRows = filteredRows.slice(startIndex, startIndex + pageSize);

      originalRows.forEach(function (row) {
        row.classList.add('d-none');
      });

      pageRows.forEach(function (row) {
        tableBody.appendChild(row);
        row.classList.remove('d-none');
      });

      filteredRows.forEach(function (row) {
        if (!pageRows.includes(row)) {
          tableBody.appendChild(row);
          row.classList.add('d-none');
        }
      });

      if (countLabel) {
        countLabel.textContent =
          totalRows + ' ' +
          (totalRows === 1 ? 'appointment' : 'appointments') +
          ' found';
      }

      if (emptyState) {
        emptyState.classList.toggle('d-none', totalRows !== 0);
      }

      if (pageInfo) {
        pageInfo.textContent = totalRows === 0
          ? 'Page 0 of 0'
          : 'Page ' + currentPage + ' of ' + totalPages;
      }

      if (prevBtn) {
        prevBtn.disabled = currentPage <= 1 || totalRows === 0;
      }

      if (nextBtn) {
        nextBtn.disabled = currentPage >= totalPages || totalRows === 0;
      }
    }

    function resetToFirstPage() {
      currentPage = 1;
      updateTable();
    }

    async function fetchAppointments() {
      if (!searchInput || !searchUrl) return;

      const requestId = ++searchRequestId;

      if (searchController) {
        searchController.abort();
      }

      searchController = new AbortController();
      const query = searchInput.value.trim();

      if (countLabel) {
        countLabel.textContent = 'Searching...';
      }

      try {
        const response = await fetch(
          searchUrl + '?q=' + encodeURIComponent(query),
          {
            method: 'GET',
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json'
            },
            signal: searchController.signal
          }
        );

        const data = await response.json();

        if (requestId !== searchRequestId) return;

        if (!response.ok || !data.success) {
          throw new Error(data.message || 'Unable to search appointments.');
        }

        tableBody.innerHTML = data.html || '';

        originalRows = Array.from(tableBody.querySelectorAll('tr'))
          .filter(row => row.dataset.id);

        currentPage = 1;
        updateTable();

      } catch (error) {
        if (error.name === 'AbortError') return;
        if (requestId !== searchRequestId) return;

        console.error('Appointment search error:', error);

        if (countLabel) {
          countLabel.textContent = 'Search failed. Please try again.';
        }
      }
    }

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(fetchAppointments, 300);
      });
    }

    if (statusSelect) {
      statusSelect.addEventListener('change', function () {
        activeStatus = statusSelect.value.toLowerCase();

        filterTabs.forEach(function (tab) {
          tab.classList.toggle(
            'active',
            tab.dataset.statusFilter === activeStatus
          );
        });

        resetToFirstPage();
      });
    }

    filterTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        activeStatus = (tab.dataset.statusFilter || 'all').toLowerCase();

        filterTabs.forEach(function (item) {
          item.classList.toggle('active', item === tab);
        });

        if (statusSelect) {
          statusSelect.value = activeStatus;
        }

        resetToFirstPage();
      });
    });

    if (sortSelect) {
      sortSelect.addEventListener('change', resetToFirstPage);
    }

    if (pageSizeSelect) {
      pageSizeSelect.addEventListener('change', function () {
        pageSize = Number(pageSizeSelect.value);

        if (![5, 10, 25].includes(pageSize)) {
          pageSize = 10;
        }

        resetToFirstPage();
      });
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        if (currentPage > 1) {
          currentPage--;
          updateTable();
        }
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        const totalPages = Math.ceil(getFilteredRows().length / pageSize);

        if (currentPage < totalPages) {
          currentPage++;
          updateTable();
        }
      });
    }

    tableBody.addEventListener('click', function (event) {
      const viewBtn = event.target.closest('[data-action="view-appointment"]');
      if (!viewBtn) return;

      const row = viewBtn.closest('tr');
      if (!row) return;

      setText('modalAptId', row.dataset.id);
      setText('modalAptPatient', row.dataset.patient);
      setText('modalAptEmail', row.dataset.email);
      setText('modalAptPhone', row.dataset.phone);
      setText('modalAptGender', row.dataset.gender);
      setText('modalAptDoctor', row.dataset.doctor);
      setText('modalAptDate', row.dataset.date);
      setText('modalAptTime', row.dataset.time);
      setText('modalAptReason', row.dataset.reason);
      setText('modalAptStatus', row.dataset.statusLabel);
    });

    updateTable();
  }

  /* ------------------------------------------------------------------------
     6. Patients Page
     ------------------------------------------------------------------------ */
  function initPatientsPage() {
    const tableBody = document.getElementById('patientsTableBody');
    if (!tableBody) return;

    const searchInput = document.getElementById('patientSearch');
    const countLabel = document.getElementById('patientResultCount');
    const emptyState = document.getElementById('patientsEmptyState');
    const addPatientBtn = document.getElementById('openAddPatientBtn');
    const form = document.getElementById('addPatientForm');

    function filterPatients() {
      const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
      const rows = Array.from(tableBody.querySelectorAll('tr'));
      let visibleCount = 0;

      rows.forEach(function (row) {
        const matches = !query || row.textContent.toLowerCase().includes(query);
        row.classList.toggle('d-none', !matches);

        if (matches) visibleCount++;
      });

      if (countLabel) {
        countLabel.textContent =
          visibleCount + ' ' +
          (visibleCount === 1 ? 'patient' : 'patients') + ' shown';
      }

      if (emptyState) {
        emptyState.classList.toggle('d-none', visibleCount > 0);
      }
    }

    if (searchInput) {
      searchInput.addEventListener('input', filterPatients);
    }

    if (addPatientBtn && form) {
      addPatientBtn.addEventListener('click', function () {
        const fields = {
          pfId: '',
          pfName: '',
          pfEmail: '',
          pfPhone: '',
          pfGender: 'Female',
          pfDob: '',
          pfAddress: ''
        };

        Object.keys(fields).forEach(function (id) {
          const field = document.getElementById(id);
          if (field) field.value = fields[id];
        });

        setText('patientFormModalLabel', 'Add New Patient');
        setText('patientFormSubmitBtn', 'Add Patient');
      });
    }

    tableBody.addEventListener('click', function (event) {
      const viewBtn = event.target.closest('[data-action="view-patient"]');
      const editBtn = event.target.closest('[data-action="edit-patient"]');

      if (viewBtn) {
        const row = viewBtn.closest('tr');
        if (!row) return;

        setText('viewPatientId', row.dataset.id);
        setText('viewPatientName', row.dataset.name);
        setText('viewPatientEmail', row.dataset.email);
        setText('viewPatientPhone', row.dataset.phone);
        setText('viewPatientGender', row.dataset.gender);
        setText('viewPatientDob', row.dataset.dob);
        setText('viewPatientAddress', row.dataset.address);
      }

      if (editBtn) {
        const row = editBtn.closest('tr');
        if (!row) return;

        const fields = {
          pfId: row.dataset.id,
          pfName: row.dataset.name,
          pfEmail: row.dataset.email,
          pfPhone: row.dataset.phone,
          pfGender: row.dataset.gender,
          pfDob: row.dataset.dob,
          pfAddress: row.dataset.address
        };

        Object.keys(fields).forEach(function (id) {
          const field = document.getElementById(id);
          if (field) field.value = fields[id] || '';
        });

        setText('patientFormModalLabel', 'Edit Patient (' + row.dataset.id + ')');
        setText('patientFormSubmitBtn', 'Save Changes');
      }
    });

    filterPatients();
  }

  /* ------------------------------------------------------------------------
     7. Doctors Page - Doctor Photo Support
     ------------------------------------------------------------------------ */
  function initDoctorsPage() {
    const grid = document.getElementById('doctorsGrid');
    if (!grid) return;

    const searchInput = document.getElementById('doctorSearch');
    const countLabel = document.getElementById('doctorResultCount');
    const emptyState = document.getElementById('doctorsEmptyState');
    const addBtn = document.getElementById('openAddDoctorBtn');
    const form = document.getElementById('doctorForm');

    function filterDoctors() {
      const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
      const cols = Array.from(grid.querySelectorAll('[data-doctor-card]'));
      let visibleCount = 0;

      cols.forEach(function (col) {
        const matches = !query || col.textContent.toLowerCase().includes(query);
        col.classList.toggle('d-none', !matches);

        if (matches) visibleCount++;
      });

      if (countLabel) {
        countLabel.textContent =
          visibleCount + ' ' +
          (visibleCount === 1 ? 'doctor' : 'doctors') + ' listed';
      }

      if (emptyState) {
        emptyState.classList.toggle('d-none', visibleCount > 0);
      }
    }

    if (searchInput) {
      searchInput.addEventListener('input', filterDoctors);
    }

    // Reset form when Add Doctor is clicked.
    if (addBtn && form) {
      addBtn.addEventListener('click', function () {
        form.reset();

        const fields = {
          dfId: '',
          dfName: '',
          dfSpec: '',
          dfEmail: '',
          dfPhone: '',
          dfAvail: ''
        };

        Object.keys(fields).forEach(function (id) {
          const field = document.getElementById(id);
          if (field) field.value = fields[id];
        });

        setText('doctorFormModalLabel', 'Add New Doctor');
        setText('doctorFormSubmitBtn', 'Add Doctor');

        const currentPhotoContainer = document.getElementById('currentDoctorPhotoContainer');
        const currentPhoto = document.getElementById('currentDoctorPhoto');
        const previewContainer = document.getElementById('doctorPhotoPreviewContainer');
        const photoInput = document.getElementById('doctorPhoto');
        const photoError = document.getElementById('doctorPhotoError');

        if (photoInput) photoInput.value = '';
        if (photoError) photoError.textContent = '';
        if (previewContainer) previewContainer.style.display = 'none';

        if (currentPhotoContainer) currentPhotoContainer.style.display = 'none';
        if (currentPhoto) currentPhoto.removeAttribute('src');
      });
    }

    // View and Edit Doctor.
    grid.addEventListener('click', function (event) {
      const viewBtn = event.target.closest('[data-action="view-doctor"]');
      const editBtn = event.target.closest('[data-action="edit-doctor"]');

      // View Doctor details and photo.
      if (viewBtn) {
        const card = viewBtn.closest('[data-doctor-card]');
        if (!card) return;

        setText('viewDoctorId', card.dataset.id);
        setText('viewDoctorName', card.dataset.name);
        setText('viewDoctorSpec', card.dataset.spec);
        setText('viewDoctorEmail', card.dataset.email);
        setText('viewDoctorPhone', card.dataset.phone);
        setText('viewDoctorAvail', card.dataset.avail);

        const photo = document.getElementById('viewDoctorPhoto');
        const fallback = document.getElementById('viewDoctorPhotoFallback');
        const avatar = card.dataset.avatar || '';

        if (photo && fallback) {
          if (avatar) {
            photo.src = avatar;
            photo.style.display = 'block';
            fallback.style.display = 'none';

            photo.onerror = function () {
              photo.style.display = 'none';
              fallback.style.display = 'flex';
            };
          } else {
            photo.removeAttribute('src');
            photo.style.display = 'none';
            fallback.style.display = 'flex';
          }
        }
      }

      // Edit Doctor details and existing photo.
      if (editBtn) {
        const card = editBtn.closest('[data-doctor-card]');
        if (!card) return;

        const fields = {
          dfId: card.dataset.id,
          dfName: card.dataset.name,
          dfSpec: card.dataset.spec,
          dfEmail: card.dataset.email,
          dfPhone: card.dataset.phone,
          dfAvail: card.dataset.avail
        };

        Object.keys(fields).forEach(function (id) {
          const field = document.getElementById(id);
          if (field) field.value = fields[id] || '';
        });

        setText('doctorFormModalLabel', 'Edit Doctor (' + card.dataset.id + ')');
        setText('doctorFormSubmitBtn', 'Save Changes');

        const currentPhotoContainer = document.getElementById('currentDoctorPhotoContainer');
        const currentPhoto = document.getElementById('currentDoctorPhoto');
        const previewContainer = document.getElementById('doctorPhotoPreviewContainer');
        const photoInput = document.getElementById('doctorPhoto');
        const photoError = document.getElementById('doctorPhotoError');

        if (photoInput) photoInput.value = '';
        if (photoError) photoError.textContent = '';
        if (previewContainer) previewContainer.style.display = 'none';

        const avatar = card.dataset.avatar || '';

        if (currentPhotoContainer && currentPhoto) {
          if (avatar) {
            currentPhoto.src = avatar;
            currentPhotoContainer.style.display = 'block';
          } else {
            currentPhoto.removeAttribute('src');
            currentPhotoContainer.style.display = 'none';
          }
        }
      }
    });

    // Preview selected doctor photo.
    const photoInput = document.getElementById('doctorPhoto');
    const previewContainer = document.getElementById('doctorPhotoPreviewContainer');
    const previewImage = document.getElementById('doctorPhotoPreview');
    const photoError = document.getElementById('doctorPhotoError');

    if (photoInput) {
      photoInput.addEventListener('change', function () {
        if (photoError) photoError.textContent = '';

        const file = photoInput.files && photoInput.files[0];

        if (!file) {
          if (previewContainer) previewContainer.style.display = 'none';
          return;
        }

        const allowedTypes = ['image/jpeg', 'image/png'];
        const maxSize = 2 * 1024 * 1024;

        if (!allowedTypes.includes(file.type)) {
          photoInput.value = '';
          if (photoError) photoError.textContent = 'Only JPG and PNG images are allowed.';
          if (previewContainer) previewContainer.style.display = 'none';
          return;
        }

        if (file.size > maxSize) {
          photoInput.value = '';
          if (photoError) photoError.textContent = 'Photo size must be 2 MB or less.';
          if (previewContainer) previewContainer.style.display = 'none';
          return;
        }

        if (previewImage && previewContainer) {
          const reader = new FileReader();

          reader.onload = function (e) {
            previewImage.src = e.target.result;
            previewContainer.style.display = 'block';
          };

          reader.readAsDataURL(file);
        }
      });
    }

    filterDoctors();
  }

  /* ------------------------------------------------------------------------
     8. Admin Profile Page
     ------------------------------------------------------------------------ */
  function initProfileHelpers() {
    const profileForm = document.getElementById('profileEditForm');
    const editToggleBtn = document.getElementById('enableEditProfileBtn');
    const cancelEditBtn = document.getElementById('cancelEditProfileBtn');
    const editActions = document.getElementById('profileEditActions');

    if (!editToggleBtn || !profileForm) return;

    const editableInputs = profileForm.querySelectorAll('[data-editable]');

    editToggleBtn.addEventListener('click', function () {
      editableInputs.forEach(function (input) {
        input.removeAttribute('readonly');
      });

      if (editActions) editActions.classList.remove('d-none');
      editToggleBtn.classList.add('d-none');

      if (editableInputs[0]) editableInputs[0].focus();
    });

    if (cancelEditBtn) {
      cancelEditBtn.addEventListener('click', function () {
        window.location.href = 'profile.php';
      });
    }
  }

  /* ------------------------------------------------------------------------
     9. Re-open Bootstrap Modal if PHP Validation Failed
     ------------------------------------------------------------------------ */
  function initAutoOpenModals() {
    if (!window.bootstrap) return;

    document.querySelectorAll('[data-auto-open="true"]').forEach(function (modalEl) {
      const modal = new window.bootstrap.Modal(modalEl);
      modal.show();
    });
  }

  /* ------------------------------------------------------------------------
     10. Delete Confirmation
     ------------------------------------------------------------------------ */
  function initDeleteConfirmation() {
    document.addEventListener('submit', function (event) {
      const form = event.target.closest('form[data-confirm]');
      if (!form) return;

      const message =
        form.getAttribute('data-confirm') ||
        'Are you sure you want to delete this record?';

      if (!window.confirm(message)) {
        event.preventDefault();
      }
    });
  }

  /* ------------------------------------------------------------------------
     Utility Helper
     ------------------------------------------------------------------------ */
  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value || '';
  }

  /* ------------------------------------------------------------------------
     Initialize All Features
     ------------------------------------------------------------------------ */
  document.addEventListener('DOMContentLoaded', function () {
    initSidebar();
    initPasswordToggles();
    initLoginHelpers();
    initBookingHelpers();
    initAppointmentsTable();
    initPatientsPage();
    initDoctorsPage();
    initProfileHelpers();
    initAutoOpenModals();
    initDeleteConfirmation();
  });

})();
