$(document).ready(function() {
    const API_URL = '/NewFolder/student/backend/api/exam_events.php';

    function qp(k){ try { return new URLSearchParams(location.search).get(k); } catch(_) { return null; } }
    const examId = qp('examId');
    const sessionId = qp('sessionId');

    // Statistics storage with localStorage persistence
    let statsCache = {
        total: parseInt(localStorage.getItem('vh_stats_total')) || 0,
        pending: parseInt(localStorage.getItem('vh_stats_pending')) || 0,
        resolved: parseInt(localStorage.getItem('vh_stats_resolved')) || 0
    };
    
    // Load statistics - will be updated from first data fetch
    function loadStatistics() {
        // Show cached values or 0
        $('#totalViolations').html(statsCache.total);
        $('#activeViolations').html(statsCache.pending);
        $('#resolvedViolations').html(statsCache.resolved);
    }
    
    // Save statistics to localStorage
    function saveStatistics() {
        localStorage.setItem('vh_stats_total', statsCache.total);
        localStorage.setItem('vh_stats_pending', statsCache.pending);
        localStorage.setItem('vh_stats_resolved', statsCache.resolved);
    }

    function showLoading(section) {
        if (section === 'summary') {
            $('#summary-cards .card-body').html('<div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>');
        }
        if (section === 'table') {
            const cols = $('#violations-table thead th').length;
            $('#violations-table tbody').html(`<tr><td colspan="${cols}" class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></td></tr>`);
        }
        if (section === 'timeline') {
            $('#violation-timeline').html('<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>');
        }
    }
    let curPage = 1;
    let pageSize = parseInt(localStorage.getItem('vh_pageSize')) || 10;
    let totalItems = 0;
    
    // Set the saved page size in the dropdown
    $('#vhPageSize').val(pageSize);
    
    // Format violation type to be more readable
    function formatType(type) {
        if (!type) return 'Unknown';
        return type
            .replace(/_/g, ' ')
            .replace(/\b\w/g, l => l.toUpperCase())
            .replace('Beforeunload', 'Tab Close Attempt')
            .replace('Focus Loss', 'Window Focus Lost')
            .replace('Terminated', 'Exam Terminated');
    }
    
    function updatePager(hasMore, itemsOnPage){
        if (totalItems === 0 || itemsOnPage === 0) {
            $('#vhPageLabel').text('0 - 0 of 0');
        } else {
            const startItem = (curPage - 1) * pageSize + 1;
            const endItem = (curPage - 1) * pageSize + itemsOnPage;
            $('#vhPageLabel').text(`${startItem} - ${endItem} of ${totalItems}`);
        }
        $('#vhPrev').prop('disabled', curPage <= 1);
        $('#vhNext').prop('disabled', !hasMore);
    }
    function fetchEvents(){
        showLoading('table');
        const url = `${API_URL}?page=${curPage}&pageSize=${pageSize}${examId?`&examId=${encodeURIComponent(examId)}`:''}${sessionId?`&sessionId=${encodeURIComponent(sessionId)}`:''}`;
        $.getJSON(url).done(function(res){
            const items = Array.isArray(res.items) ? res.items : [];
            const tbody = $('#violations-table tbody');
            tbody.empty();
            
            // Update total items count from response
            // Note: API doesn't provide res.total, so we estimate from pagination
            if (res.total !== undefined) {
                totalItems = res.total;
            } else {
                // Estimate total: if we have more pages, assume at least one more page
                // Otherwise, use current offset + items count
                if (res.hasMore) {
                    totalItems = (curPage * pageSize) + 1; // At least one more item
                } else {
                    totalItems = ((curPage - 1) * pageSize) + items.length;
                }
            }
            
            // Update statistics ONLY once on first load (when cache is 0)
            // Never recalculate from page items
            if (statsCache.total === 0) {
                if (res.totalViolations !== undefined) {
                    // API provides statistics - use them
                    statsCache.total = res.totalViolations;
                    statsCache.pending = res.pendingViolations || 0;
                    statsCache.resolved = res.resolvedViolations || 0;
                } else {
                    // First load: use the estimated total
                    statsCache.total = totalItems;
                    statsCache.pending = totalItems;
                    statsCache.resolved = 0;
                }
                
                // Update display and save to localStorage
                $('#totalViolations').html(statsCache.total);
                $('#activeViolations').html(statsCache.pending);
                $('#resolvedViolations').html(statsCache.resolved);
                saveStatistics();
            }
            
            if (!items.length){
              const cols = $('#violations-table thead th').length;
              tbody.html(`<tr><td colspan="${cols}" class="text-center text-muted">No violation records found.</td></tr>`);
              totalItems = 0;
            } else {
              items.forEach((ev, i)=>{
                const ts = ev.ts ? new Date(ev.ts) : null;
                const dateText = ts ? ts.toLocaleString() : '-';
                
                // Determine severity based on violation type if not provided
                let severity = ev.severity || 'moderate';
                if (!ev.severity) {
                    const type = (ev.type || '').toLowerCase();
                    if (type.includes('terminated') || type.includes('focus_loss') || type.includes('multiple')) {
                        severity = 'severe';
                    } else if (type.includes('beforeunload') || type.includes('offline') || type.includes('blocked')) {
                        severity = 'minor';
                    }
                }
                const severityBadge = `<span class="badge-status badge-${severity.toLowerCase()}">${severity.charAt(0).toUpperCase() + severity.slice(1)}</span>`;
                const statusBadge = ev.status === 'resolved' ? '<span class="badge-status badge-resolved">Resolved</span>' : '<span class="badge-status badge-pending">Pending</span>';
                
                // Store full event data for modal
                const eventData = JSON.stringify({
                    id: ev.id || (curPage-1)*pageSize + i + 1,
                    type: ev.type || 'Unknown',
                    exam_id: ev.exam_id || '-',
                    exam_title: ev.exam_title || null,
                    session_id: ev.session_id || '-',
                    timestamp: dateText,
                    severity: severity,
                    status: ev.status || 'pending',
                    meta: ev.meta || {}
                }).replace(/"/g, '&quot;');
                
                const row = `
                  <tr>
                    <td><strong>#${ev.id || (curPage-1)*pageSize + i + 1}</strong></td>
                    <td><small class="text-muted">${dateText}</small></td>
                    <td>${ev.exam_title || 'Exam ' + (ev.exam_id || '-')}</td>
                    <td><span class="badge bg-light text-dark">${formatType(ev.type)}</span></td>
                    <td>${severityBadge}</td>
                    <td>${statusBadge}</td>
                    <td class="text-center">
                      <button class="btn btn-sm btn-action-primary btn-sm-action view-violation-details" data-event='${eventData}' title="View Details">
                        <i class="fas fa-eye"></i>
                      </button>
                    </td>
                  </tr>`;
                tbody.append(row);
              });
              
              // Add click handler for view details buttons
              $('.view-violation-details').on('click', function() {
                  const eventData = JSON.parse($(this).attr('data-event').replace(/&quot;/g, '"'));
                  const formattedType = formatType(eventData.type);
                  const examName = eventData.exam_title || `Exam ${eventData.exam_id}`;
                  
                  // Format metadata for display
                  let metaHtml = '';
                  if (eventData.meta && Object.keys(eventData.meta).length > 0) {
                      metaHtml = '<div class="mt-3"><strong>Additional Information:</strong><ul class="text-start mt-2">';
                      for (const [key, value] of Object.entries(eventData.meta)) {
                          const formattedKey = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                          metaHtml += `<li><strong>${formattedKey}:</strong> ${value}</li>`;
                      }
                      metaHtml += '</ul></div>';
                  }
                  
                  if (window.Swal) {
                      Swal.fire({
                          icon: 'info',
                          title: 'Violation Details',
                          html: `
                              <div class="text-start">
                                  <p><strong>Violation ID:</strong> #${eventData.id}</p>
                                  <p><strong>Type:</strong> ${formattedType}</p>
                                  <p><strong>Exam:</strong> ${examName}</p>
                                  <p><strong>Date & Time:</strong> ${eventData.timestamp}</p>
                                  <p><strong>Severity:</strong> <span class="badge-status badge-${eventData.severity.toLowerCase()}">${eventData.severity.charAt(0).toUpperCase() + eventData.severity.slice(1)}</span></p>
                                  <p><strong>Status:</strong> <span class="badge-status badge-${eventData.status === 'resolved' ? 'resolved' : 'pending'}">${eventData.status.charAt(0).toUpperCase() + eventData.status.slice(1)}</span></p>
                                  ${metaHtml}
                                  <div class="alert alert-info mt-3 mb-0">
                                      <small><i class="fas fa-info-circle me-1"></i>This violation was automatically detected by the exam monitoring system.</small>
                                  </div>
                              </div>
                          `,
                          confirmButtonText: 'Close',
                          width: '600px',
                          customClass: {
                              confirmButton: 'btn btn-action-primary'
                          }
                      });
                  }
              });
            }
            updatePager(!!res.hasMore, items.length);
        }).fail(function(){
            const cols = $('#violations-table thead th').length;
            $('#violations-table tbody').html(`<tr><td colspan="${cols}" class="text-center text-danger">Could not load violation records.</td></tr>`);
            // Set statistics to 0 on error
            $('#totalViolations').html('0');
            $('#activeViolations').html('0');
            $('#resolvedViolations').html('0');
            totalItems = 0;
            updatePager(false, 0);
        });
    }

    // Initial load
    loadStatistics();
    fetchEvents();

    // Pager events
    $('#vhPrev').on('click', function(){ if (curPage > 1) { curPage--; fetchEvents(); } });
    $('#vhNext').on('click', function(){ curPage++; fetchEvents(); });
    $('#vhPageSize').on('change', function(){ 
        pageSize = parseInt($(this).val(), 10) || 10;
        localStorage.setItem('vh_pageSize', pageSize);
        curPage = 1;
        fetchEvents();
    });
    
    // Filter events
    $('#violationFilter').on('change', function() {
        curPage = 1;
        fetchEvents();
    });
    
    // Export button
    $('#exportReportBtn').on('click', function() {
        if (window.Swal) {
            Swal.fire({
                icon: 'info',
                title: 'Export Report',
                text: 'Export functionality will be implemented soon.',
                confirmButtonText: 'OK'
            });
        }
    });
});
