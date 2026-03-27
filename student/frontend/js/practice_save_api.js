'use strict';

(function (global) {
  const BASE_URL = '/NewFolder/student/backend/api/practice_sets_save_v2.php';
  const DEBUG_PREFIX = '[PracticeSetsSaveAPI]';

  function debugLog(message, data) {
    if (data !== undefined && data !== null) {
      console.debug(DEBUG_PREFIX, message, data);
    } else {
      console.debug(DEBUG_PREFIX, message);
    }
  }

  function validateSetData(setData) {
    if (typeof setData !== 'object' || setData === null) {
      throw new TypeError('setData must be a plain object');
    }

    const title = setData.title;
    if (!title || typeof title !== 'string' || title.trim() === '') {
      throw new Error('Practice set title is required');
    }

    const terms = setData.terms;
    if (!Array.isArray(terms) || terms.length === 0) {
      throw new Error('Practice set must have at least one term');
    }

    for (let i = 0; i < terms.length; i++) {
      const term = terms[i];
      if (!term || typeof term !== 'object') {
        throw new Error('Term ' + (i + 1) + ' must be an object');
      }
      if (!term.term || typeof term.term !== 'string' || term.term.trim() === '') {
        throw new Error('Term ' + (i + 1) + ' must have a non-empty term field');
      }
      if (!term.definition || typeof term.definition !== 'string' || term.definition.trim() === '') {
        throw new Error('Term ' + (i + 1) + ' must have a non-empty definition field');
      }
    }
  }

  async function request(method, payload) {
    debugLog('Making ' + method + ' request', {
      url: BASE_URL,
      payloadKeys: Object.keys(payload || {})
    });

    try {
      const response = await fetch(BASE_URL, {
        method,
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(payload || {}),
        credentials: 'include'
      });

      debugLog('Response received', {
        status: response.status,
        statusText: response.statusText,
        ok: response.ok
      });

      const contentType = response.headers.get('content-type') || '';
      let data = null;

      if (contentType.includes('application/json')) {
        try {
          data = await response.json();
        } catch (parseError) {
          debugLog('JSON parse error', parseError);
          throw new Error('Invalid JSON response from server');
        }
      } else {
        const text = await response.text();
        debugLog('Non-JSON response', { contentType, textLength: text.length });
        throw new Error('Server returned non-JSON response: ' + contentType);
      }

      if (!response.ok) {
        const message = (data && data.message) || 'Request failed with status ' + response.status;
        debugLog('Request failed', { status: response.status, message: message, data: data });
        const error = new Error(message);
        error.status = response.status;
        error.payload = data;
        throw error;
      }

      debugLog('Request successful', data);
      return data;
    } catch (networkError) {
      if (networkError.name === 'TypeError' && networkError.message.includes('fetch')) {
        debugLog('Network error', networkError);
        throw new Error('Network error: Unable to connect to server');
      }
      throw networkError;
    }
  }

  async function createPracticeSet(setData) {
    debugLog('Creating practice set');
    validateSetData(setData);
    
    const urlParams = new URLSearchParams(window.location.search);
    const sectionId = urlParams.get('section_id');

    const payload = {
      title: setData.title.trim(),
      description: (setData.description || '').trim(),
      category: (setData.category || '').trim(),
      quiz_mode: setData.quiz_mode || 'flashcards',
      section_id: sectionId ? parseInt(sectionId) : null,
      tags: Array.isArray(setData.tags) ? setData.tags : [],
      terms: setData.terms.map(function(term) {
        const t = {
          term: String(term.term || '').trim(),
          definition: String(term.definition || '').trim()
        };
        if (term.explanation && typeof term.explanation === 'string') {
          t.explanation = term.explanation;
        }
        if (term.extra) {
          t.extra = term.extra;
        }
        return t;
      })
    };

    debugLog('Normalized payload for creation', payload);
    return request('POST', payload);
  }

  async function updatePracticeSet(setData) {
    debugLog('Updating practice set');
    validateSetData(setData);
    
    if (!setData.id || typeof setData.id !== 'number' || setData.id <= 0) {
      throw new Error('Practice set ID is required for updates');
    }

    const payload = {
      id: setData.id,
      title: setData.title.trim(),
      description: (setData.description || '').trim(),
      category: (setData.category || '').trim(),
      quiz_mode: setData.quiz_mode || 'flashcards',
      tags: Array.isArray(setData.tags) ? setData.tags : [],
      terms: setData.terms.map(function(term) {
        const t = {
          term: String(term.term || '').trim(),
          definition: String(term.definition || '').trim()
        };
        if (term.explanation && typeof term.explanation === 'string') {
          t.explanation = term.explanation;
        }
        if (term.extra) {
          t.extra = term.extra;
        }
        return t;
      })
    };

    debugLog('Normalized payload for update', payload);
    return request('PUT', payload);
  }

  global.PracticeSetsSaveAPI = {
    create: createPracticeSet,
    update: updatePracticeSet,
    // Utility methods for debugging
    _debug: {
      validateSetData: validateSetData,
      debugLog: debugLog
    }
  };

  debugLog('API initialized');
})(typeof window !== 'undefined' ? window : globalThis);
