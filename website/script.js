// ==============================================================================
// CampusVoice: Client-Side Interactions
// ==============================================================================

document.addEventListener('DOMContentLoaded', () => {
  // 1. Student Login / Registration Tabs
  const authTabs = document.querySelectorAll('.auth-tab');
  const loginForm = document.getElementById('loginForm');
  const registerForm = document.getElementById('registerForm');

  authTabs.forEach(tab => {
    tab.addEventListener('click', () => {
      authTabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      if (tab.dataset.tab === 'register') {
        loginForm?.classList.add('hidden');
        registerForm?.classList.remove('hidden');
      } else {
        registerForm?.classList.add('hidden');
        loginForm?.classList.remove('hidden');
      }
    });
  });

  // 2. Student Grievance Submission
  const grievanceForm = document.getElementById('grievanceForm');
  const submitBtn = document.getElementById('submitBtn');
  const successModal = document.getElementById('successModal');
  const newTicketId = document.getElementById('newTicketId');
  const trackLink = document.getElementById('trackLink');
  const closeModalBtn = document.getElementById('closeModalBtn');
  const copyTicketBtn = document.getElementById('copyTicketBtn');

  if (grievanceForm) {
    grievanceForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      submitBtn.disabled = true;
      submitBtn.textContent = 'Submitting...';

      const formData = new FormData(grievanceForm);
      formData.append('action', 'submit');

      try {
        const response = await fetch('api.php', {
          method: 'POST',
          body: formData
        });
        const data = await response.json();

        if (data.success) {
          newTicketId.textContent = data.ticket_id;
          trackLink.href = `track.php?query=${encodeURIComponent(data.ticket_id)}`;
          successModal.style.display = 'flex';
          grievanceForm.reset();
        } else {
          alert(data.error || 'Failed to register grievance.');
        }
      } catch (err) {
        alert('Network error: ' + err.message);
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit Grievance';
      }
    });
  }

  if (closeModalBtn) {
    closeModalBtn.addEventListener('click', () => {
      successModal.style.display = 'none';
      window.location.reload();
    });
  }

  if (copyTicketBtn) {
    copyTicketBtn.addEventListener('click', () => {
      const ticket = newTicketId.textContent;
      navigator.clipboard.writeText(ticket).then(() => {
        copyTicketBtn.textContent = 'Copied';
        setTimeout(() => { copyTicketBtn.textContent = 'Copy'; }, 2000);
      });
    });
  }

  // 3. Admin Update Modal
  const adminModal = document.getElementById('adminModal');
  const adminUpdateForm = document.getElementById('adminUpdateForm');
  const closeAdminModal = document.getElementById('closeAdminModal');
  const cancelModalBtn = document.getElementById('cancelModalBtn');
  const modalTicketId = document.getElementById('modal_ticket_id');
  const modalTicketDisplay = document.getElementById('modal_ticket_display');
  const modalSubjectDisplay = document.getElementById('modal_subject_display');
  const modalDescDisplay = document.getElementById('modal_desc_display');
  const modalStatus = document.getElementById('modal_status');
  const modalRemarks = document.getElementById('modal_remarks');

  document.querySelectorAll('.open-update-modal').forEach(btn => {
    btn.addEventListener('click', () => {
      modalTicketId.value = btn.dataset.ticket;
      modalTicketDisplay.innerHTML = `<span class="ticket-code">${btn.dataset.ticket}</span> &middot; <strong>${btn.dataset.student}</strong>`;
      if (modalSubjectDisplay) modalSubjectDisplay.textContent = btn.dataset.subject || '';
      if (modalDescDisplay) modalDescDisplay.textContent = btn.dataset.desc || '';
      modalStatus.value = btn.dataset.status;
      modalRemarks.value = btn.dataset.remarks;
      adminModal.style.display = 'flex';
    });
  });

  const hideAdminModal = () => {
    if (adminModal) adminModal.style.display = 'none';
  };

  if (closeAdminModal) closeAdminModal.addEventListener('click', hideAdminModal);
  if (cancelModalBtn) cancelModalBtn.addEventListener('click', hideAdminModal);

  if (adminUpdateForm) {
    adminUpdateForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const saveBtn = document.getElementById('saveActionBtn');
      saveBtn.disabled = true;
      saveBtn.textContent = 'Saving...';

      const formData = new FormData(adminUpdateForm);
      formData.append('action', 'update_status');

      try {
        const response = await fetch('api.php', {
          method: 'POST',
          body: formData
        });
        const data = await response.json();
        if (data.success) {
          hideAdminModal();
          window.location.reload();
        } else {
          alert(data.error || 'Failed to update grievance status.');
        }
      } catch (err) {
        alert('Network error: ' + err.message);
      } finally {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Update';
      }
    });
  }
});
