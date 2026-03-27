# Faculty Question Bank Update

## Data Reset

- New endpoint `faculty/backend/api/cleanup_questions.php` securely wipes questions and associated options/responses.
- Scope: faculty wipes only their personal Question Bank; admin can wipe all via `scope=all`.
- Runs in a single transaction and records audit logs in `shared/logs/question_bank_audit.log`.

## Question Generation

- `faculty/backend/api/question_generator.php` now supports GET and POST with CORS and OPTIONS.
- Guarantees each generated item includes: stem, four choices (A–D), exactly one correct, difficulty, `topic_tags`, optional explanation.
- Frontend ingestion accepts both `text` and `option_text` keys for choices.

## Error Handling & UI

- Question details fetch fixed to use `question_id` on `/faculty/backend/api/questions.php?action=details`.
- Loading states added to the Question Bank table when fetching.
- All API responses standardized via `Response` with clear messages.

## Testing

- Added CLI script `faculty/backend/tests/question_bank_reset_test.php` to seed, wipe, and validate generator responses.

## Compatibility

- Changes preserve existing endpoints and schemas; generator output maps to the existing save API.
