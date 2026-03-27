(function(){
  'use strict';
  const FLOW_ID = typeof window.__FLOW_ID__ === 'number' ? window.__FLOW_ID__ : (parseInt(window.__FLOW_ID__,10)||0);
  const bannerEl = document.getElementById('adaptiveBanner');

  const state = {
    flowId: FLOW_ID || 0,
    currentLevel: null,
    allowed: true,
    paused: false,
    blocked_reason: null,
    paused_reason: null,
    next_eligible_at: null,
  };

  function showBanner(html, cls){
    if(!bannerEl) return;
    bannerEl.style.display = 'block';
    bannerEl.innerHTML = `<div class="alert ${cls} mb-0" role="alert">${html}</div>`;
  }

  function clearBanner(){
    if(!bannerEl) return;
    bannerEl.style.display = 'none';
    bannerEl.innerHTML = '';
  }

  function disableExamUI(disabled){
    const ids = ['submitAnswerBtn','submitExamBtn','toggleReview'];
    ids.forEach(id=>{ const el = document.getElementById(id); if(el){ el.disabled = !!disabled; }});
    const options = document.querySelectorAll('#qOptions input, #qOptions button');
    options.forEach(el=>{ el.disabled = !!disabled; });
  }

  async function getStatus(flowId){
    const url = `/NewFolder/student/backend/api/adaptive_status.php?flowId=${encodeURIComponent(flowId)}`;
    const res = await fetch(url, { credentials: 'include', headers: { 'Accept':'application/json','X-Requested-With':'XMLHttpRequest' }});
    const json = await res.json();
    if(!json.success) throw new Error(json.message || 'Failed to fetch adaptive status');
    return json;
  }

  async function begin(flowId){
    const res = await fetch('/NewFolder/student/backend/api/adaptive_begin.php', {
      method: 'POST',
      credentials: 'include',
      headers: { 'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest' },
      body: JSON.stringify({ flowId })
    });
    const json = await res.json();
    if(!json.success) throw new Error(json.message || 'Failed to begin adaptive flow');
    return json;
  }

  async function submit(flowId, levelIndex, passed){
    const res = await fetch('/NewFolder/student/backend/api/adaptive_submit.php', {
      method: 'POST',
      credentials: 'include',
      headers: { 'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest' },
      body: JSON.stringify({ flowId, levelIndex, passed })
    });
    const json = await res.json();
    if(!json.success) throw new Error(json.message || 'Failed to submit adaptive result');
    return json;
  }

  function renderStatus(){
    if(!state.flowId) return;
    if(state.paused){
      showBanner(`Level ${state.currentLevel} is currently paused. Reason: ${state.paused_reason || 'N/A'}`, 'alert-warning');
      disableExamUI(true);
      return;
    }
    if(!state.allowed){
      const msg = state.blocked_reason ? `${state.blocked_reason}` : 'You are not eligible to attempt this level yet.';
      const next = state.next_eligible_at ? ` Next eligible at: ${state.next_eligible_at}` : '';
      showBanner(`Blocked for Level ${state.currentLevel}. ${msg}${next}`, 'alert-danger');
      disableExamUI(true);
      return;
    }
    clearBanner();
    disableExamUI(false);
    showBanner(`Adaptive Flow: Level ${state.currentLevel}. You are eligible to proceed.`, 'alert-success');
  }

  async function bootstrap(){
    if(!state.flowId){
      // No adaptive flow on this page; do nothing
      return;
    }
    try{
      const s = await getStatus(state.flowId);
      state.currentLevel = s.currentLevel || s.levelIndex || 1;
      state.allowed = !!s.allowed;
      state.paused = !!s.paused;
      state.blocked_reason = s.blocked_reason || null;
      state.paused_reason = s.paused_reason || null;
      state.next_eligible_at = s.next_eligible_at || null;
      renderStatus();
    }catch(err){
      console.error('[adaptive] status error', err);
      showBanner(`Failed to load adaptive status: ${err.message}`, 'alert-danger');
      disableExamUI(true);
    }
  }

  // Public API for take_exam.js to call when the level is graded
  window.adaptive = {
    begin: async ()=>{
      if(!state.flowId) return;
      try{
        const b = await begin(state.flowId);
        state.currentLevel = b.currentLevel || state.currentLevel || 1;
        state.allowed = !!b.allowed;
        state.blocked_reason = b.reason || null;
        renderStatus();
        return b;
      }catch(err){
        console.error('[adaptive] begin error', err);
        showBanner(`Failed to start/resume adaptive flow: ${err.message}`, 'alert-danger');
        throw err;
      }
    },
    status: async ()=>{
      if(!state.flowId) return;
      const s = await getStatus(state.flowId);
      state.currentLevel = s.currentLevel || state.currentLevel || 1;
      state.allowed = !!s.allowed;
      state.paused = !!s.paused;
      state.blocked_reason = s.blocked_reason || null;
      state.paused_reason = s.paused_reason || null;
      state.next_eligible_at = s.next_eligible_at || null;
      renderStatus();
      return s;
    },
    submit: async (passed)=>{
      if(!state.flowId || !state.currentLevel) return;
      const resp = await submit(state.flowId, state.currentLevel, !!passed);
      // Handle outcomes
      if(resp.status === 'advance' && resp.next_level){
        state.currentLevel = resp.next_level;
        state.allowed = true;
        state.paused = false;
        state.blocked_reason = null;
        state.next_eligible_at = null;
        showBanner(`Advanced to Level ${state.currentLevel}.`, 'alert-success');
        // Reload or let caller reload questions for new level
      } else if(resp.status === 'blocked'){
        state.allowed = false;
        state.blocked_reason = resp.next_eligible_at ? `On cooldown.` : (resp.message || 'Blocked.');
        state.next_eligible_at = resp.next_eligible_at || null;
        showBanner(`Blocked. Next eligible at: ${state.next_eligible_at || 'TBA'}`, 'alert-danger');
        disableExamUI(true);
      } else if(resp.status === 'completed'){
        showBanner('Adaptive exam completed. Great job!', 'alert-success');
        disableExamUI(true);
      }
      return resp;
    },
    _state: state
  };

  document.addEventListener('DOMContentLoaded', bootstrap);
})();
