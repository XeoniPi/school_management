# KMA — Accounting & Inventory Module (2026-11-07)

## 1. Install (একবারই)
1. **Backup নিন** (Admin → Database Backup বা phpMyAdmin Export).
2. phpMyAdmin → `kma_school` → Import → `database/migrations/2026_11_07_001_accounting_inventory.sql`.
   - পুরনো `transactions` টেবিল **মুছে/বদলানো হয় না**; তার সব রো নতুন ledger-এ কপি হয় (একাধিকবার রান করলেও ডুপ্লিকেট হয় না)।
3. ফাইল কপি করুন (`/kma` ফোল্ডারে overwrite)। Admin → Users → Permission matrix-এ নতুন **Inventory** মডিউল দেখা যাবে।
4. Admin → Accounts খুলুন; "Books integrity" কার্ডে সব চেক সবুজ হওয়া উচিত।

## 2. কী আছে
| Page | কাজ |
|---|---|
| `accounts.php` | Overview, আয়/ব্যয়/জার্নাল ভাউচার, ভাউচার দেখা, reverse, প্রিন্ট |
| `accounts-fees.php` | ফি ইনভয়েস (একক + পুরো ক্লাস), ফি আদায় (auto/manual allocation), রসিদ, payment reverse, invoice cancel |
| `accounts-config.php` | Heads, Ledger accounts, Groups, Books-closing date, Audit trail |
| `accounts-reports.php` | Trial balance, Income & Expenditure, Balance sheet, Ledger, Cash/Bank book, Head summary, Fee collection, Dues aging, Supplier payables (Print + CSV) |
| `inventory.php` | Items, stock, item history |
| `inventory-docs.php` | Purchase, Return, Issue, Sale, Stock count, Opening stock, Supplier payment |
| `inventory-config.php` | Categories (type + accounting mapping), Suppliers |
| `inventory-reports.php` | Stock, Low stock, Valuation (ledger-এর সাথে মিল), Movements, Purchases, Issues/Sales, Adjustments, Supplier summary, Fixed assets |

## 3. হিসাবের নিয়ম (Accounting policy)
* **Double-entry**: প্রতিটি ভাউচারে debit = credit (PHP + DB verify)।
* **Posted ভাউচার বদলানো যায় না** — শুধু নোট/রেফারেন্স এডিট; ভুল হলে *Reverse* (mirror ভাউচার) করে নতুন এন্ট্রি।
* **Accrual**: ফি ইনভয়েস করলেই আয় (Dr Student Receivable, Cr Fee Income); আদায়ে Dr Cash/Bank, Cr Receivable। Discount = Fee Discounts & Waivers (ব্যয়)।
* **Inventory valuation = Weighted Average Cost**। Consumable issue → নির্বাচিত Expense head; Resale sale → Income + COGS; Fixed asset → Fixed Assets account (ইস্যু নয়, শুধু adjustment/write-off)। Depreciation **নেই**।
* **Head ≠ Ledger account**: Head = কর্মী যা বাছেন; Ledger account = যেখানে ব্যালান্স জমে। Head ব্যবহার হয়ে গেলে code/mapping লক; শুধু নাম বদলানো যায় (পুরনো লাইনে নামের snapshot থাকে)।
* Disabled head/account/item নতুন এন্ট্রিতে আসে না, ইতিহাস অক্ষত। Delete শুধু কখনো-ব্যবহার-না-হওয়া ও non-system রেকর্ড (এবং `delete` permission থাকলে)।
* Manual journal-এ Receivable/Payable/Inventory control account নিষিদ্ধ।
* **Books closing date**: Super admin সেট করলে ঐ তারিখ বা আগে পোস্ট/reverse হবে না।
* অর্থ integer paisa-তে হিসাব; qty ৩ দশমিক পর্যন্ত। সীমা: প্রতি লাইনে ৳ ৯৯,৯৯,৯৯৯.৯৯, qty ৯৯,৯৯৯.৯৯৯।

## 4. Permission
`accounts` ও `inventory` মডিউল: read/insert/edit/delete matrix।
* Configuration পেজ, Reverse/Cancel, নোট এডিট → **edit**; Delete → **delete** (accounts role-এর জন্য সবসময় বন্ধ, শুধু super admin)।
* Books-closing date → শুধু super_admin।

## 5. Security
CSRF সব POST-এ; permission server-side প্রতিটি action-এ; prepared statements; one-time form token (double-submit/replay বন্ধ) + DB unique idempotency key; FOR UPDATE row-lock (stock, supplier, invoice); সব আউটপুট `h()`; CSV formula-injection ফিল্টার; audit log (কে, কী, কখন, IP)।
**বাড়তি fix**: `requireAdminLogin()` এখন প্রতি request-এ `admin_users.is_active` ও role যাচাই করে — blocked ইউজার সাথে সাথে লগআউট হয় (আগে session শেষ না হওয়া পর্যন্ত ঢুকতে পারত)।
`tests/` ফোল্ডার `.htaccess` দিয়ে ব্লক ও CLI-only।

## 6. Test (CLI)
```
mysql -uroot -e "CREATE DATABASE kma_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -uroot kma_test < database/kma_backup_*.sql
mysql -uroot kma_test < database/migrations/2026_11_07_001_accounting_inventory.sql
php tests/accounting_test.php kma_test root
```
**কখনো live DB-তে চালাবেন না** (টেস্ট ডেটা লেখে)।

## 7. Known limitations (জেনে নিন)
* Single school (multi-academy / `academy_id` নেই)।
* Partial refund নেই — payment পুরোটা reverse করতে হয়। Advance/over-payment নেওয়া যায় না (due-এর বেশি নয়)।
* Fixed asset depreciation, bank reconciliation, custom fields, scheduled recurring invoices নেই।
* Purchase reverse করা যায় না যদি স্টকের কিছু অংশ আগেই ব্যবহার হয়ে গিয়ে থাকে/মূল্য মেলে না (Stock adjustment ব্যবহার করুন)।

## 8. Rollback
Backup থেকে restore করাই নিরাপদ। হাতে করতে চাইলে (FK-র উল্টো ক্রমে):
`inv_stock_movements, inv_document_items, inv_documents, inv_items, inv_categories, fee_payment_allocations, fee_payments, fee_invoice_items, fee_invoices, acc_voucher_lines, acc_vouchers, inv_suppliers, acc_audit_log, acc_sequences, acc_settings, acc_heads, acc_accounts, acc_groups` DROP করুন। পুরনো `transactions` অক্ষত থাকে।
