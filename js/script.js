
/**
 * ROJA – Clinic Appointment System (PHP Edition)
 * Frontend UI Enhancements Only — All forms submit via real PHP POST.
 * Conflicting event.preventDefault() submit handlers have been removed.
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
          if (el.id === 'bookingDate') {
            el.value = el.min || '';
          } else {
            el.value = '';
          }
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
      });
    }
  }

  /* ------------------------------------------------------------------------
     5. Appointments Page
     ------------------------------------------------------------------------ */
  function initAppointmentsTable() {
    const tableBody = document.getElementById('appointmentsTableBody');
    if (!tableBody) return;

    const searchInput = document.getElementById('appointmentSearch');
    const statusSelect = document.getElementById('appointmentStatusSelect');
    const filterTabs = document.querySelectorAll('[data-status-filter]');
    const countLabel = document.getElementById('appointmentResultCount');
    const emptyState = document.getElementById('appointmentsEmptyState');

    let activeStatus = 'all';

    function filterRows() {
      const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
      const rows = Array.from(tableBody.querySelectorAll('tr'));
      let visibleCount = 0;

      rows.forEach(function (row) {
        const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();
        const text = row.textContent.toLowerCase();
        const matchesStatus = activeStatus === 'all' || rowStatus === activeStatus;
        const matchesQuery = !query || text.includes(query);

        if (matchesStatus && matchesQuery) {
          row.classList.remove('d-none');
          visibleCount++;
        } else {
          row.classList.add('d-none');
        }
      });

      if (countLabel) {
        countLabel.textContent =
          visibleCount + ' ' + (visibleCount === 1 ? 'appointment' : 'appointments') + ' shown';
      }

      if (emptyState) {
        emptyState.classList.toggle('d-none', visibleCount > 0);
      }
    }

    if (searchInput) searchInput.addEventListener('input', filterRows);

    if (statusSelect) {
      statusSelect.addEventListener('change', function () {
        activeStatus = statusSelect.value.toLowerCase();
        filterTabs.forEach(function (tab) {
          tab.classList.toggle('active', tab.getAttribute('data-status-filter') === activeStatus);
        });
        filterRows();
      });
    }

    filterTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        activeStatus = (tab.getAttribute('data-status-filter') || 'all').toLowerCase();

        filterTabs.forEach(function (t) {
          t.classList.remove('active');
        });

        tab.classList.add('active');
        if (statusSelect) statusSelect.value = activeStatus;
        filterRows();
      });
    });

    tableBody.addEventListener('click', function (event) {
      const viewBtn = event.target.closest('[data-action="view-appointment"]');
      if (!viewBtn) return;

      const row = viewBtn.closest('tr');
      if (!row) return;

      setText('modalAptId', row.getAttribute('data-id'));
      setText('modalAptPatient', row.getAttribute('data-patient'));

      // Additional patient details
      setText('modalAptEmail', row.getAttribute('data-email'));
      setText('modalAptPhone', row.getAttribute('data-phone'));
      setText('modalAptGender', row.getAttribute('data-gender'));

      setText('modalAptDoctor', row.getAttribute('data-doctor'));
      setText('modalAptDate', row.getAttribute('data-date'));
      setText('modalAptTime', row.getAttribute('data-time'));
      setText('modalAptReason', row.getAttribute('data-reason'));
      setText('modalAptStatus', row.getAttribute('data-status-label'));
    });

    filterRows();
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
          visibleCount + ' ' + (visibleCount === 1 ? 'patient' : 'patients') + ' shown';
      }

      if (emptyState) {
        emptyState.classList.toggle('d-none', visibleCount > 0);
      }
    }

    if (searchInput) searchInput.addEventListener('input', filterPatients);

    if (addPatientBtn && form) {
      addPatientBtn.addEventListener('click', function () {
        document.getElementById('pfId').value = '';
        document.getElementById('pfName').value = '';
        document.getElementById('pfEmail').value = '';
        document.getElementById('pfPhone').value = '';
        document.getElementById('pfGender').value = 'Female';
        document.getElementById('pfDob').value = '';
        document.getElementById('pfAddress').value = '';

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

        setText('viewPatientId', row.getAttribute('data-id'));
        setText('viewPatientName', row.getAttribute('data-name'));
        setText('viewPatientEmail', row.getAttribute('data-email'));
        setText('viewPatientPhone', row.getAttribute('data-phone'));
        setText('viewPatientGender', row.getAttribute('data-gender'));
        setText('viewPatientDob', row.getAttribute('data-dob'));
        setText('viewPatientAddress', row.getAttribute('data-address'));
      }

      if (editBtn) {
        const row = editBtn.closest('tr');
        if (!row) return;

        document.getElementById('pfId').value = row.getAttribute('data-id') || '';
        document.getElementById('pfName').value = row.getAttribute('data-name') || '';
        document.getElementById('pfEmail').value = row.getAttribute('data-email') || '';
        document.getElementById('pfPhone').value = row.getAttribute('data-phone') || '';
        document.getElementById('pfGender').value = row.getAttribute('data-gender') || 'Female';
        document.getElementById('pfDob').value = row.getAttribute('data-dob') || '';
        document.getElementById('pfAddress').value = row.getAttribute('data-address') || '';

        setText('patientFormModalLabel', 'Edit Patient (' + row.getAttribute('data-id') + ')');
        setText('patientFormSubmitBtn', 'Save Changes');
      }
    });

    filterPatients();
  }

  /* ------------------------------------------------------------------------
     7. Doctors Page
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
          visibleCount + ' ' + (visibleCount === 1 ? 'doctor' : 'doctors') + ' listed';
      }

      if (emptyState) {
        emptyState.classList.toggle('d-none', visibleCount > 0);
      }
    }

    if (searchInput) searchInput.addEventListener('input', filterDoctors);

    if (addBtn && form) {
      addBtn.addEventListener('click', function () {
        document.getElementById('dfId').value = '';
        document.getElementById('dfName').value = '';
        document.getElementById('dfSpec').value = '';
        document.getElementById('dfEmail').value = '';
        document.getElementById('dfPhone').value = '';
        document.getElementById('dfAvail').value = '';

        setText('doctorFormModalLabel', 'Add New Doctor');
        setText('doctorFormSubmitBtn', 'Add Doctor');
      });
    }

    grid.addEventListener('click', function (event) {
      const viewBtn = event.target.closest('[data-action="view-doctor"]');
      const editBtn = event.target.closest('[data-action="edit-doctor"]');

      if (viewBtn) {
        const card = viewBtn.closest('[data-doctor-card]');
        if (!card) return;

        setText('viewDoctorId', card.getAttribute('data-id'));
        setText('viewDoctorName', card.getAttribute('data-name'));
        setText('viewDoctorSpec', card.getAttribute('data-spec'));
        setText('viewDoctorEmail', card.getAttribute('data-email'));
        setText('viewDoctorPhone', card.getAttribute('data-phone'));
        setText('viewDoctorAvail', card.getAttribute('data-avail'));
      }

      if (editBtn) {
        const card = editBtn.closest('[data-doctor-card]');
        if (!card) return;

        document.getElementById('dfId').value = card.getAttribute('data-id') || '';
        document.getElementById('dfName').value = card.getAttribute('data-name') || '';
        document.getElementById('dfSpec').value = card.getAttribute('data-spec') || '';
        document.getElementById('dfEmail').value = card.getAttribute('data-email') || '';
        document.getElementById('dfPhone').value = card.getAttribute('data-phone') || '';
        document.getElementById('dfAvail').value = card.getAttribute('data-avail') || '';

        setText('doctorFormModalLabel', 'Edit Doctor (' + card.getAttribute('data-id') + ')');
        setText('doctorFormSubmitBtn', 'Save Changes');
      }
    });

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
