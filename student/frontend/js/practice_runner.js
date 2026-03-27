(function(){
  'use strict';

  const el = sel => document.querySelector(sel);
  const els = sel => Array.from(document.querySelectorAll(sel));
  const API = {
    sessions: '/NewFolder/student/backend/api/practice_sessions.php',
    terms: '/NewFolder/student/backend/api/practice_terms.php',
    answers: '/NewFolder/student/backend/api/practice_answers.php'
  };

  function toast(opts){ if (window.Swal && Swal.fire) Swal.fire(Object.assign({toast:true,position:'top-end',timer:2000,showConfirmButton:false,icon:'success'},opts||{})); }

  const sessionId = Number(window.PRACTICE_SESSION_ID||0);
  if (!sessionId) return;

  // Global runner state
  const R = {
    session: null,
    settings: null,
    terms: [],
    items: [],
    index: 0,
    answers: [],
    submitted: new Set(),
    startMs: 0,
    lastActionMs: 0,
    timer: { enabled:false, totalMs:0, remainMs:0, tickId: null },
    blocking: true,
  };

  // Utils
  function shuffle(a, seed){
    if (seed == null) { for (let i=a.length-1;i>0;i--){ const j=Math.floor(Math.random()*(i+1)); [a[i],a[j]]=[a[j],a[i]]; } return a; }
    // seeded PRNG (mulberry32)
    let t = (function(s){ let x=0; for (let i=0;i<String(s).length;i++){ x = (x*31 + String(s).charCodeAt(i))>>>0; } return x||1; })(seed);
    function rnd(){ t += 0x6D2B79F5; let r = Math.imul(t ^ t>>>15, 1 | t); r ^= r + Math.imul(r ^ r>>>7, 61 | r); return ((r ^ r>>>14) >>> 0) / 4294967296; }
    for (let i=a.length-1;i>0;i--){ const j=Math.floor(rnd()*(i+1)); [a[i],a[j]]=[a[j],a[i]]; }
    return a;
  }
  function clamp(n,min,max){ return Math.max(min, Math.min(max, n)); }
  function norm(s){ return String(s||'').toLowerCase().replace(/\s+/g,' ').trim(); }

  async function api(url, params){
    const res = await fetch(url + (params?.qs||''), { method: params?.method||'GET', credentials:'include', headers: { 'Content-Type':'application/json' }, body: params?.body? JSON.stringify(params.body): undefined });
    const js = await res.json().catch(()=>({success:false}));
    if (!js || js.success!==true) throw new Error(js && js.message || 'Request failed');
    return js;
  }

  // Leave protection
  window.addEventListener('beforeunload', (e) => { if (R.blocking){ e.preventDefault(); e.returnValue=''; return ''; } });
  el('#btnExit')?.addEventListener('click', (ev) => {
    if (!R.blocking) return; ev.preventDefault();
    Swal.fire({ icon:'warning', title:'Leave quiz?', text:'Your progress may be lost.', showCancelButton:true, confirmButtonText:'Leave' })
      .then(r=>{ if (r.isConfirmed){ R.blocking=false; window.location.href = el('#btnExit').getAttribute('href'); }});
  });

  function formatTime(ms){ if (!ms || ms<=0) return '00:00'; const s = Math.ceil(ms/1000); const m = Math.floor(s/60); const ss = s%60; return `${String(m).padStart(2,'0')}:${String(ss).padStart(2,'0')}`; }

  function setBadges(){
    const s = R.settings || {};
    const t = (s.type||'mc');
    const typeBadge = el('#badgeType');
    if (typeBadge){
      typeBadge.textContent = t.toUpperCase();
      // reset base class then colorize by type
      typeBadge.className = 'pill';
      if (t==='mc') typeBadge.className += ' bg-success-subtle text-success';
      else if (t==='tf') typeBadge.className += ' bg-primary-subtle text-primary';
      else typeBadge.className += ' bg-warning-subtle text-warning';
    }
    el('#badgeCount').textContent = `${clamp(R.index+1,1,R.items.length)}/${R.items.length}`;
    const ht = el('#headerTimer');
    if (R.timer.enabled){
      const t = formatTime(R.timer.remainMs);
      el('#badgeTimer').textContent = t; el('#badgeTimer').className = 'pill timer';
      if (ht) ht.textContent = t;
    } else {
      el('#badgeTimer').textContent = 'Untimed'; el('#badgeTimer').className = 'pill timer';
      if (ht) ht.textContent = '—:—';
    }
  }

  // Timer management
  let totalTimer = null;
  let questionTimer = null;
  let questionStartTime = 0;
  
  function startTimer(){
    const mins = Number(R.settings?.timeMin||0);
    if (mins > 0) {
      const totalMs = mins * 60 * 1000;
      const startTime = Date.now();
      
      el('#timerDisplay').style.display = 'block';
      
      totalTimer = setInterval(() => {
        const elapsed = Date.now() - startTime;
        const remaining = Math.max(0, totalMs - elapsed);
        el('#timerText').textContent = formatTime(remaining);
        
        if (remaining <= 0) {
          clearInterval(totalTimer);
          submitQuiz(true);
        }
      }, 1000);
    }
  }
  
  function startQuestionTimer() {
    const perQSecs = Number(R.settings?.timePerQ || 0);
    if (perQSecs > 0) {
      questionStartTime = Date.now();
      el('#questionTimer').style.display = 'block';
      
      if (questionTimer) clearInterval(questionTimer);
      
      questionTimer = setInterval(() => {
        const elapsed = Date.now() - questionStartTime;
        const remaining = Math.max(0, (perQSecs * 1000) - elapsed);
        el('#questionTimerText').textContent = formatTime(remaining);
        
        if (remaining <= 0) {
          clearInterval(questionTimer);
          // Auto-submit current question as wrong and move to next
          toast({icon: 'warning', title: 'Time up for this question!'});
          if (R.index < R.items.length - 1) {
            next();
          } else {
            submitQuiz(true);
          }
        }
      }, 1000);
    }
  }
  
  function updateTimers() {
    // This function can be called to refresh timer displays
    // Implementation depends on current timer states
  }

  function buildItems(){
    const s = R.settings; const list = R.terms.slice();
    shuffle(list, s.seed);
    const count = clamp(Number(s.count||10), 1, list.length);
    const picked = list.slice(0, count);
    const type = (s.type||'mc');
    const choicesN = clamp(Number(s.choices||4), 2, 6);
    const allDefs = R.terms.map(t => t.definition);
    const items = picked.map(term => {
      if (type==='mc'){
        // correct def + distractors
        const d = term.definition;
        const distractors = shuffle(allDefs.filter(x => x!==d).slice(), s.seed).slice(0, Math.max(choicesN-1, 1));
        const pool = shuffle([d, ...distractors], s.seed);
        const correctIndex = pool.indexOf(d);
        return { type:'mc', termId: term.id, stem: term.term, choices: pool, answer: correctIndex };
      }
      if (type==='tf'){
        // propose true by default 50/50
        const trueStatement = `${term.term}: ${term.definition}`;
        const isTrue = Math.random() < 0.5; // seedless ok
        const stem = isTrue ? trueStatement : `${term.term}: ${shuffle(allDefs.filter(x => x!==term.definition)).slice(0,1)[0] || term.definition}`;
        return { type:'tf', termId: term.id, stem, answer: isTrue ? 0 : 1, choices:['True','False'] };
      }
      // SA
      return { type:'sa', termId: term.id, stem: `Short Answer: ${term.term}`, key: term.definition };
    });
    if (s.shuffle) shuffle(items, s.seed);
    R.items = items;
    renderGrid();
  }

  function renderGrid(){
    const box = el('#qGridContainer'); if (!box) return;
    box.innerHTML = '';
    R.items.forEach((_,i)=>{
      const b = document.createElement('button');
      b.type='button'; b.className='btn btn-light btn-sm'; b.setAttribute('data-q',''+i);
      b.textContent = String(i+1);
      box.appendChild(b);
    });
    box.addEventListener('click', (e)=>{
      const bt = e.target.closest('button[data-q]'); if (!bt) return;
      const idx = Number(bt.getAttribute('data-q'));
      if (!isNaN(idx)) { R.index = clamp(idx,0,R.items.length-1); render(); }
    });
    refreshGridActive();
  }

  function refreshGridActive(){
    const box = el('#qGridContainer'); if (!box) return;
    box.querySelectorAll('button[data-q]').forEach((btn, i)=>{
      btn.classList.toggle('btn-primary', i===R.index);
      btn.classList.toggle('text-white', i===R.index);
      const a = R.answers[i];
      const isAnswered = a && (a.user_choice!=null || (typeof a.text==='string' && a.text.length>0));
      if (i!==R.index){
        btn.classList.toggle('btn-success', !!isAnswered);
        btn.classList.toggle('btn-light', !isAnswered);
      } else {
        // current question style already set to primary
        btn.classList.remove('btn-success');
      }
    });
  }

  function updateProgress(){
    const answered = R.submitted.size;
    const total = Math.max(1, R.items.length||1);
    const pct = Math.round((answered/total)*100);
    const bar = el('#progressBar'); if (bar) bar.style.width = `${pct}%`;
    const lab = el('#progressLabel'); if (lab) lab.textContent = `${answered}/${R.items.length} answered`;
    // Toggle header Submit only when all answered
    const submitTop = el('#btnSubmit');
    if (submitTop) submitTop.classList.toggle('d-none', answered !== R.items.length || R.items.length===0);
  }

  function render(){
    setBadges();
    const it = R.items[R.index]; if (!it) return;
    el('#qMeta').textContent = `Question ${R.index+1} of ${R.items.length}`;
    el('#qStem').textContent = it.stem;
    const qChoices = el('#qChoices'); const qSa = el('#qSa'); const saInput = el('#qSaInput');
    qChoices.innerHTML = '';
    if (it.type==='mc' || it.type==='tf'){
      qSa.classList.add('d-none'); if(saInput) saInput.value='';
      (it.choices||[]).forEach((c,i)=>{
        const div = document.createElement('div'); div.className='choice'; div.setAttribute('data-idx', String(i)); div.textContent = c; qChoices.appendChild(div);
      });
      // restore selection if any
      const prev = R.answers[R.index];
      if (prev && prev.user_choice!=null){ const node = qChoices.querySelector(`[data-idx="${prev.user_choice}"]`); node && node.classList.add('selected'); }
    } else {
      qSa.classList.remove('d-none'); qChoices.innerHTML='';
      if(saInput) saInput.value = (R.answers[R.index]?.text||'');
    }
    refreshGridActive();
    updateProgress();
  }
  
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
  
  function normalizeAnswer(text) {
    return String(text || '').toLowerCase().trim().replace(/[^\w\s]/g, '');
  }

  function selectChoice(idx){
    const it = R.items[R.index]; if (!it) return;
    const qChoices = el('#qChoices'); qChoices.querySelectorAll('.choice').forEach(n=>n.classList.remove('selected'));
    const node = qChoices.querySelector(`[data-idx="${idx}"]`); node && node.classList.add('selected');
    const now = Date.now(); const elapsed = now - (R.lastActionMs || R.startMs);
    R.lastActionMs = now;
    if (it.type==='mc' || it.type==='tf'){
      const isCorrect = Number(idx) === Number(it.answer) ? 1 : 0;
      // Save locally but DO NOT post or count yet; wait for Submit Answer
      R.answers[R.index] = { type: it.type, user_choice: Number(idx), is_correct: isCorrect, time_ms: elapsed };
      if (R.settings.instantCheck){
        Swal.fire({ toast:true, position:'top', showConfirmButton:false, timer:900, icon: isCorrect? 'success':'error', title: isCorrect? 'Correct':'Incorrect' });
      }
      refreshGridActive();
    }
  }

  async function postAnswer(it, a){
    try{
      await api(API.answers, { method:'POST', body:{ session_id: sessionId, term_id: it.termId, item_type: it.type, user_answer: (it.type==='sa'? a.text: a.user_choice), is_correct: !!a.is_correct, time_ms: a.time_ms } });
    }catch(_){ /* swallow */ }
  }

  function next(){
    if (R.index >= R.items.length-1) return;
    R.index++; 
    render();
    startQuestionTimer();
  }
  
  function prev(){ 
    if (!R.settings.allowBacktrack || R.index <= 0) return; 
    R.index--; 
    render();
    startQuestionTimer();
  }

  async function submitQuiz(auto){
    // For SA, capture input
    const it = R.items[R.index];
    if (it && it.type==='sa'){
      const text = el('#qSaInput').value || '';
      const now = Date.now(); const elapsed = now - (R.lastActionMs || R.startMs); R.lastActionMs = now;
      const isCorrect = normalizeAnswer(text) === normalizeAnswer(it.key) ? 1 : 0;
      const ans = { type:'sa', text, is_correct: isCorrect, time_ms: elapsed };
      R.answers[R.index] = ans; await postAnswer(it, ans);
    }
    try{
      await api(API.sessions, { method:'PUT', body:{ id: sessionId, completed_at: new Date().toISOString() } });
    }catch(_){ }
    R.blocking = false; 
    if (totalTimer) clearInterval(totalTimer);
    if (questionTimer) clearInterval(questionTimer);

    // Immediate review
    const correct = R.answers.filter(a=>a && Number(a.is_correct)===1).length;
    const total = R.items.length;
    const percent = Math.round((correct/Math.max(1,total))*100);

    const wrap = document.createElement('div');
    wrap.innerHTML = `
      <div class="card mt-3"><div class="card-body">
        <div class="d-flex align-items-center mb-2">
          <h5 class="mb-0">Review</h5>
          <span class="ms-auto badge ${percent>=75? 'bg-success-subtle text-success':'bg-warning-subtle text-warning'}">${percent}%</span>
        </div>
        <div class="small text-muted mb-2">${correct}/${total} correct</div>
        <ol id="reviewList" class="mb-0"></ol>
      </div></div>`;
    const cont = el('#leftCol') || el('.content-body .container-fluid'); if (cont){ cont.innerHTML=''; cont.appendChild(wrap); }

    const list = wrap.querySelector('#reviewList');
    R.items.forEach((q,i)=>{
      const a = R.answers[i] || {};
      const li = document.createElement('li'); li.className='mb-2';
      const ok = Number(a.is_correct)===1;
      if (q.type==='mc' || q.type==='tf'){
        const userTxt = q.choices?.[a.user_choice] ?? '(no answer)';
        const correctTxt = q.choices?.[q.answer];
        li.innerHTML = `<div class="fw-semibold">${q.stem}</div>
          <div class="small ${ok?'text-success':'text-danger'}">Your answer: ${userTxt} ${ok?'<i class=\'fas fa-check ms-1\'></i>':'<i class=\'fas fa-times ms-1\'></i>'}</div>
          <div class="small text-muted">Correct answer: ${correctTxt}</div>`;
      } else {
        li.innerHTML = `<div class="fw-semibold">${q.stem}</div>
          <div class="small ${ok?'text-success':'text-danger'}">Your answer: ${a.text? a.text : '(no answer)'} ${ok?'<i class=\'fas fa-check ms-1\'></i>':'<i class=\'fas fa-times ms-1\'></i>'}</div>
          <div class="small text-muted">Key: ${q.key}</div>`;
      }
      list.appendChild(li);
    });

    toast({ title: auto ? 'Time up! Quiz submitted.' : 'Submitted. Review shown.' });
  }

  function wire(){
    el('#qChoices').addEventListener('click', (e)=>{
      const node = e.target.closest('.choice'); if (!node) return;
      const idx = Number(node.getAttribute('data-idx')); selectChoice(idx);
    });
    const submitTop = el('#btnSubmit'); if (submitTop) submitTop.addEventListener('click', () => submitQuiz(false));
    const submitAns = el('#btnSubmitAnswer');
    if (submitAns){
      submitAns.addEventListener('click', async ()=>{
        const it = R.items[R.index]; if (!it) return;
        // For SA, capture now; for MC/TF ensure selection exists
        if (it.type==='sa'){
          const text = el('#qSaInput').value || '';
          const now = Date.now(); const elapsed = now - (R.lastActionMs || R.startMs); R.lastActionMs = now;
          const isCorrect = normalizeAnswer(text) === normalizeAnswer(it.key) ? 1 : 0;
          const ans = { type:'sa', text, is_correct: isCorrect, time_ms: elapsed };
          R.answers[R.index] = ans; await postAnswer(it, ans).catch(()=>{});
        } else if (!R.answers[R.index] || (R.answers[R.index].user_choice==null)) {
          toast({ icon:'warning', title:'Please select an answer' });
          return;
        } else {
          // Post MC/TF now on submit
          await postAnswer(it, R.answers[R.index]).catch(()=>{});
        }
        // Mark current as submitted
        R.submitted.add(R.index);
        updateProgress();
        // If all answered, reveal header Submit; otherwise go to next
        const answered = R.submitted.size;
        if (answered === R.items.length){ const st = el('#btnSubmit'); st && st.classList.remove('d-none'); }
        if (R.index < R.items.length-1){ R.index++; render(); startQuestionTimer(); }
      });
    }
  }

  async function load(){
    try{
      const sess = await api(API.sessions, { qs:`?id=${encodeURIComponent(sessionId)}` });
      R.session = sess.item || null; R.settings = (R.session && R.session.settings) || {};
      // Header title/subtitle if available
      const title = R.session?.title || 'Practice Quiz';
      const subtitle = R.session?.subtitle || (R.session?.course_code || '');
      if (el('#headerTitle')) el('#headerTitle').textContent = title;
      if (el('#headerSubtitle')) el('#headerSubtitle').textContent = subtitle || '—';
      // Badges initial
      setBadges();
      // Load terms
      const setId = R.session.set_id;
      const t = await api(`${API.terms}?set_id=${encodeURIComponent(setId)}`);
      R.terms = t.items || [];
      buildItems();
      R.startMs = Date.now(); R.lastActionMs = R.startMs; startTimer(); startQuestionTimer();
      render(); updateProgress();
    }catch(e){
      const a = el('#runnerAlert'); if(a) { a.classList.remove('d-none'); a.textContent = e.message || 'Failed to load session'; }
    }
  }

  document.addEventListener('DOMContentLoaded', () => { wire(); load(); });
})();
