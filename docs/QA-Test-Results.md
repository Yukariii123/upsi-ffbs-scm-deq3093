# QA Verification & Regression Test Results (v1.1.0)
- **Role:** QA Lead
- **Owner:** Nurliyana Syamimi binti Othman (D20231106401)
- **Sign-Off Status:** [Pending QA Lead Commit Sign-Off]

## Test Summary
- **CR-001 (FR1 Login Fix):** Passed — Valid passwords with trailing spaces/casing handled properly in `handleLogin()`.
- **CR-002 (QR Code Slip):** Passed — Dynamic client-side QR code rendered inside `#recordModal` (`#BK-XXXX`).
- **CR-003 (Search Debouncing):** Passed — 250ms debounce stabilizes `renderAdminTable()` and `renderUserTable()` (<100ms).
- **CI/CD Pipeline:** `UPSI FFBS CI Pipeline` passed on PR checks.
