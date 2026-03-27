/**
 * Practice Quiz Interface
 * Handles flashcards, MCQ, True/False, and Short Answer modes
 */

// Global state
const practiceState = {
  setId: window.__PRACTICE_SET_ID__,
  mode: window.__PRACTICE_MODE__ || 'flashcards',
  terms: [],
  currentIndex: 0,
  startTime: Date.now(),
  responses: [],
  knownTerms: new Set(),
  difficultTerms: new Set(),
  isFlipped: false,
  sessionData: {
    correct: 0,
    total: 0,
    timeSpent: 0
  }
};

// API endpoints
const API = {
  sets: '/NewFolder/student/backend/api/practice_sets.php',
  sessions: '/NewFolder/student/backend/api/practice_sessions.php'
};

// Utility functions
function apiCall(url, options = {}) {
  const defaultOptions = {
    method: 'GET',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin'
  };
  return fetch(url, { ...defaultOptions, ...options })
    .then(response => response.json())
    .catch(error => {
      console.error('API call failed:', error);
      return { success: false, message: 'Network error' };
    });
}

function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

function updateTimer() {
  const elapsed = Math.floor((Date.now() - practiceState.startTime) / 1000);
  const minutes = Math.floor(elapsed / 60);
  const seconds = elapsed % 60;
  document.getElementById('timer').textContent = 
    `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
}

function updateProgress() {
  // Count viewed terms instead of just current index
  const completed = practiceState.terms.filter(term => term.viewed).length;
  const total = practiceState.terms.length;
  const percentage = total > 0 ? Math.round((completed / total) * 100) : 0;
  
  document.getElementById('completedCount').textContent = completed;
  document.getElementById('termTotalProgress').textContent = total;
  document.getElementById('progressBar').style.width = `${percentage}%`;
  
  // Smart statistics based on mode
  const knownCount = practiceState.knownTerms.size;
  const difficultCount = practiceState.difficultTerms.size;
  
  document.getElementById('knownCount').textContent = knownCount;
  document.getElementById('difficultCount').textContent = difficultCount;
  
  if (practiceState.mode !== 'flashcards') {
    // Quiz mode: show real-time accuracy
    const score = practiceState.sessionData.total > 0 ? 
      Math.round((practiceState.sessionData.correct / practiceState.sessionData.total) * 100) : 0;
    document.getElementById('currentScore').textContent = `${score}%`;
    
    // Update progress bar color based on performance
    const progressBar = document.getElementById('progressBar');
    if (score >= 80) {
      progressBar.className = 'progress-bar bg-success';
    } else if (score >= 60) {
      progressBar.className = 'progress-bar bg-warning';
    } else {
      progressBar.className = 'progress-bar bg-danger';
    }
  } else {
    // Flashcard mode: show mastery rate
    const masteryRate = total > 0 ? Math.round((knownCount / total) * 100) : 0;
    document.getElementById('currentScore').textContent = `${masteryRate}%`;
    
    // Update progress bar color based on mastery
    const progressBar = document.getElementById('progressBar');
    if (masteryRate >= 70) {
      progressBar.className = 'progress-bar bg-success';
    } else if (masteryRate >= 40) {
      progressBar.className = 'progress-bar bg-warning';
    } else {
      progressBar.className = 'progress-bar bg-info';
    }
  }
}

function updateTermsGrid() {
  const grid = document.getElementById('termsGrid');
  if (!grid) return;
  
  const html = practiceState.terms.map((term, index) => {
    let className = 'btn btn-sm btn-outline-secondary';
    const isActive = index === practiceState.currentIndex;
    const isKnown = practiceState.knownTerms.has(term.id);
    const isDiff = practiceState.difficultTerms.has(term.id);
    if (isKnown) className = 'btn btn-sm btn-success';
    else if (isDiff) className = 'btn btn-sm btn-warning';
    else if (term.viewed) className = 'btn btn-sm btn-secondary';
    if (isActive) className = 'btn btn-sm btn-primary';
    
    return `<button class="${className}" onclick="goToTerm(${index})" title="${escapeHtml(term.term)}">${index + 1}</button>`;
  }).join('');
  
  grid.innerHTML = html;
}

function updateNavigation() {
  const prevBtn = document.getElementById('prevBtn');
  const nextBtn = document.getElementById('nextBtn');
  const finishBtn = document.getElementById('finishPracticeBtn');
  
  prevBtn.disabled = practiceState.currentIndex === 0;
  
  // Show finish button only when all questions are completed or on last term
  const isLastTerm = practiceState.currentIndex >= practiceState.terms.length - 1;
  const allAnswered = practiceState.mode !== 'flashcards' ? 
    practiceState.responses.length >= practiceState.terms.length : false;
  
  if (isLastTerm || allAnswered) {
    nextBtn.style.display = 'none';
    finishBtn.style.display = 'inline-block';
  } else {
    nextBtn.style.display = 'inline-block';
    finishBtn.style.display = 'none';
    nextBtn.innerHTML = 'Next <i class="fas fa-chevron-right ms-2"></i>';
    nextBtn.onclick = nextTerm;
  }
}

// Mode-specific functions
function showFlashcard() {
  document.getElementById('flashcardMode').style.display = 'block';
  document.getElementById('quizMode').style.display = 'none';
  document.getElementById('flipBtn').style.display = 'inline-block';
  document.getElementById('submitAnswerBtn').style.display = 'none';
  document.getElementById('toggleKnown').style.display = 'inline-block';
  document.getElementById('toggleDifficult').style.display = 'inline-block';
  
  const term = practiceState.terms[practiceState.currentIndex];
  if (!term) return;
  
  document.getElementById('flashcardTerm').textContent = term.term;
  document.getElementById('flashcardDefinition').textContent = term.definition;
  
  // Reset flip state
  practiceState.isFlipped = false;
  document.getElementById('flashcard').classList.remove('flipped');
  
  // Update known/difficult button states
  const knownBtn = document.getElementById('toggleKnown');
  const difficultBtn = document.getElementById('toggleDifficult');
  
  if (practiceState.knownTerms.has(term.id)) {
    knownBtn.classList.remove('btn-outline-success');
    knownBtn.classList.add('btn-success');
  } else {
    knownBtn.classList.remove('btn-success');
    knownBtn.classList.add('btn-outline-success');
  }
  
  if (practiceState.difficultTerms.has(term.id)) {
    difficultBtn.classList.remove('btn-outline-warning');
    difficultBtn.classList.add('btn-warning');
  } else {
    difficultBtn.classList.remove('btn-warning');
    difficultBtn.classList.add('btn-outline-warning');
  }
}

function showQuiz() {
  document.getElementById('flashcardMode').style.display = 'none';
  document.getElementById('quizMode').style.display = 'block';
  document.getElementById('flipBtn').style.display = 'none';
  document.getElementById('submitAnswerBtn').style.display = 'inline-block';
  document.getElementById('toggleKnown').style.display = 'none';
  document.getElementById('toggleDifficult').style.display = 'none';
  
  const term = practiceState.terms[practiceState.currentIndex];
  if (!term) return;
  
  generateQuizQuestion(term);
}

function generateQuizQuestion(term) {
  const questionEl = document.getElementById('quizQuestion');
  const optionsEl = document.getElementById('quizOptions');
  const shortAnswerEl = document.getElementById('shortAnswerContainer');
  const feedbackEl = document.getElementById('feedbackContainer');
  
  // Hide feedback and short answer by default
  feedbackEl.style.display = 'none';
  shortAnswerEl.style.display = 'none';
  optionsEl.innerHTML = '';
  
  if (practiceState.mode === 'mcq') {
    questionEl.textContent = `What is the definition of "${term.term}"?`;

    let options = [];
    let provided = null;
    try {
      provided = term.extra ? (typeof term.extra === 'string' ? JSON.parse(term.extra) : term.extra) : null;
    } catch (_) { provided = null; }
    if (provided && Array.isArray(provided.choices) && provided.choices.length >= 2) {
      options = provided.choices.map(c => String(c||''));
    } else {
      options = [term.definition];
      const otherTerms = practiceState.terms.filter(t => t.id !== term.id);
      for (let i = 0; i < 3 && i < otherTerms.length; i++) {
        const randomTerm = otherTerms[Math.floor(Math.random() * otherTerms.length)];
        if (!options.includes(randomTerm.definition)) {
          options.push(randomTerm.definition);
        }
      }
    }

    for (let i = options.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [options[i], options[j]] = [options[j], options[i]];
    }

    options.forEach((option, index) => {
      const optionEl = document.createElement('div');
      optionEl.className = 'quiz-option';
      optionEl.innerHTML = `
        <input type="radio" name="quizAnswer" value="${escapeHtml(option)}" id="option${index}" class="d-none">
        <label for="option${index}" class="w-100 mb-0">${escapeHtml(option)}</label>
      `;
      optionEl.onclick = () => selectOption(optionEl, option);
      optionsEl.appendChild(optionEl);
    });
    
  } else if (practiceState.mode === 'true_false') {
    questionEl.innerHTML = `<strong>${escapeHtml(term.term)}</strong><br><small class="text-muted">Choose True or False</small>`;

    let tfMeta = null;
    try { tfMeta = term.extra ? (typeof term.extra === 'string' ? JSON.parse(term.extra) : term.extra) : null; } catch(_) { tfMeta = null; }
    const correctTF = (tfMeta && typeof tfMeta.tfCorrect === 'boolean') ? tfMeta.tfCorrect : (String(term.definition).toLowerCase()==='true');
    let tfMeta2 = null;
    try { tfMeta2 = term.extra ? (typeof term.extra === 'string' ? JSON.parse(term.extra) : term.extra) : null; } catch(_) { tfMeta2 = null; }
    const explanation = (typeof term.explanation === 'string' && term.explanation.trim())
      ? term.explanation
      : ((tfMeta2 && typeof tfMeta2.explanation === 'string') ? tfMeta2.explanation : '');
    practiceState.currentQuestionData = { correctAnswer: correctTF, explanation };
    
    // Render True/False options
    ['True', 'False'].forEach((option, index) => {
      const optionEl = document.createElement('div');
      optionEl.className = 'quiz-option';
      optionEl.innerHTML = `
        <input type="radio" name="quizAnswer" value="${option}" id="option${index}" class="d-none">
        <label for="option${index}" class="w-100 mb-0 text-center fw-bold">${option}</label>
      `;
      optionEl.onclick = () => selectOption(optionEl, option === 'True');
      optionsEl.appendChild(optionEl);
    });
    
  } else if (practiceState.mode === 'short_answer') {
    questionEl.textContent = `What does "${term.term}" mean?`;
    shortAnswerEl.style.display = 'block';
    document.getElementById('shortAnswerInput').value = '';
    document.getElementById('shortAnswerInput').focus();
  }
}

function selectOption(optionEl, value) {
  // Remove selection from all options
  document.querySelectorAll('.quiz-option').forEach(el => {
    el.classList.remove('selected');
  });
  
  // Select this option
  optionEl.classList.add('selected');
  optionEl.querySelector('input').checked = true;
  
  // Store the answer
  practiceState.currentAnswer = value;
  
  // Enable submit button
  document.getElementById('submitAnswerBtn').disabled = false;
}

function submitAnswer() {
  const term = practiceState.terms[practiceState.currentIndex];
  if (!term) return;
  
  let isCorrect = false;
  let userAnswer = practiceState.currentAnswer;
  
  if (practiceState.mode === 'mcq') {
    isCorrect = userAnswer === term.definition;
  } else if (practiceState.mode === 'true_false') {
    isCorrect = userAnswer === practiceState.currentQuestionData.correctAnswer;
  } else if (practiceState.mode === 'short_answer') {
    userAnswer = document.getElementById('shortAnswerInput').value.trim();
    // Simple similarity check (you can enhance this)
    isCorrect = userAnswer.toLowerCase().includes(term.definition.toLowerCase().substring(0, 10)) ||
                term.definition.toLowerCase().includes(userAnswer.toLowerCase());
  }
  
  // Update session data
  practiceState.sessionData.total++;
  if (isCorrect) {
    practiceState.sessionData.correct++;
    practiceState.knownTerms.add(term.id);
  } else {
    practiceState.difficultTerms.add(term.id);
  }
  
  // Store response
  practiceState.responses.push({
    termId: term.id,
    userAnswer,
    correctAnswer: term.definition,
    isCorrect,
    timestamp: Date.now()
  });
  
  // Show feedback (append explanation for true/false when available)
  const explanation = (practiceState.mode === 'true_false' && practiceState.currentQuestionData && practiceState.currentQuestionData.explanation) ? practiceState.currentQuestionData.explanation : '';
  showFeedback(isCorrect, term.definition, explanation);
  
  // Disable submit button
  document.getElementById('submitAnswerBtn').disabled = true;
  
  // Update progress
  updateProgress();
  updateTermsGrid();
}

function showFeedback(isCorrect, correctAnswer, explanation) {
  const feedbackEl = document.getElementById('feedbackContainer');
  const alertEl = document.getElementById('feedbackAlert');
  const textEl = document.getElementById('feedbackText');
  const correctEl = document.getElementById('correctAnswer');
  const correctTextEl = document.getElementById('correctAnswerText');
  
  if (isCorrect) {
    alertEl.className = 'alert alert-success';
    const exp = (typeof explanation === 'string' && explanation.trim()) ? ` ${escapeHtml(explanation.trim())}` : '';
    textEl.innerHTML = `<i class="fas fa-check-circle me-2"></i>Correct!${exp}`;
    correctEl.style.display = 'none';
  } else {
    alertEl.className = 'alert alert-danger';
    textEl.innerHTML = '<i class="fas fa-times-circle me-2"></i>Incorrect';
    correctEl.style.display = 'block';
    correctTextEl.textContent = correctAnswer;
  }
  
  feedbackEl.style.display = 'block';
}

// Navigation functions
function goToTerm(index) {
  if (index >= 0 && index < practiceState.terms.length) {
    practiceState.currentIndex = index;
    showCurrentTerm();
    updateNavigation();
    updateProgress();
    updateTermsGrid();
  }
}

function previousTerm() {
  if (practiceState.currentIndex > 0) {
    goToTerm(practiceState.currentIndex - 1);
  }
}

function nextTerm() {
  if (practiceState.currentIndex < practiceState.terms.length - 1) {
    goToTerm(practiceState.currentIndex + 1);
  } else {
    finishPractice();
  }
}

function showCurrentTerm() {
  const term = practiceState.terms[practiceState.currentIndex];
  if (!term) return;
  
  // Update header
  document.getElementById('termIndex').textContent = practiceState.currentIndex + 1;
  document.getElementById('termTotal').textContent = practiceState.terms.length;
  
  // Show appropriate mode
  if (practiceState.mode === 'flashcards') {
    showFlashcard();
    document.getElementById('currentMode').textContent = 'Flashcard';
  } else {
    showQuiz();
    document.getElementById('currentMode').textContent = 
      practiceState.mode === 'mcq' ? 'Multiple Choice' :
      practiceState.mode === 'true_false' ? 'True/False' : 'Short Answer';
  }
}

// Event handlers
function flipCard() {
  practiceState.isFlipped = !practiceState.isFlipped;
  document.getElementById('flashcard').classList.toggle('flipped');
  
  // Update progress when card is flipped (counts as viewing the term)
  if (practiceState.isFlipped) {
    // Mark this term as viewed/completed for progress tracking
    const currentTerm = practiceState.terms[practiceState.currentIndex];
    if (currentTerm && !currentTerm.viewed) {
      currentTerm.viewed = true;
      updateProgress();
      updateTermsGrid();
    }
  }
}

function toggleKnown() {
  const term = practiceState.terms[practiceState.currentIndex];
  if (!term) return;
  
  if (practiceState.knownTerms.has(term.id)) {
    practiceState.knownTerms.delete(term.id);
  } else {
    practiceState.knownTerms.add(term.id);
    practiceState.difficultTerms.delete(term.id); // Remove from difficult if marked as known
    term.viewed = true; // Count towards completion
  }
  
  updateProgress();
  updateTermsGrid();
  showFlashcard(); // Refresh button states
  // Auto-advance to next term for seamless flow
  setTimeout(() => { if (practiceState.currentIndex < practiceState.terms.length - 1) nextTerm(); }, 150);
}

function toggleDifficult() {
  const term = practiceState.terms[practiceState.currentIndex];
  if (!term) return;
  
  if (practiceState.difficultTerms.has(term.id)) {
    practiceState.difficultTerms.delete(term.id);
  } else {
    practiceState.difficultTerms.add(term.id);
    practiceState.knownTerms.delete(term.id); // Remove from known if marked as difficult
    term.viewed = true; // Count towards completion
  }
  
  updateProgress();
  updateTermsGrid();
  showFlashcard(); // Refresh button states
  // Auto-advance to next term for seamless flow
  setTimeout(() => { if (practiceState.currentIndex < practiceState.terms.length - 1) nextTerm(); }, 150);
}

async function finishPractice() {
  const timeSpent = Math.floor((Date.now() - practiceState.startTime) / 1000);
  
  try {
    // Save session data
    const sessionData = {
      set_id: practiceState.setId,
      mode: practiceState.mode,
      time_spent: timeSpent,
      terms_studied: practiceState.terms.length,
      known_terms: Array.from(practiceState.knownTerms),
      difficult_terms: Array.from(practiceState.difficultTerms),
      responses: practiceState.responses
    };
    
    if (practiceState.mode !== 'flashcards') {
      sessionData.score = practiceState.sessionData.total > 0 ? 
        Math.round((practiceState.sessionData.correct / practiceState.sessionData.total) * 100) : 0;
    }
    
    await apiCall(API.sessions, {
      method: 'POST',
      body: JSON.stringify(sessionData)
    });
    
    // Show enhanced completion message
    const minutes = Math.floor(timeSpent / 60);
    const seconds = timeSpent % 60;
    const timeFormatted = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    let htmlContent = '';
    if (practiceState.mode === 'flashcards') {
      const masteryRate = practiceState.terms.length > 0 ? 
        Math.round((practiceState.knownTerms.size / practiceState.terms.length) * 100) : 0;
      
      htmlContent = `
        <div class="text-center">
          <div class="mb-4">
            <i class="fas fa-graduation-cap text-success" style="font-size: 3rem;"></i>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-4">
              <div class="bg-light rounded p-3">
                <div class="h4 mb-1 text-primary">${timeFormatted}</div>
                <div class="small text-muted">Study Time</div>
              </div>
            </div>
            <div class="col-4">
              <div class="bg-light rounded p-3">
                <div class="h4 mb-1 text-success">${practiceState.knownTerms.size}</div>
                <div class="small text-muted">Known Terms</div>
              </div>
            </div>
            <div class="col-4">
              <div class="bg-light rounded p-3">
                <div class="h4 mb-1 text-warning">${practiceState.difficultTerms.size}</div>
                <div class="small text-muted">Need Review</div>
              </div>
            </div>
          </div>
          <div class="progress mb-3" style="height: 10px;">
            <div class="progress-bar bg-success" style="width: ${masteryRate}%"></div>
          </div>
          <div class="text-muted">Mastery Rate: ${masteryRate}%</div>
        </div>
      `;
    } else {
      htmlContent = `
        <div class="text-center">
          <div class="mb-4">
            <i class="fas fa-trophy text-warning" style="font-size: 3rem;"></i>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-3">
              <div class="bg-light rounded p-3">
                <div class="h4 mb-1 text-success">${sessionData.score}%</div>
                <div class="small text-muted">Score</div>
              </div>
            </div>
            <div class="col-3">
              <div class="bg-light rounded p-3">
                <div class="h4 mb-1 text-primary">${timeFormatted}</div>
                <div class="small text-muted">Time</div>
              </div>
            </div>
            <div class="col-3">
              <div class="bg-light rounded p-3">
                <div class="h4 mb-1 text-success">${practiceState.sessionData.correct}</div>
                <div class="small text-muted">Correct</div>
              </div>
            </div>
            <div class="col-3">
              <div class="bg-light rounded p-3">
                <div class="h4 mb-1 text-danger">${practiceState.sessionData.total - practiceState.sessionData.correct}</div>
                <div class="small text-muted">Incorrect</div>
              </div>
            </div>
          </div>
          <div class="progress mb-3" style="height: 10px;">
            <div class="progress-bar bg-success" style="width: ${sessionData.score}%"></div>
          </div>
        </div>
      `;
    }
    
    await Swal.fire({
      title: `${practiceState.mode === 'flashcards' ? 'Study' : 'Quiz'} Complete!`,
      html: htmlContent,
      icon: 'success',
      confirmButtonText: 'Return to Practice Sets',
      confirmButtonColor: '#198754',
      width: '500px'
    });
    
    // Return to practice sets
    window.location.href = '/NewFolder/student/frontend/views/resources.php?tab=practice';
    
  } catch (error) {
    console.error('Error saving session:', error);
    Swal.fire({
      title: 'Session Saved Locally',
      text: 'Your progress has been saved locally. You can return to practice sets.',
      icon: 'warning',
      confirmButtonText: 'Continue'
    }).then(() => {
      window.location.href = '/NewFolder/student/frontend/views/resources.php?tab=practice';
    });
  }
}

// Initialize practice session
async function initializePractice() {
  try {
    // Load practice set data
    const response = await apiCall(`${API.sets}?id=${practiceState.setId}`);
    
    if (!response.success || !response.set) {
      throw new Error(response.message || 'Failed to load practice set');
    }
    
    const setData = response.set;
    practiceState.terms = (setData.terms || []).map((t, i) => {
      const idVal = (t.id != null && String(t.id).trim() !== '') ? String(t.id) : `local-${i+1}`;
      return { id: idVal, term: t.term, definition: t.definition, extra: t.extra ?? null, viewed: Boolean(t.viewed) };
    });
    
    if (practiceState.terms.length === 0) {
      throw new Error('This practice set has no terms');
    }
    
    // Update UI
    document.getElementById('practiceTitle').textContent = setData.title;
    document.getElementById('practiceCategory').textContent = setData.category || 'Uncategorized';
    document.getElementById('termTotal').textContent = practiceState.terms.length;
    document.getElementById('termTotalProgress').textContent = practiceState.terms.length;
    
    // Start timer
    setInterval(updateTimer, 1000);
    
    // Initialize display
    showCurrentTerm();
    updateNavigation();
    updateProgress();
    updateTermsGrid();
    
  } catch (error) {
    console.error('Failed to initialize practice:', error);
    Swal.fire({
      title: 'Error',
      text: error.message || 'Failed to load practice set',
      icon: 'error',
      confirmButtonText: 'Return to Practice Sets'
    }).then(() => {
      window.location.href = '/NewFolder/student/frontend/views/resources.php?tab=practice';
    });
  }
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
  // Navigation buttons
  document.getElementById('prevBtn').onclick = previousTerm;
  document.getElementById('nextBtn').onclick = nextTerm;
  
  // Mode-specific buttons
  document.getElementById('flipBtn').onclick = flipCard;
  document.getElementById('submitAnswerBtn').onclick = submitAnswer;
  document.getElementById('toggleKnown').onclick = toggleKnown;
  document.getElementById('toggleDifficult').onclick = toggleDifficult;
  
  // Finish button
  document.getElementById('finishPracticeBtn').onclick = finishPractice;
  
  // Flashcard click to flip
  document.getElementById('flashcard').onclick = flipCard;
  
  // Keyboard shortcuts
  document.addEventListener('keydown', function(e) {
    if (e.target.tagName === 'TEXTAREA' || e.target.tagName === 'INPUT') return;
    
    switch(e.key) {
      case 'ArrowLeft':
        e.preventDefault();
        previousTerm();
        break;
      case 'ArrowRight':
        e.preventDefault();
        nextTerm();
        break;
      case ' ':
        e.preventDefault();
        if (practiceState.mode === 'flashcards') {
          flipCard();
        }
        break;
      case 'Enter':
        e.preventDefault();
        if (practiceState.mode !== 'flashcards' && !document.getElementById('submitAnswerBtn').disabled) {
          submitAnswer();
        }
        break;
    }
  });
  
  // Initialize
  initializePractice();
});

// Global functions for inline event handlers
window.goToTerm = goToTerm;
window.nextTerm = nextTerm;
window.previousTerm = previousTerm;
