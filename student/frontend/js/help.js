(function(){
  'use strict';

  // Utility: SweetAlert error helper
  function showError(title, message) {
    if (window.Swal) {
      Swal.fire({ icon: 'error', title: title || 'Error', text: message || 'Something went wrong.' });
    }
  }

  function showSuccess(title, message) {
    if (window.Swal) {
      Swal.fire({ icon: 'success', title: title || 'Success', text: message || '' });
    }
  }

  // Get rich text content if TinyMCE is available; else fall back to textarea value
  function getEditorHtmlOrTextarea(id, fallbackEl) {
    try {
      if (window.tinymce && tinymce.get(id)) {
        return tinymce.get(id).getContent() || '';
      }
    } catch (e) {}
    return (fallbackEl && fallbackEl.value) ? fallbackEl.value : '';
  }

  // Returns true if HTML has any visible text content
  function htmlHasText(html) {
    if (!html) return false;
    var tmp = document.createElement('div');
    tmp.innerHTML = html;
    var text = (tmp.textContent || tmp.innerText || '').trim();
    return text.length > 0;
  }

  // Support form submit (Modal version)
  function initSupportFormModal() {
    var form = document.getElementById('support-form-modal');
    if (!form) return;

    form.addEventListener('submit', function(e){
      e.preventDefault();
      var category = document.getElementById('issue-category-modal');
      var subject = document.getElementById('issue-subject-modal');
      var description = document.getElementById('issue-description-modal');
      var attachment = document.getElementById('issue-attachment-modal');

      var catVal = (category && category.value || '').trim();
      var subjVal = (subject && subject.value || '').trim();
      var descHtml = getEditorHtmlOrTextarea('issue-description-modal', description);
      if (!catVal) return showError('Validation', 'Please select an issue category.');
      if (!subjVal) return showError('Validation', 'Please enter a subject.');
      if (!htmlHasText(descHtml)) return showError('Validation', 'Please provide a detailed description.');

      var fd = new FormData();
      fd.append('category', catVal);
      fd.append('subject', subjVal);
      fd.append('description', descHtml);
      if (attachment && attachment.files && attachment.files[0]) {
        fd.append('attachment', attachment.files[0]);
      }

      fetch('/NewFolder/student/backend/api/support_tickets.php', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function(resp){
        var ct = resp.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
          return resp.text().then(function(t){
            throw new Error('Unexpected response: ' + t.slice(0, 300));
          });
        }
        return resp.json().then(function(data){
          if (!resp.ok || data.success === false) {
            var msg = (data && (data.message || data.error)) || ('HTTP ' + resp.status);
            throw new Error(msg);
          }
          return data;
        });
      }).then(function(data){
        showSuccess('Ticket Submitted', 'Your ticket ID is ' + (data.ticket_id || 'N/A') + '.');
        try {
          // Close modal if Bootstrap is present
          var modalEl = document.getElementById('ticketModal');
          if (modalEl && window.bootstrap) {
            var instance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            instance.hide();
          }
        } catch (e) {}
        form.reset();
        loadRecentTickets();
      }).catch(function(err){
        showError('Submit Failed', err && err.message ? err.message : String(err));
      });
    });
  }

  // Load recent tickets into sidebar list
  function loadRecentTickets() {
    var container = document.getElementById('recent-tickets-list');
    if (!container) return;
    container.innerHTML = '<div class="text-muted">Loading...</div>';
    fetch('/NewFolder/student/backend/api/support_tickets_list.php?limit=10', {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function(resp){
      return resp.json().catch(function(){ return {}; }).then(function(data){ return { ok: resp.ok, data: data }; });
    }).then(function(res){
      if (!res.ok || !res.data || res.data.success === false) {
        throw new Error((res.data && (res.data.message || res.data.error)) || 'Failed to load tickets');
      }
      var tickets = res.data.tickets || [];
      if (!tickets.length) {
        container.innerHTML = '<div class="text-muted">No tickets yet. Create one to get started.</div>';
        return;
      }
      var html = tickets.map(function(t){
        var time = t.time ? new Date(t.time) : null;
        var timeStr = time ? time.toLocaleString() : '';
        var cat = t.category || 'general';
        var subj = t.subject || '(no subject)';
        var badgeClass = 'bg-secondary';
        if (cat === 'technical') badgeClass = 'bg-info';
        else if (cat === 'exam') badgeClass = 'bg-danger';
        else if (cat === 'assignment') badgeClass = 'bg-warning';
        else if (cat === 'account') badgeClass = 'bg-primary';
        return (
          '<div class="ticket-item mb-3">'
          +  '<div class="d-flex justify-content-between align-items-start">'
          +    '<div>'
          +      '<h6 class="mb-1">' + subj.replace(/</g,'&lt;') + '</h6>'
          +      '<p class="text-muted mb-1">' + (timeStr ? timeStr : '') + '</p>'
          +      '<p class="mb-0"><small>ID: ' + (t.ticket_id || '') + '</small></p>'
          +    '</div>'
          +    '<span class="badge ' + badgeClass + '">' + cat + '</span>'
          +  '</div>'
          + '</div>'
        );
      }).join('');
      container.innerHTML = html;
    }).catch(function(err){
      container.innerHTML = '<div class="text-danger">' + (err && err.message ? err.message : 'Error') + '</div>';
    });
  }

  // Populate Docs and Tutorials (placeholder data)
  function initDocsAndTutorials() {
    var docsList = document.getElementById('docs-list');
    var docsSearch = document.getElementById('docs-search');
    var tutorialsList = document.getElementById('tutorials-list');
    var tutorialsSearch = document.getElementById('tutorials-search');

    var docs = [
      { title: 'Getting Started Guide', desc: 'Basics of using the portal' },
      { title: 'Exam Day Checklist', desc: 'What to do before and during exams' },
      { title: 'Submitting Assignments', desc: 'Steps to upload and verify assignments' }
    ];
    var tutorials = [
      { title: 'Portal Overview', duration: '3:12' },
      { title: 'Taking an Exam', duration: '4:05' },
      { title: 'Tracking Grades', duration: '2:47' }
    ];

    function renderDocs(filter) {
      if (!docsList) return;
      var term = (filter || '').toLowerCase();
      var html = docs.filter(function(d){
        return !term || d.title.toLowerCase().includes(term) || (d.desc||'').toLowerCase().includes(term);
      }).map(function(d){
        return '<div class="mb-3"><h6 class="mb-1">' + d.title + '</h6><p class="text-muted mb-0">' + (d.desc||'') + '</p></div>';
      }).join('');
      docsList.innerHTML = html || '<div class="text-muted">No results</div>';
    }

    function renderTutorials(filter) {
      if (!tutorialsList) return;
      var term = (filter || '').toLowerCase();
      var html = tutorials.filter(function(t){
        return !term || t.title.toLowerCase().includes(term);
      }).map(function(t){
        return '<div class="col-md-6"><div class="card h-100"><div class="card-body"><h6 class="card-title">' + t.title + '</h6><p class="text-muted mb-0">' + t.duration + '</p></div></div></div>';
      }).join('');
      tutorialsList.innerHTML = html || '<div class="text-muted">No results</div>';
    }

    if (docsSearch) docsSearch.addEventListener('input', function(){ renderDocs(docsSearch.value); });
    if (tutorialsSearch) tutorialsSearch.addEventListener('input', function(){ renderTutorials(tutorialsSearch.value); });

    renderDocs('');
    renderTutorials('');
  }
  

  // FAQ toggle in modal
  function initFaqToggle() {
    document.querySelectorAll('#faqModal .faq-item .faq-question').forEach(function(q){
      q.addEventListener('click', function(){
        var answer = q.parentElement.querySelector('.faq-answer');
        if (!answer) return;
        var visible = answer.style.display === 'block';
        answer.style.display = visible ? 'none' : 'block';
        var icon = q.querySelector('i.fas');
        if (icon) icon.classList.toggle('fa-chevron-down', visible);
      });
    });
  }

  // Simple search: filter visible help tabs by text
  function initSearch() {
    var input = document.querySelector('.search-box input.form-control');
    if (!input) return;
    var tabsContainer = document.querySelector('.tab-content');
    input.addEventListener('input', function(){
      var term = (input.value || '').trim().toLowerCase();
      // Show all if empty
      tabsContainer.querySelectorAll('.tab-pane').forEach(function(pane){
        // Only affect currently active pane
        if (!pane.classList.contains('active')) return;
        pane.querySelectorAll('h5, h6, p, li').forEach(function(el){
          if (!term) {
            el.style.display = '';
            return;
          }
          var text = (el.textContent || '').toLowerCase();
          el.style.display = text.includes(term) ? '' : 'none';
        });
      });
    });
  }

  // Support form submit
  function initSupportForm() {
    var form = document.getElementById('support-form');
    if (!form) return;

    form.addEventListener('submit', function(e){
      e.preventDefault();
      var category = document.getElementById('issue-category');
      var subject = document.getElementById('issue-subject');
      var description = document.getElementById('issue-description');
      var attachment = document.getElementById('issue-attachment');

      var catVal = (category && category.value || '').trim();
      var subjVal = (subject && subject.value || '').trim();
      var descVal = (description && description.value || '').trim();

      if (!catVal) return showError('Validation', 'Please select an issue category.');
      if (!subjVal) return showError('Validation', 'Please enter a subject.');
      if (!descVal) return showError('Validation', 'Please provide a detailed description.');

      var fd = new FormData();
      fd.append('category', catVal);
      fd.append('subject', subjVal);
      fd.append('description', descVal);
      if (attachment && attachment.files && attachment.files[0]) {
        fd.append('attachment', attachment.files[0]);
      }

      fetch('/NewFolder/student/backend/api/support_tickets.php', {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function(resp){
        var ct = resp.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
          return resp.text().then(function(t){
            throw new Error('Unexpected response: ' + t.slice(0, 300));
          });
        }
        return resp.json().then(function(data){
          if (!resp.ok || data.success === false) {
            var msg = (data && (data.message || data.error)) || ('HTTP ' + resp.status);
            throw new Error(msg);
          }
          return data;
        });
      }).then(function(data){
        showSuccess('Ticket Submitted', 'Your ticket ID is ' + (data.ticket_id || 'N/A') + '. We will contact you soon.');
        form.reset();
      }).catch(function(err){
        showError('Submit Failed', err && err.message ? err.message : String(err));
      });
    });
  }

  // Activate current tab from sidebar nav clicks
  function initVerticalTabs() {
    var navButtons = document.querySelectorAll('.nav.flex-column.nav-pills .nav-link');
    var tabContent = document.querySelector('.tab-content');
    if (!navButtons.length || !tabContent) return;
    navButtons.forEach(function(btn){
      btn.addEventListener('click', function(){
        // Bootstrap handles pane activation; we can optionally focus main content
        var target = btn.getAttribute('data-bs-target');
        if (target) {
          setTimeout(function(){
            var pane = document.querySelector(target);
            if (pane) pane.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }, 100);
        }
      });
    });
  }

  // Init after DOM ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function(){
      initFaqToggle();
      initSearch();
      initSupportForm();
      initSupportFormModal();
      initVerticalTabs();
      loadRecentTickets();
      initDocsAndTutorials();
    });
  } else {
    initFaqToggle();
    initSearch();
    initSupportForm();
    initSupportFormModal();
    initVerticalTabs();
    loadRecentTickets();
    initDocsAndTutorials();
  }
})();
