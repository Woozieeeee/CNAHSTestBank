<?php
/**
 * AI Configuration
 * Configure your AI provider settings here.
 */

// Provider: 'openai', 'gemini', 'anthropic', or 'local' (fallback)
// 'gemini' is recommended for the free tier (Google AI Studio)
defined('AI_PROVIDER') or define('AI_PROVIDER', 'gemini'); 

// API Keys - Replace with actual keys or set via environment variables
// Get a free Gemini API key at: https://aistudio.google.com/app/apikey
defined('OPENAI_API_KEY') or define('OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: '');
defined('GEMINI_API_KEY') or define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');

// Model selection
// 'gemini-1.5-flash' is the most cost-effective/free option for Gemini
defined('OPENAI_MODEL') or define('OPENAI_MODEL', 'gpt-4o-mini');
defined('GEMINI_MODEL') or define('GEMINI_MODEL', 'gemini-1.5-flash');

// Generation settings
defined('AI_MAX_TOKENS') or define('AI_MAX_TOKENS', 2000);
defined('AI_TEMPERATURE') or define('AI_TEMPERATURE', 0.7);
?>