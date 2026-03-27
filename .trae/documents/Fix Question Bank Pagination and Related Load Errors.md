## Diagnosis
- Frontend sends only `page` to the backend; it does not send `limit` from `#qb-items-per-page` (faculty/frontend/js/question_bank.js:280–291).
- Backend enforces a minimum page size of 10 (`questions.php:144`), so selecting `9` shows 10 rows, computes `pages=1`, and disables next/last.
- Frontend computes the range label using `pageSizeSelect.value` instead of the backend’s `pagination.limit`, causing mismatched "1–9 of 10" while 10 rows render (question_bank.js:420–427).
- `ERR_ABORTED` for `select2.full.min.js` indicates the app tries to load from `node_modules` via HTTP (`/NewFolder/node_modules/...`), which the server does not serve. `my_courses` JSON parser error (`Unexpected token '<'`) is caused by an HTML error/401 response rendering instead of JSON.

## Fix Plan
1. Pagination wiring
- Pass the selected page size to the backend: add `limit: $('#qb-items-per-page').val()` in the request (question_bank.js:280–291).
- Use backend-provided pagination values in the UI: pass the full `pagination` (`page`, `pages`, `total`, `limit`) to `renderPagination` (question_bank.js:301–309) and read `pagination.limit` (question_bank.js:422).
- Relax backend minimum page size: change `limit = min(100, max(10, intval($_GET['limit'] ?? 20)))` to `limit = min(100, max(1, intval($_GET['limit'] ?? 9)))` (faculty/backend/api/questions.php:144) so values 9/18/27/36 work.
- Ensure range label uses backend `total` and `limit` to display correct "start–end of total" (question_bank.js:425–427).

2. Optional UX polish (if desired)
- Keep page buttons stable and navigation handlers as-is; they already recalc on each load.
- If you want sequential row numbering per page, render `index + 1 + (pagination.page - 1) * pagination.limit` instead of DB id in the first column (question_bank.js:371–376). This is optional.

3. Resolve related load errors
- Replace `node_modules` Select2 path with a CDN or copy to a served `assets/vendor` folder to prevent `ERR_ABORTED` resource loads (frontend layout where Select2 is included, likely `faculty/frontend/views/exams.php`). Example CDN: `https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js`.
- Ensure all AJAX calls that expect JSON handle 401/HTML gracefully and log the response; confirm `my_courses.php` returns JSON with correct headers. The backend already standardizes sessions, but we’ll verify the frontend handler to avoid `parsererror` when a non-JSON response occurs.

## Implementation Steps
- Edit `faculty/frontend/js/question_bank.js`:
  - Add `limit` to the AJAX data payload.
  - Pass full `pagination` to `renderPagination` and switch to `pagination.limit`.
- Edit `faculty/backend/api/questions.php`:
  - Lower the minimum allowed `limit` to `1` and set default `9` to match the UI options.
- Update Select2 script/style includes to a CDN or served asset path.
- Verify `my_courses` frontend loader handles non-JSON safely and shows user feedback, and confirm the backend is returning JSON (no HTML preface).

## Verification
- Set "Items per page" to 9 with 10 total questions; confirm table shows 9 rows and the label reads `1 – 9 of 10`, next/last enabled, page 2 shows `10 – 10 of 10` with 1 row.
- Change to 18/27/36 and confirm counts/pages update correctly.
- Confirm pagination buttons enable/disable states reflect `current_page`/`total_pages`.
- Reload and confirm no `ERR_ABORTED` for Select2, and `my_courses` loads JSON without `parsererror`.

If this plan looks good, I’ll implement the changes and validate them end-to-end.