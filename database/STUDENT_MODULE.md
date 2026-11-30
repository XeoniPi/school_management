# KMA — Step 1: Student 360° Profile (2026-11-12)

## Install
1. **Backup** database + `uploads/` folder.
2. Overwrite the project files.
3. Admin → Accounts → **System Check** → **Install / Repair** (runs both SQL files in `database/migrations`, safe to repeat).
   (Or import `2026_11_12_001_student_profiles.sql` in phpMyAdmin — after the accounting one.)
4. Sidebar → **Students**.

## What it does
* Directory of all enrolled students: search (name, ID, roll, guardian phone), class chips with counts, status/gender filter, CSV export, fee-due column.
* One profile per student with tabs: **Overview · Fees · Documents · Notes · History**.
* Edit form (all validated): personal, class/section/roll/session/status, guardian, address, emergency contact & health, photo.
* Auto student ID `S-YYYY-NNNN` (continues the shared sequence); profiles for existing enrolled students are created automatically.
* Class history is written automatically whenever class / section / roll / session changes.
* Documents: PDF/JPG/PNG/WEBP ≤ 5 MB, type decided from real file content (a renamed .php is refused).
* Notes by category (general, academic, behaviour, health, achievement, guardian contact).
* Fees tab uses the Accounts module (bills, payments, dues) with direct "Collect fee".
* Permissions: new **Students** module in the permission matrix. Moderator: read/add/edit. Accounts role: read only. Delete = super admin only.

## Rules enforced by the server
Birth reg = 17 digits & unique among students · mobile 01XXXXXXXXX · NID 10–17 digits · DOB valid, not future, age 2–25 · roll unique per class + section + session · section letters/digits only · all text is HTML-stripped and escaped on output · CSRF on every action.

## Not in Step 1 (later steps)
Bulk promotion, ID-card printing, attendance (Step 2 will use class / section / roll from here), results.

## Tests
`php tests/students_test.php kma_test root` (51 checks) and `php tests/accounting_test.php kma_test root` (72 checks) — run on a COPY of the DB only.

## XAMPP checklist for you
1. Install / Repair → System Check shows *no red "Problem"* rows.
2. Students → your students appear with IDs like S-2026-0001.
3. Open a profile → click all 5 tabs.
4. Edit: change section & roll → Save → History tab shows a new row.
5. Edit: type a wrong phone (123) → a red message stays on screen and your typing is kept.
6. Edit: upload a photo → shown in header and in the list.
7. Documents: upload a PDF; try renaming a .txt to .pdf → refused.
8. Notes: add one; check dark mode toggle (all text readable).
9. Fees tab shows bills/payments; "Collect fee" opens the payment screen for this student.
10. Log in as the moderator user: can view/edit but cannot delete notes/documents.

## Also fixed in this delivery
* `pages/downloads.php` (public): queried a non-existent `sort_order` column of `downloads` → removed.
* `admin/views/profile-ledger.php`: broken SQL quoting from the accounting update → fixed (student/faculty ledger now reads the new ledger).
