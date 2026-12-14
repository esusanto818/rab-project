# Fakta skema (dihasilkan otomatis dari docs/_schema_dump.sql)

Dibuat oleh gen-skema-fakta.py: parsing teks dump, tanpa tebakan. Nomor baris merujuk ke dump. Dokumen lain harus menyalin nama dari sini.

## Ringkasan angka

| Objek | Jumlah |
|---|---|
| Tabel | 128 |
| View / materialized view | 20 |
| Foreign key | 254 |
| Trigger (deklarasi) | 40 |
| Fungsi / prosedur | 31 |
| Pesan RAISE | 67 |

## Tabel

| Tabel | Baris dump | PK | Kolom status | FK keluar | CHECK |
|---|---|---|---|---|---|
| `archive.m_materials` | 1375 | (id) |  |  |  |
| `public.accounting_periods` | 1409 | (id) |  |  |  |
| `public.ai_variance_logs` | 1441 | (id) |  | (project_id) REFERENCES public.projects(id) ON DELETE CASCADE (baris 11488) | CONSTRAINT ai_variance_logs_risk_level_check CHECK (((risk_level)::text = ANY ((ARRAY['LOW'::character varying, 'MEDIUM'::character varying, 'HIGH'::character varying, 'CRITICAL'::character varying])::text[]))) |
| `public.bin_locations` | 1485 | (id) |  | (warehouse_id) REFERENCES public.warehouses(id) ON DELETE CASCADE (baris 11320) |  |
| `public.budget_items` | 1520 | (id) |  | (expense_id) REFERENCES public.expense_master(id) ON DELETE SET NULL (baris 11328); (material_id) REFERENCES public.materials(id) ON DELETE SET NULL (baris 11336); (project_id) REFERENCES public.projects(id) ON DELETE CASCADE (baris 11344) | CONSTRAINT budget_items_category_check CHECK (((category)::text = ANY ((ARRAY['Material'::character varying, 'Upah'::character varying, 'Peralatan'::character varying, 'Transport'::character varying, 'Konsumsi'::character varying, 'Lain-lain'::character varying])::text[]))); CONSTRAINT budget_items_material_source_check CHECK (((material_source)::text = ANY ((ARRAY['COMPANY'::character varying, 'CLIENT_SUPPLIED'::character varying])::text[]))) |
| `public.chart_of_accounts` | 1583 | (id) |  | (parent_id) REFERENCES public.chart_of_accounts(id) (baris 11352) |  |
| `public.clients` | 1616 | (id) |  |  |  |
| `public.coa_accounts` | 1650 | (id) |  | (parent_id) REFERENCES public.coa_accounts(id) ON DELETE SET NULL (baris 11360) | CONSTRAINT coa_accounts_account_type_check CHECK (((account_type)::text = ANY ((ARRAY['Aset'::character varying, 'Kewajiban'::character varying, 'Ekuitas'::character varying, 'Pendapatan'::character varying, 'Beban'::character varying])::text[]))); CONSTRAINT coa_accounts_normal_balance_check CHECK (((normal_balance)::text = ANY ((ARRAY['Debit'::character varying, 'Kredit'::character varying])::text[]))) |
| `public.company_profile` | 1688 | (id) |  |  | CONSTRAINT company_profile_id_check CHECK ((id = 1)) |
| `public.customer_npwp` | 1720 | (id) |  | (customer_id) REFERENCES public.m_customer(id) (baris 11496) |  |
| `public.dashboard_ai_cache` | 1752 | (project_id) |  |  |  |
| `public.data_log_delete` | 1764 |  |  |  |  |
| `public.data_log_insert` | 1814 |  |  |  |  |
| `public.data_log_update` | 1864 |  |  |  |  |
| `public.department_section` | 1914 | (id) |  | (department_id) REFERENCES public.m_department(id) (baris 11504) |  |
| `public.employee_department` | 1953 | (id) |  | (department_id) REFERENCES public.m_department(id) (baris 11512); (employee_id) REFERENCES public.m_employee(id) (baris 11520) |  |
| `public.employee_section` | 1987 | (id) |  | (employee_id) REFERENCES public.m_employee(id) (baris 11528) |  |
| `public.employee_status` | 2022 | (id) | status_id integer | (employee_id) REFERENCES public.m_employee(id) (baris 11536) |  |
| `public.expense_master` | 2054 | (id) |  | (created_by) REFERENCES public.m_user_system(id) (baris 11368); (updated_by) REFERENCES public.m_user_system(id) (baris 11376) | CONSTRAINT expense_master_category_check CHECK (((category)::text = ANY ((ARRAY['Upah'::character varying, 'Peralatan'::character varying, 'Transport'::character varying, 'Konsumsi'::character varying, 'Lain-lain'::character varying])::text[]))) |
| `public.finance_settings` | 2108 | (id) |  | (base_currency_id) REFERENCES public.m_currency(id) (baris 11384); (report_currency_id) REFERENCES public.m_currency(id) (baris 11392) | CONSTRAINT finance_settings_amount_decimals_check CHECK (((amount_decimals >= 0) AND (amount_decimals <= 4))); CONSTRAINT finance_settings_default_rate_type_check CHECK (((default_rate_type)::text = ANY ((ARRAY['KMK'::character varying, 'BI'::character varying, 'MANUAL'::character varying])::text[]))); CONSTRAINT finance_settings_fiscal_year_start_month_check CHECK (((fiscal_year_start_month >= 1) AND (fiscal_year_start_month <= 12))); CONSTRAINT finance_settings_id_check CHECK ((id = 1)); CO... |
| `public.financial_expense_allocations` | 2130 | (id) |  | (financial_expense_id) REFERENCES public.financial_expenses(id) ON DELETE CASCADE (baris 11400); (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE RESTRICT (baris 11408); (task_expense_id) REFERENCES public.task_expenses(id) ON DELETE RESTRICT (baris 11416) | CONSTRAINT financial_expense_allocations_amount_check CHECK ((amount > (0)::numeric)) |
| `public.financial_expenses` | 2172 | (id) | status character varying(30) DEFAULT 'PAID'::character varying | (account_id) REFERENCES public.chart_of_accounts(id) ON DELETE SET NULL (baris 11424); (project_id) REFERENCES public.projects(id) ON DELETE SET NULL (baris 11432); (supplier_id) REFERENCES public.m_suppliers(id) ON DELETE SET NULL (baris 11440) |  |
| `public.financial_incomes` | 2213 | (id) | status character varying(30) DEFAULT 'PAID'::character varying | (account_id) REFERENCES public.chart_of_accounts(id) ON DELETE SET NULL (baris 11448); (customer_id) REFERENCES public.m_customer(id) ON DELETE SET NULL (baris 11456); (project_id) REFERENCES public.projects(id) ON DELETE SET NULL (baris 11464) |  |
| `public.fiscal_config` | 2254 | (id) |  | (credit_account_id) REFERENCES public.chart_of_accounts(id) (baris 11472); (debit_account_id) REFERENCES public.chart_of_accounts(id) (baris 11480) |  |
| `public.general_ledger` | 2294 | (id) |  | (account_id) REFERENCES public.chart_of_accounts(id) (baris 11824); (journal_line_id) REFERENCES public.journal_lines(id) (baris 11832) |  |
| `public.grn_dtl` | 2329 | (id) |  | (grade_id) REFERENCES public.item_grade(id) NOT VALID (baris 11840); (grn_hdr_id) REFERENCES public.grn_hdr(id) ON DELETE CASCADE (baris 11848); (item_id) REFERENCES public.materials(id) (baris 11856); (po_item_id) REFERENCES public.po_items(id) (baris 11864) | CONSTRAINT grn_dtl_qty_received_check CHECK ((qty_received > (0)::numeric)) |
| `public.grn_hdr` | 2367 | (id) | status character varying(20) DEFAULT 'open'::character varying NOT NULL; approval_status text DEFAULT 'PENDING'::text NOT NULL | (currency_id) REFERENCES public.m_currency(id) (baris 11872); (po_id) REFERENCES public.purchase_orders(id) (baris 11880); (supplier_id) REFERENCES public.m_suppliers(id) (baris 11888) | CONSTRAINT grn_hdr_approval_status_check CHECK ((approval_status = ANY (ARRAY['PENDING'::text, 'APPROVED'::text, 'REJECTED'::text]))); CONSTRAINT grn_hdr_approval_status_check1 CHECK ((approval_status = ANY (ARRAY['PENDING'::text, 'APPROVED'::text, 'REJECTED'::text]))); CONSTRAINT grn_hdr_approval_status_check2 CHECK ((approval_status = ANY (ARRAY['PENDING'::text, 'APPROVED'::text, 'REJECTED'::text]))); CONSTRAINT grn_hdr_approval_status_check3 CHECK ((approval_status = ANY (ARRAY['PENDING'::... |
| `public.item_grade` | 2432 | (id) |  |  |  |
| `public.item_group` | 2464 | (id) |  |  |  |
| `public.items` | 2499 | (id) |  | (group_id) REFERENCES public.item_group(id) (baris 11544); (color_id) REFERENCES public.m_color(id) (baris 11552); (um_unit) REFERENCES public.m_unit(id) (baris 11560); (um_packing) REFERENCES public.m_unit(id) (baris 11568) |  |
| `public.journal_entries` | 2565 | (id) | status public.journal_status DEFAULT 'draft'::public.journal_status NOT NULL | (period_id) REFERENCES public.accounting_periods(id) (baris 11896); (posted_by) REFERENCES public.m_user_system(id) (baris 11904) |  |
| `public.journal_entry_lines` | 2603 | (id) |  | (account_id) REFERENCES public.coa_accounts(id) (baris 11912); (project_id) REFERENCES public.projects(id) ON DELETE SET NULL (baris 11920) | CONSTRAINT journal_entry_lines_check CHECK ((NOT ((debit > (0)::numeric) AND (credit > (0)::numeric)))); CONSTRAINT journal_entry_lines_credit_check CHECK ((credit >= (0)::numeric)); CONSTRAINT journal_entry_lines_debit_check CHECK ((debit >= (0)::numeric)) |
| `public.journal_lines` | 2640 | (id) |  | (account_id) REFERENCES public.chart_of_accounts(id) (baris 11928); (journal_id) REFERENCES public.journal_entries(id) ON DELETE CASCADE (baris 11936) | CONSTRAINT chk_debit_credit CHECK (((debit >= (0)::numeric) AND (credit >= (0)::numeric) AND (NOT ((debit > (0)::numeric) AND (credit > (0)::numeric))))) |
| `public.leftover_price_approvals` | 2674 | (id) | status character varying(20) DEFAULT 'PENDING'::character varying | (leftover_id) REFERENCES public.material_leftovers(id) ON DELETE CASCADE (baris 11944) | CONSTRAINT leftover_price_approvals_status_check CHECK (((status)::text = ANY ((ARRAY['PENDING'::character varying, 'APPROVED'::character varying, 'REJECTED'::character varying])::text[]))); CONSTRAINT leftover_price_approvals_transaction_type_check CHECK (((transaction_type)::text = ANY ((ARRAY['BUY_FROM_SUBCON'::character varying, 'SELL_TO_CLIENT'::character varying])::text[]))) |
| `public.leftover_transactions` | 2713 | (id) |  | (leftover_id) REFERENCES public.material_leftovers(id) ON DELETE CASCADE (baris 11952) | CONSTRAINT leftover_transactions_transaction_type_check CHECK (((transaction_type)::text = ANY ((ARRAY['RETURN_TO_WAREHOUSE'::character varying, 'PURCHASE'::character varying, 'SALE'::character varying])::text[]))) |
| `public.m_address` | 2750 | (id) |  | (npwp_id) REFERENCES public.customer_npwp(id) (baris 11576); (agent_id) REFERENCES public.m_agent(id) (baris 11584); (contact_person_id) REFERENCES public.m_contact_person(id) (baris 11592); (country_id) REFERENCES public.m_country(id) (baris 11600); (village_id) REFERENCES public.m_village(id) (baris 11608); (supplier_id) REFERENCES public.m_suppliers(id) NOT VALID (baris 11960) |  |
| `public.m_agent` | 2791 | (id) |  |  |  |
| `public.m_city` | 2823 | (id) |  |  |  |
| `public.m_color` | 2855 | (id) |  |  |  |
| `public.m_contact_no` | 2887 | (id) |  | (agent_id) REFERENCES public.m_agent(id) (baris 11616); (contact_person_id) REFERENCES public.m_contact_person(id) (baris 11624); (supplier_id) REFERENCES public.m_suppliers(id) NOT VALID (baris 11968) |  |
| `public.m_contact_person` | 2927 | (id) |  | (agent_id) REFERENCES public.m_agent(id) (baris 11632); (supplier_id) REFERENCES public.m_suppliers(id) NOT VALID (baris 11976) |  |
| `public.m_country` | 2960 | (id) |  | (region_id) REFERENCES public.m_region(id) (baris 11640) |  |
| `public.m_currency` | 2991 | (id) |  |  |  |
| `public.m_customer` | 3021 | (id) |  |  |  |
| `public.m_department` | 3053 | (id) |  | (location_id) REFERENCES public.m_location(id) (baris 11664) |  |
| `public.m_department_executive` | 3068 | (id) |  | (department_id) REFERENCES public.m_department(id) (baris 11648); (employee_id) REFERENCES public.m_employee(id) (baris 11656) |  |
| `public.m_district` | 3120 | (id) |  | (city_id) REFERENCES public.m_city(id) (baris 11672) |  |
| `public.m_employee` | 3151 | (id) | martial_status character varying(2) |  |  |
| `public.m_employee_status` | 3202 | (id) |  |  |  |
| `public.m_form_group` | 3232 | (id) |  |  |  |
| `public.m_form_links` | 3264 | (id) |  | (form_id) REFERENCES public.m_form_name(id) (baris 11680); (link_form_id) REFERENCES public.m_form_name(id) (baris 11688) |  |
| `public.m_form_name` | 3294 | (id) |  | (group_id) REFERENCES public.m_form_group(id) (baris 11696) |  |
| `public.m_location` | 3332 | (id) |  |  |  |
| `public.m_region` | 3396 | (id) |  |  |  |
| `public.m_role` | 3426 | (id) |  |  |  |
| `public.m_role_access_menu` | 3441 | (id) |  | (form_id) REFERENCES public.m_form_name(id) ON DELETE CASCADE (baris 11984); (role_id) REFERENCES public.m_role(id) ON DELETE CASCADE (baris 11992) |  |
| `public.m_suppliers` | 3491 | (id) |  |  |  |
| `public.m_unit` | 3527 | (id) |  |  |  |
| `public.m_user_access_menu` | 3559 | (id) |  | (form_id) REFERENCES public.m_form_name(id) (baris 11704); (user_id) REFERENCES public.m_user_system(id) (baris 11712) |  |
| `public.m_user_login_status` | 3590 | (id) | login_status boolean | (user_id) REFERENCES public.m_user_system(id) (baris 11720) |  |
| `public.m_user_system` | 3623 | (id) |  | (employee_id) REFERENCES public.m_employee(id) (baris 11728); (role_id) REFERENCES public.m_role(id) ON DELETE SET NULL (baris 12000) |  |
| `public.m_village` | 3656 | (id) |  | (district_id) REFERENCES public.m_district(id) (baris 11736) |  |
| `public.material_issue_allocations` | 3724 | (id) |  | (out_item_id) REFERENCES public.material_out_items(id) ON DELETE CASCADE (baris 12008) | CONSTRAINT material_issue_allocations_qty_check CHECK ((qty > (0)::numeric)) |
| `public.material_leftover_header` | 3760 | (id) | status character varying(20) DEFAULT 'posted'::character varying NOT NULL | (project_id) REFERENCES public.projects(id) (baris 12016); (warehouse_id) REFERENCES public.warehouses(id) (baris 12024) |  |
| `public.material_leftover_items` | 3798 | (id) |  | (header_id) REFERENCES public.material_leftover_header(id) ON DELETE CASCADE (baris 12032); (material_id) REFERENCES public.materials(id) (baris 12040) | CONSTRAINT material_leftover_items_qty_check CHECK ((qty > (0)::numeric)) |
| `public.material_leftovers` | 3832 | (id) | status character varying(20) DEFAULT 'PENDING'::character varying | (material_id) REFERENCES public.materials(id) ON DELETE RESTRICT (baris 12048); (project_id) REFERENCES public.projects(id) ON DELETE CASCADE (baris 12056); (spk_id) REFERENCES public.spk(id) ON DELETE SET NULL (baris 12064) | CONSTRAINT material_leftovers_current_owner_type_check CHECK (((current_owner_type)::text = ANY ((ARRAY['COMPANY'::character varying, 'SUBCON'::character varying, 'CLIENT'::character varying])::text[]))); CONSTRAINT material_leftovers_source_owner_type_check CHECK (((source_owner_type)::text = ANY ((ARRAY['COMPANY'::character varying, 'SUBCON'::character varying])::text[]))); CONSTRAINT material_leftovers_status_check CHECK (((status)::text = ANY ((ARRAY['PENDING'::character varying, 'APPROVE... |
| `public.material_out_header` | 3875 | (id) | status character varying(20) DEFAULT 'posted'::character varying NOT NULL | (project_id) REFERENCES public.projects(id) ON DELETE RESTRICT (baris 12072); (spk_id) REFERENCES public.spk(id) (baris 12080); (spk_id) REFERENCES public.spk(id) (baris 12088); (warehouse_id) REFERENCES public.warehouses(id) ON DELETE RESTRICT (baris 12096) | CONSTRAINT chk_material_out_status CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'prepared'::character varying, 'posted'::character varying, 'reversed'::character varying, 'cancelled'::character varying])::text[]))) |
| `public.material_out_items` | 3923 | (id) |  | (bin_location_id) REFERENCES public.bin_locations(id) (baris 12104); (material_id) REFERENCES public.materials(id) ON DELETE RESTRICT (baris 12112); (material_out_id) REFERENCES public.material_out_header(id) ON DELETE CASCADE (baris 12120) | CONSTRAINT material_out_items_qty_out_check CHECK ((qty_out > (0)::numeric)) |
| `public.material_receipt_header` | 3962 | (id) | status character varying(20) DEFAULT 'posted'::character varying NOT NULL | (po_id) REFERENCES public.purchase_orders(id) ON DELETE SET NULL (baris 12128); (project_id) REFERENCES public.projects(id) (baris 12136); (received_by) REFERENCES public.pics(id) ON DELETE SET NULL (baris 12144); (reversed_by) REFERENCES public.pics(id) ON DELETE SET NULL (baris 12152); (warehouse_id) REFERENCES public.warehouses(id) ON DELETE RESTRICT (baris 12160) | CONSTRAINT material_receipt_header_status_check CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'posted'::character varying, 'reversed'::character varying])::text[]))) |
| `public.material_receipt_items` | 4003 | (id) |  | (bin_location_id) REFERENCES public.bin_locations(id) (baris 12168); (material_id) REFERENCES public.materials(id) (baris 12176); (receipt_id) REFERENCES public.material_receipt_header(id) ON DELETE CASCADE (baris 12184) | CONSTRAINT material_receipt_items_qty_in_check CHECK ((qty_in > (0)::numeric)) |
| `public.materials` | 4039 | (id) |  |  |  |
| `public.password_change_log` | 4084 | (id) |  | (user_id) REFERENCES public.m_user_system(id) ON DELETE CASCADE (baris 11744) |  |
| `public.pics` | 4123 | (id) |  |  |  |
| `public.po_items` | 4156 | (id) |  | (budget_item_id) REFERENCES public.budget_items(id) ON DELETE SET NULL (baris 12192); (currency_id) REFERENCES public.m_currency(id) (baris 12200); (currency_id) REFERENCES public.m_currency(id) (baris 12208); (currency_id) REFERENCES public.m_currency(id) (baris 12216); (currency_id) REFERENCES public.m_currency(id) (baris 12224); (material_id) REFERENCES public.materials(id) ON DELETE SET NULL (baris 12232); (po_id) REFERENCES public.purchase_orders(id) ON DELETE CASCADE (baris 12240) |  |
| `public.project_invoices` | 4195 | (id) | release_status text DEFAULT 'draft'::text NOT NULL | (project_id) REFERENCES public.projects(id) (baris 12248); (task_id) REFERENCES public.project_tasks(id) ON DELETE SET NULL (baris 12256) | CONSTRAINT project_invoices_amount_check CHECK ((amount > (0)::numeric)) |
| `public.project_payment_items` | 4249 | (id) |  | (invoice_id) REFERENCES public.project_invoices(id) (baris 12264); (payment_id) REFERENCES public.project_payments(id) (baris 12272) | CONSTRAINT project_payment_items_amount_paid_check CHECK ((amount_paid > (0)::numeric)) |
| `public.project_payments` | 4282 | (id) |  | (account_id) REFERENCES public.chart_of_accounts(id) (baris 12280); (client_id) REFERENCES public.clients(id) (baris 12288); (currency_id) REFERENCES public.m_currency(id) (baris 12296); (currency_id) REFERENCES public.m_currency(id) (baris 12304) |  |
| `public.project_progress_log` | 4330 | (id) | status character varying(20) DEFAULT 'Diajukan'::character varying NOT NULL | (project_id) REFERENCES public.projects(id) ON DELETE CASCADE (baris 12312) | CONSTRAINT project_progress_log_percent_claimed_check CHECK (((percent_claimed >= 0) AND (percent_claimed <= 100))); CONSTRAINT project_progress_log_status_check CHECK (((status)::text = ANY ((ARRAY['Diajukan'::character varying, 'Diverifikasi'::character varying, 'Ditolak'::character varying, 'Dibatalkan'::character varying])::text[]))) |
| `public.project_tasks` | 4375 | (id) | status character varying(50) DEFAULT 'Belum Mulai'::character varying | (project_id) REFERENCES public.projects(id) ON DELETE CASCADE (baris 12320) |  |
| `public.project_wip_release` | 4410 | (id) |  | (project_id) REFERENCES public.projects(id) (baris 12328) | CONSTRAINT project_wip_release_mode_check CHECK (((mode)::text = ANY ((ARRAY['progress'::character varying, 'complete'::character varying])::text[]))) |
| `public.projects` | 4450 | (id) | status character varying(20) DEFAULT 'Berjalan'::character varying | (budget_currency_id) REFERENCES public.m_currency(id) (baris 12336); (client_id) REFERENCES public.clients(id) ON DELETE SET NULL (baris 12344); (location_id) REFERENCES public.m_location(id) (baris 12352); (pic_id) REFERENCES public.m_employee(id) ON DELETE SET NULL (baris 12360) | CONSTRAINT projects_budget_exch_rate_chk CHECK ((budget_exch_rate > (0)::numeric)); CONSTRAINT projects_progress_check CHECK (((progress >= 0) AND (progress <= 100))); CONSTRAINT projects_status_check CHECK (((status)::text = ANY ((ARRAY['Belum Mulai'::character varying, 'Berjalan'::character varying, 'Tertunda'::character varying, 'Selesai'::character varying])::text[]))) |
| `public.purchase_invoice_dtl` | 4504 | (id) |  | (grn_hdr_id) REFERENCES public.grn_hdr(id) (baris 12368); (invoice_hdr_id) REFERENCES public.purchase_invoice_hdr(id) (baris 12376) | CONSTRAINT purchase_invoice_dtl_matched_amount_check CHECK ((matched_amount > (0)::numeric)) |
| `public.purchase_invoice_hdr` | 4537 | (id) | status character varying(20) DEFAULT 'posted'::character varying NOT NULL | (currency_id) REFERENCES public.m_currency(id) (baris 12384); (currency_id) REFERENCES public.m_currency(id) (baris 12392); (supplier_id) REFERENCES public.m_suppliers(id) (baris 12400) | CONSTRAINT purchase_invoice_hdr_status_check CHECK (((status)::text = ANY (ARRAY['posted'::text, 'reversed'::text]))) NOT VALID |
| `public.purchase_orders` | 4587 | (id) | status character varying(20) DEFAULT 'Draft'::character varying NOT NULL | (budget_currency_id) REFERENCES public.m_currency(id) (baris 12408); (currency_id) REFERENCES public.m_currency(id) ON DELETE SET NULL (baris 12416); (project_id) REFERENCES public.projects(id) ON DELETE CASCADE (baris 12424); (supplier_id) REFERENCES public.m_suppliers(id) ON DELETE SET NULL (baris 12432) | CONSTRAINT chk_po_ppn_mode CHECK (((ppn_mode)::text = ANY ((ARRAY['NONE'::character varying, 'EXCL'::character varying, 'INCL'::character varying])::text[]))); CONSTRAINT chk_po_ppn_rate CHECK (((ppn_rate >= (0)::numeric) AND (ppn_rate <= (100)::numeric))); CONSTRAINT purchase_orders_budget_exch_rate_chk CHECK ((budget_exch_rate > (0)::numeric)); CONSTRAINT purchase_orders_status_check CHECK (((status)::text = ANY ((ARRAY['Draft'::character varying, 'Diajukan'::character varying, 'Disetujui':... |
| `public.purchase_return_dtl` | 4635 | (id) |  | (grn_dtl_id) REFERENCES public.grn_dtl(id) (baris 12440); (return_hdr_id) REFERENCES public.purchase_return_hdr(id) ON DELETE CASCADE (baris 12448); (wh_receiving_dtl_id) REFERENCES public.wh_receiving_dtl(id) (baris 12456) | CONSTRAINT purchase_return_dtl_qty_returned_check CHECK ((qty_returned > (0)::numeric)) |
| `public.purchase_return_hdr` | 4672 | (id) | status character varying(20) DEFAULT 'posted'::character varying NOT NULL | (grn_hdr_id) REFERENCES public.grn_hdr(id) (baris 12464); (warehouse_id) REFERENCES public.warehouses(id) (baris 12472); (wh_receiving_hdr_id) REFERENCES public.wh_receiving_hdr(id) (baris 12480) | CONSTRAINT purchase_return_hdr_status_check CHECK (((status)::text = ANY ((ARRAY['posted'::character varying, 'cancelled'::character varying])::text[]))) |
| `public.spk` | 4713 | (id) | status character varying(20) DEFAULT 'Draft'::character varying NOT NULL | (execution_subcontractor_id) REFERENCES public.subcontractors(id) ON DELETE RESTRICT (baris 11760); (parent_spk_id) REFERENCES public.spk(id) ON DELETE RESTRICT (baris 11776); (parent_spk_id) REFERENCES public.spk(id) ON DELETE SET NULL (baris 12664); (parent_spk_id) REFERENCES public.spk(id) ON DELETE SET NULL (baris 12672); (project_id) REFERENCES public.projects(id) (baris 12680); (subcontractor_id) REFERENCES public.subcontractors(id) ON DELETE SET NULL (baris 12688); (subcontractor_id) R... | CONSTRAINT ck_spk_execution_party CHECK (((((spk_type)::text = 'INTERNAL'::text) AND (execution_subcontractor_id IS NULL)) OR (((spk_type)::text = 'SUBCON'::text) AND (execution_subcontractor_id IS NOT NULL)))); CONSTRAINT ck_spk_type CHECK (((spk_type)::text = ANY ((ARRAY['INTERNAL'::character varying, 'SUBCON'::character varying])::text[]))); CONSTRAINT ck_spk_work_dates CHECK (((work_end_date IS NULL) OR (work_start_date IS NULL) OR (work_end_date >= work_start_date))); CONSTRAINT spk_spk_... |
| `public.spk_items` | 4775 | (id) |  | (material_id) REFERENCES public.materials(id) (baris 12488); (spk_id) REFERENCES public.spk(id) ON DELETE CASCADE (baris 12496); (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE SET NULL (baris 12504); (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE SET NULL (baris 12512) | CONSTRAINT spk_items_qty_check CHECK ((qty > (0)::numeric)) |
| `public.spk_material_leftover_lots` | 4810 | (id) | status character varying(15) DEFAULT 'AVAILABLE'::character varying NOT NULL | (parent_lot_id) REFERENCES public.spk_material_leftover_lots(id) ON DELETE RESTRICT (baris 11768); (current_subcontractor_id) REFERENCES public.subcontractors(id) ON DELETE RESTRICT (baris 12520); (material_id) REFERENCES public.materials(id) ON DELETE RESTRICT (baris 12528); (project_id) REFERENCES public.projects(id) ON DELETE RESTRICT (baris 12536); (source_subcontractor_id) REFERENCES public.subcontractors(id) ON DELETE RESTRICT (baris 12544); (spk_id) REFERENCES public.spk(id) ON DELETE ... | CONSTRAINT ck_leftover_current_owner CHECK (((((current_owner_type)::text = 'SUBCON'::text) AND (current_subcontractor_id IS NOT NULL)) OR (((current_owner_type)::text = ANY ((ARRAY['COMPANY'::character varying, 'CLIENT'::character varying])::text[])) AND (current_subcontractor_id IS NULL)))); CONSTRAINT ck_leftover_qty CHECK ((qty_available <= qty_origin)); CONSTRAINT ck_leftover_source_owner CHECK (((((source_owner_type)::text = 'COMPANY'::text) AND (source_subcontractor_id IS NULL)) OR (((... |
| `public.spk_material_leftover_transactions` | 4873 | (id) | status character varying(15) DEFAULT 'DRAFT'::character varying NOT NULL | (buyer_subcontractor_id) REFERENCES public.subcontractors(id) ON DELETE RESTRICT (baris 12576); (inventory_doc_id) REFERENCES public.material_leftover_header(id) ON DELETE RESTRICT (baris 12584); (inventory_out_doc_id) REFERENCES public.material_out_header(id) ON DELETE RESTRICT (baris 12592); (leftover_lot_id) REFERENCES public.spk_material_leftover_lots(id) ON DELETE RESTRICT (baris 12600); (seller_subcontractor_id) REFERENCES public.subcontractors(id) ON DELETE RESTRICT (baris 12608) | CONSTRAINT ck_leftover_buyer_party CHECK (((((buyer_type)::text = 'SUBCON'::text) AND (buyer_subcontractor_id IS NOT NULL)) OR (((buyer_type)::text <> 'SUBCON'::text) AND (buyer_subcontractor_id IS NULL)))); CONSTRAINT ck_leftover_seller_party CHECK (((((seller_type)::text = 'SUBCON'::text) AND (seller_subcontractor_id IS NOT NULL)) OR (((seller_type)::text <> 'SUBCON'::text) AND (seller_subcontractor_id IS NULL)))); CONSTRAINT spk_material_leftover_transactions_buyer_type_check CHECK (((buye... |
| `public.spk_material_supply` | 4942 | (id) |  | (material_id) REFERENCES public.materials(id) ON DELETE RESTRICT (baris 12616); (spk_id) REFERENCES public.spk(id) ON DELETE RESTRICT (baris 12624); (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE SET NULL (baris 12632); (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE SET NULL (baris 12640); (subcontractor_id) REFERENCES public.subcontractors(id) ON DELETE RESTRICT (baris 12648); (work_item_id) REFERENCES public.spk_work_items(id) ON DELETE RESTRICT (baris 12656) | CONSTRAINT ck_spk_supply_accepted CHECK ((qty_accepted <= qty_received)); CONSTRAINT ck_spk_supply_owner CHECK (((((supply_source)::text = 'COMPANY'::text) AND ((owner_type)::text = 'COMPANY'::text) AND (subcontractor_id IS NULL)) OR (((supply_source)::text = 'SUBCON'::text) AND ((owner_type)::text = 'SUBCON'::text) AND (subcontractor_id IS NOT NULL)))); CONSTRAINT spk_material_supply_owner_type_check CHECK (((owner_type)::text = ANY ((ARRAY['COMPANY'::character varying, 'SUBCON'::character v... |
| `public.spk_task_expenses` | 4992 | (id) |  | (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE CASCADE (baris 12704); (task_expense_id) REFERENCES public.task_expenses(id) ON DELETE RESTRICT (baris 12712) | CONSTRAINT spk_task_expenses_amount_check CHECK ((amount > (0)::numeric)) |
| `public.spk_task_materials` | 5032 | (id) |  | (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE CASCADE (baris 12720); (task_material_id) REFERENCES public.task_materials(id) ON DELETE RESTRICT (baris 12728) | CONSTRAINT spk_task_materials_qty_check CHECK ((qty > (0)::numeric)) |
| `public.spk_tasks` | 5072 | (id) |  | (spk_id) REFERENCES public.spk(id) ON DELETE CASCADE (baris 12736); (task_id) REFERENCES public.project_tasks(id) ON DELETE RESTRICT (baris 12744) |  |
| `public.spk_work_items` | 5103 | (id) | status character varying(15) DEFAULT 'ACTIVE'::character varying NOT NULL | (spk_task_id) REFERENCES public.spk_tasks(id) ON DELETE RESTRICT (baris 11784); (budget_item_id) REFERENCES public.budget_items(id) ON DELETE RESTRICT (baris 12752); (project_task_id) REFERENCES public.project_tasks(id) ON DELETE RESTRICT (baris 12760); (spk_id) REFERENCES public.spk(id) ON DELETE RESTRICT (baris 12768) | CONSTRAINT spk_work_items_contract_qty_check CHECK ((contract_qty > (0)::numeric)); CONSTRAINT spk_work_items_line_amount_check CHECK ((line_amount >= (0)::numeric)); CONSTRAINT spk_work_items_material_supply_check CHECK (((material_supply)::text = ANY ((ARRAY['COMPANY'::character varying, 'SUBCON'::character varying, 'MIXED'::character varying])::text[]))); CONSTRAINT spk_work_items_status_check CHECK (((status)::text = ANY ((ARRAY['ACTIVE'::character varying, 'COMPLETED'::character varying,... |
| `public.stock_movements` | 5160 | (id) |  | (grade_id) REFERENCES public.item_grade(id) NOT VALID (baris 12776); (item_id) REFERENCES public.materials(id) (baris 12784); (warehouse_id) REFERENCES public.warehouses(id) (baris 12792) | CONSTRAINT stock_movements_movement_type_check CHECK (((movement_type)::text = ANY ((ARRAY['IN'::character varying, 'OUT'::character varying])::text[]))); CONSTRAINT stock_movements_qty_check CHECK ((qty > (0)::numeric)) |
| `public.stock_opname_dtl` | 5203 | (id) |  | (material_id) REFERENCES public.materials(id) (baris 12800); (opname_id) REFERENCES public.stock_opname_hdr(id) (baris 12808) |  |
| `public.stock_opname_hdr` | 5240 | (id) | status character varying(20) DEFAULT 'Draft'::character varying NOT NULL | (warehouse_id) REFERENCES public.warehouses(id) (baris 12816) | CONSTRAINT chk_so_status CHECK (((status)::text = ANY ((ARRAY['Draft'::character varying, 'Diajukan'::character varying, 'Disetujui'::character varying, 'Dibatalkan'::character varying])::text[]))) |
| `public.stock_transfer_dtl` | 5286 | (id) |  | (item_id) REFERENCES public.materials(id) (baris 12824); (transfer_hdr_id) REFERENCES public.stock_transfer_hdr(id) ON DELETE CASCADE (baris 12832) | CONSTRAINT stock_transfer_dtl_qty_check CHECK ((qty > (0)::numeric)) |
| `public.stock_transfer_hdr` | 5320 | (id) | status character varying(20) DEFAULT 'posted'::character varying NOT NULL | (from_warehouse_id) REFERENCES public.warehouses(id) (baris 12840); (to_warehouse_id) REFERENCES public.warehouses(id) (baris 12848) | CONSTRAINT chk_stock_transfer_wh CHECK ((from_warehouse_id <> to_warehouse_id)) |
| `public.subcon_contract_tasks` | 5359 | (id) |  | (work_item_id) REFERENCES public.spk_work_items(id) ON DELETE RESTRICT (baris 11800); (contract_id) REFERENCES public.subcon_contracts(id) (baris 12856) |  |
| `public.subcon_contracts` | 5393 | (id) | status character varying(20) DEFAULT 'Draft'::character varying NOT NULL | (spk_id) REFERENCES public.spk(id) ON DELETE RESTRICT (baris 11792); (budget_item_id) REFERENCES public.budget_items(id) (baris 12864); (project_id) REFERENCES public.projects(id) (baris 12872); (subcontractor_id) REFERENCES public.subcontractors(id) (baris 12880) | CONSTRAINT chk_sc_status CHECK (((status)::text = ANY ((ARRAY['Draft'::character varying, 'Diajukan'::character varying, 'Disetujui'::character varying, 'Selesai'::character varying, 'Dibatalkan'::character varying])::text[]))); CONSTRAINT chk_sc_value CHECK ((contract_value > (0)::numeric)); CONSTRAINT ck_subcon_material_supply_default CHECK (((material_supply_default)::text = ANY ((ARRAY['COMPANY'::character varying, 'SUBCON'::character varying, 'MIXED'::character varying])::text[]))) |
| `public.subcon_inspection_items` | 5452 | (id) |  | (inspection_id) REFERENCES public.subcon_inspections(id) ON DELETE RESTRICT (baris 12888); (progress_qty_item_id) REFERENCES public.subcon_progress_qty_items(id) ON DELETE RESTRICT (baris 12896) | CONSTRAINT ck_inspection_qty_sum CHECK ((((qty_passed + qty_rejected) + qty_rework) <= qty_inspected)); CONSTRAINT subcon_inspection_items_qty_inspected_check CHECK ((qty_inspected >= (0)::numeric)); CONSTRAINT subcon_inspection_items_qty_passed_check CHECK ((qty_passed >= (0)::numeric)); CONSTRAINT subcon_inspection_items_qty_rejected_check CHECK ((qty_rejected >= (0)::numeric)); CONSTRAINT subcon_inspection_items_qty_rework_check CHECK ((qty_rework >= (0)::numeric)); CONSTRAINT subcon_inspe... |
| `public.subcon_inspections` | 5497 | (id) | status character varying(15) DEFAULT 'DRAFT'::character varying NOT NULL | (progress_id) REFERENCES public.subcon_progress(id) ON DELETE RESTRICT (baris 12904) | CONSTRAINT subcon_inspections_status_check CHECK (((status)::text = ANY ((ARRAY['DRAFT'::character varying, 'APPROVED'::character varying, 'REJECTED'::character varying, 'CANCELLED'::character varying])::text[]))) |
| `public.subcon_invoice_payments` | 5547 | (id) | status character varying(20) DEFAULT 'Posted'::character varying NOT NULL | (account_id) REFERENCES public.chart_of_accounts(id) (baris 12912); (cancelled_by) REFERENCES public.m_user_system(id) (baris 12920); (contract_id) REFERENCES public.subcon_contracts(id) ON DELETE CASCADE (baris 12928); (created_by) REFERENCES public.m_user_system(id) (baris 12936); (invoice_id) REFERENCES public.subcon_invoices(id) ON DELETE CASCADE (baris 12944) | CONSTRAINT chk_subcon_inv_pay_amount CHECK ((amount > (0)::numeric)); CONSTRAINT chk_subcon_inv_pay_status CHECK (((status)::text = ANY ((ARRAY['Posted'::character varying, 'Dibatalkan'::character varying])::text[]))) |
| `public.subcon_invoices` | 5599 | (id) | status character varying(20) DEFAULT 'Draft'::character varying NOT NULL | (certificate_id) REFERENCES public.subcon_payment_certificates(id) ON DELETE RESTRICT (baris 11808); (approved_by) REFERENCES public.m_user_system(id) (baris 12952); (cancelled_by) REFERENCES public.m_user_system(id) (baris 12960); (contract_id) REFERENCES public.subcon_contracts(id) ON DELETE CASCADE (baris 12968); (created_by) REFERENCES public.m_user_system(id) (baris 12976); (progress_id) REFERENCES public.subcon_progress(id) (baris 12984) | CONSTRAINT chk_subcon_inv_amount CHECK (((total_amount >= (0)::numeric) AND (paid_amount >= (0)::numeric))); CONSTRAINT chk_subcon_inv_status CHECK (((status)::text = ANY ((ARRAY['Draft'::character varying, 'Diajukan'::character varying, 'Disetujui'::character varying, 'Dibatalkan'::character varying])::text[]))) |
| `public.subcon_payment_certificate_items` | 5656 | (id) |  | (certificate_id) REFERENCES public.subcon_payment_certificates(id) ON DELETE RESTRICT (baris 12992); (inspection_item_id) REFERENCES public.subcon_inspection_items(id) ON DELETE RESTRICT (baris 13000); (work_item_id) REFERENCES public.spk_work_items(id) ON DELETE RESTRICT (baris 13008) | CONSTRAINT subcon_payment_certificate_items_amount_certified_check CHECK ((amount_certified >= (0)::numeric)); CONSTRAINT subcon_payment_certificate_items_qty_certified_check CHECK ((qty_certified > (0)::numeric)); CONSTRAINT subcon_payment_certificate_items_unit_price_snapshot_check CHECK ((unit_price_snapshot >= (0)::numeric)) |
| `public.subcon_payment_certificates` | 5694 | (id) | status character varying(15) DEFAULT 'DRAFT'::character varying NOT NULL | (contract_id) REFERENCES public.subcon_contracts(id) ON DELETE RESTRICT (baris 13016); (inspection_id) REFERENCES public.subcon_inspections(id) ON DELETE RESTRICT (baris 13024); (progress_id) REFERENCES public.subcon_progress(id) ON DELETE RESTRICT (baris 13032) | CONSTRAINT chk_subcon_cert_net_payable CHECK ((net_payable = (((((gross_amount - ppn_amount) - pph_amount) - retention_amount) - dp_recovery) - other_deduction))); CONSTRAINT subcon_payment_certificates_dp_recovery_check CHECK ((dp_recovery >= (0)::numeric)); CONSTRAINT subcon_payment_certificates_gross_amount_check CHECK ((gross_amount >= (0)::numeric)); CONSTRAINT subcon_payment_certificates_net_payable_check CHECK ((net_payable >= (0)::numeric)); CONSTRAINT subcon_payment_certificates_othe... |
| `public.subcon_payments` | 5759 | (id) | status character varying(12) DEFAULT 'Posted'::character varying NOT NULL | (account_id) REFERENCES public.chart_of_accounts(id) (baris 13040); (contract_id) REFERENCES public.subcon_contracts(id) (baris 13048); (progress_id) REFERENCES public.subcon_progress(id) (baris 13056) | CONSTRAINT chk_spy_amount CHECK ((amount > (0)::numeric)); CONSTRAINT chk_spy_status CHECK (((status)::text = ANY ((ARRAY['Posted'::character varying, 'Dibatalkan'::character varying])::text[]))); CONSTRAINT chk_spy_type CHECK (((pay_type)::text = ANY ((ARRAY['DP'::character varying, 'PROGRESS'::character varying, 'RETENSI'::character varying])::text[]))) |
| `public.subcon_progress` | 5805 | (id) | status character varying(20) DEFAULT 'Draft'::character varying NOT NULL | (contract_id) REFERENCES public.subcon_contracts(id) (baris 13064) | CONSTRAINT chk_sp_status CHECK (((status)::text = ANY ((ARRAY['Draft'::character varying, 'Disetujui'::character varying, 'Dibatalkan'::character varying])::text[]))) |
| `public.subcon_progress_dtl` | 5836 | (id) |  | (contract_task_id) REFERENCES public.subcon_contract_tasks(id) (baris 13072); (progress_id) REFERENCES public.subcon_progress(id) (baris 13080) |  |
| `public.subcon_progress_qty_items` | 5888 | (id) |  | (contract_task_id) REFERENCES public.subcon_contract_tasks(id) ON DELETE RESTRICT (baris 13088); (progress_id) REFERENCES public.subcon_progress(id) ON DELETE RESTRICT (baris 13096); (work_item_id) REFERENCES public.spk_work_items(id) ON DELETE RESTRICT (baris 13104) | CONSTRAINT subcon_progress_qty_items_amount_claimed_check CHECK ((amount_claimed >= (0)::numeric)); CONSTRAINT subcon_progress_qty_items_qty_claimed_check CHECK ((qty_claimed > (0)::numeric)); CONSTRAINT subcon_progress_qty_items_unit_price_snapshot_check CHECK ((unit_price_snapshot >= (0)::numeric)) |
| `public.subcontractors` | 5934 | (id) |  |  |  |
| `public.supplier_payment_items` | 5975 | (id) |  | (invoice_id) REFERENCES public.purchase_invoice_hdr(id) ON DELETE RESTRICT (baris 11752); (invoice_id) REFERENCES public.purchase_invoice_hdr(id) (baris 13112); (supplier_payment_id) REFERENCES public.supplier_payments(id) ON DELETE CASCADE (baris 13120) | CONSTRAINT supplier_payment_items_amount_paid_check CHECK ((amount_paid > (0)::numeric)) |
| `public.supplier_payments` | 6007 | (id) |  | (account_id) REFERENCES public.chart_of_accounts(id) (baris 13128); (currency_id) REFERENCES public.m_currency(id) (baris 13136); (currency_id) REFERENCES public.m_currency(id) (baris 13144); (supplier_id) REFERENCES public.m_suppliers(id) (baris 13152) |  |
| `public.supplier_return_dtl` | 6054 | (id) |  | (material_id) REFERENCES public.materials(id) (baris 13160); (return_hdr_id) REFERENCES public.supplier_return_hdr(id) ON DELETE CASCADE (baris 13168) | CONSTRAINT supplier_return_dtl_qty_claim_check CHECK ((qty_claim > (0)::numeric)) |
| `public.supplier_return_hdr` | 6090 | (id) | status character varying(20) DEFAULT 'Diajukan'::character varying NOT NULL | (material_out_id) REFERENCES public.material_out_header(id) (baris 13176); (po_id) REFERENCES public.purchase_orders(id) (baris 13184); (project_id) REFERENCES public.projects(id) (baris 13192); (supplier_id) REFERENCES public.m_suppliers(id) (baris 13200); (warehouse_id) REFERENCES public.warehouses(id) (baris 13208); (wh_receiving_hdr_id) REFERENCES public.wh_receiving_hdr(id) (baris 13216) | CONSTRAINT chk_supplier_return_status CHECK (((status)::text = ANY ((ARRAY['Diajukan'::character varying, 'Diperintahkan'::character varying, 'Disiapkan'::character varying, 'Dikirim'::character varying, 'Diganti'::character varying, 'Kredit'::character varying, 'Dibatalkan'::character varying])::text[]))) |
| `public.task_expenses` | 6174 | (id) |  | (budget_item_id) REFERENCES public.budget_items(id) ON DELETE RESTRICT (baris 13224); (task_id) REFERENCES public.project_tasks(id) ON DELETE RESTRICT (baris 13232) | CONSTRAINT task_expenses_amount_budget_check CHECK ((amount_budget > (0)::numeric)) |
| `public.task_materials` | 6215 | (id) |  | (budget_item_id) REFERENCES public.budget_items(id) ON DELETE RESTRICT (baris 13240); (task_id) REFERENCES public.project_tasks(id) ON DELETE RESTRICT (baris 13248) | CONSTRAINT task_materials_qty_budget_check CHECK ((qty_budget > (0)::numeric)) |
| `public.tax_exchange_rate_dtl` | 6257 | (id) |  | (currency_id) REFERENCES public.m_currency(id) ON DELETE SET NULL (baris 13256); (hdr_id) REFERENCES public.tax_exchange_rate_hdr(id) ON DELETE CASCADE (baris 13264) | CONSTRAINT chk_unit_multiplier CHECK ((unit_multiplier > (0)::numeric)) |
| `public.tax_exchange_rate_hdr` | 6296 | (id) |  |  | CONSTRAINT chk_tax_rate_period CHECK ((end_date >= start_date)) |
| `public.warehouses` | 7310 | (id) |  | (location_id) REFERENCES public.m_location(id) ON DELETE SET NULL (baris 13272); (project_id) REFERENCES public.projects(id) ON DELETE SET NULL (baris 13280) |  |
| `public.wh_receiving_dtl` | 6856 | (id) |  | (bin_location_id) REFERENCES public.bin_locations(id) (baris 13288); (currency_id) REFERENCES public.m_currency(id) (baris 13296); (grade_id) REFERENCES public.item_grade(id) NOT VALID (baris 13304); (grn_dtl_id) REFERENCES public.grn_dtl(id) (baris 13312); (item_id) REFERENCES public.materials(id) (baris 13320); (wh_receiving_hdr_id) REFERENCES public.wh_receiving_hdr(id) ON DELETE CASCADE (baris 13328) | CONSTRAINT wh_receiving_dtl_qty_received_check CHECK ((qty_received > (0)::numeric)) |
| `public.wh_receiving_hdr` | 6879 | (id) | status character varying(20) DEFAULT 'posted'::character varying NOT NULL | (grn_hdr_id) REFERENCES public.grn_hdr(id) (baris 13336); (warehouse_id) REFERENCES public.warehouses(id) (baris 13344) | CONSTRAINT wh_receiving_hdr_status_check CHECK (((status)::text = ANY ((ARRAY['posted'::character varying, 'reversed'::character varying])::text[]))) |
| `public.year_closing` | 7485 | (id) |  | (journal_id) REFERENCES public.journal_entries(id) ON DELETE SET NULL (baris 11816) |  |
| `public.zz_deprecated_m_projects` | 3363 | (id) |  |  |  |
| `public.zz_deprecated_m_warehouse` | 3688 | (id) |  |  |  |
| `public.zz_deprecated_suppliers` | 6140 | (id) |  |  |  |

## View

| View | Jenis | Baris dump |
|---|---|---|
| `public.v_ap_aging` | view | 6332 |
| `public.v_ap_card` | view | 6373 |
| `public.v_ar_aging` | view | 6463 |
| `public.v_ar_card` | view | 6509 |
| `public.v_financial_summary` | view | 6601 |
| `public.v_latest_tax_rates` | view | 6620 |
| `public.v_material_budget_monitoring` | view | 6656 |
| `public.v_project_actual_cost` | view | 6683 |
| `public.v_project_material_detail_vs_progress` | view | 6745 |
| `public.v_project_material_vs_progress` | view | 6792 |
| `public.v_stock_fifo_layers` | view | 6899 |
| `public.view_department_executive_log` | view | 6933 |
| `public.view_department_section` | view | 7001 |
| `public.view_employee_depart_status` | view | 7063 |
| `public.view_employee_department_log` | view | 7114 |
| `public.view_grn_invoice_status` | view | 7267 |
| `public.view_stock_balance` | view | 7293 |
| `public.view_warehouse_name_init` | view | 7329 |
| `public.view_wh_rcv_dtl_return_status` | view | 7385 |
| `public.vw_table_relations` | view | 7410 |

## Trigger

| Trigger | Tabel | Kapan | Fungsi | Baris dump |
|---|---|---|---|---|
| `trg_budget_items_touch` | `public.budget_items` | BEFORE UPDATE | `public.fn_budget_items_touch` | 11131 |
| `trg_guard_budget_item_task_allocations` | `public.budget_items` | BEFORE DELETE OR UPDATE | `public.fn_guard_budget_item_task_allocations` | 11180 |
| `chart_of_accounts_log` | `public.chart_of_accounts` | AFTER INSERT OR DELETE OR UPDATE | `public.if_modified_func` | 11040 |
| `customer_npwp_log` | `public.customer_npwp` | AFTER INSERT OR DELETE OR UPDATE | `public.if_modified_func` | 11047 |
| `department_section_log` | `public.department_section` | AFTER INSERT OR DELETE OR UPDATE | `public.if_modified_func` | 11054 |
| `employee_department_log` | `public.employee_department` | AFTER INSERT OR DELETE OR UPDATE | `public.if_modified_func` | 11061 |
| `trg_validate_financial_expense_allocation` | `public.financial_expense_allocations` | BEFORE INSERT OR UPDATE | `public.fn_validate_financial_expense_allocation` | 11236 |
| `trg_update_financial_expenses_modtime` | `public.financial_expenses` | BEFORE UPDATE | `public.update_financial_expenses_modtime` | 11208 |
| `trg_update_financial_incomes_modtime` | `public.financial_incomes` | BEFORE UPDATE | `public.update_financial_incomes_modtime` | 11215 |
| `grn_dtl_log` | `public.grn_dtl` | AFTER INSERT OR DELETE OR UPDATE | `public.if_modified_func` | 11068 |
| `grn_hdr_log` | `public.grn_hdr` | AFTER INSERT OR DELETE OR UPDATE | `public.if_modified_func` | 11075 |
| `refresh_mat_view_items` | `public.item_group` | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | `public.refresh_mat_view_items` | 11082 |
| `refresh_mat_view_items` | `public.items` | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | `public.refresh_mat_view_items` | 11089 |
| `trg_block_journal_for_closed_period` | `public.journal_entries` | BEFORE INSERT OR UPDATE | `public.fn_block_journal_for_closed_period` | 11110 |
| `trg_block_journallines_for_closed_period` | `public.journal_lines` | BEFORE INSERT OR UPDATE | `public.fn_block_journallines_for_closed_period` | 11117 |
| `refresh_mat_view_items` | `public.m_color` | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | `public.refresh_mat_view_items` | 11096 |
| `refresh_mat_view_items` | `public.m_unit` | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | `public.refresh_mat_view_items` | 11103 |
| `trg_check_project_payment_items_within_header` | `public.project_payment_items` | BEFORE INSERT OR UPDATE OF amount_paid | `public.fn_check_project_payment_items_within_header` | 11138 |
| `trg_check_project_payment_within_invoice` | `public.project_payment_items` | BEFORE INSERT OR UPDATE OF amount_paid | `public.fn_check_project_payment_within_invoice` | 11145 |
| `trg_projects_updated_at` | `public.projects` | BEFORE UPDATE | `public.set_updated_at` | 11201 |
| `trg_po_updated_at` | `public.purchase_orders` | BEFORE UPDATE | `public.set_updated_at` | 11187 |
| `trg_block_posted_leftover_transaction_change` | `public.spk_material_leftover_transactions` | BEFORE DELETE OR UPDATE | `public.fn_block_posted_leftover_transaction_change` | 11124 |
| `trg_post_spk_leftover_transaction` | `public.spk_material_leftover_transactions` | AFTER INSERT OR UPDATE OF status | `public.fn_post_spk_leftover_transaction` | 11194 |
| `trg_validate_spk_leftover_transaction` | `public.spk_material_leftover_transactions` | BEFORE INSERT OR UPDATE OF leftover_lot_id, transaction_type, seller_type, se... | `public.fn_validate_spk_leftover_transaction` | 11257 |
| `trg_validate_spk_task_expense` | `public.spk_task_expenses` | BEFORE INSERT OR UPDATE | `public.fn_validate_spk_task_expense` | 11264 |
| `trg_check_spk_task_material_alloc` | `public.spk_task_materials` | BEFORE INSERT OR UPDATE OF qty | `public.fn_check_spk_task_material_alloc` | 11152 |
| `trg_validate_spk_task_material` | `public.spk_task_materials` | BEFORE INSERT OR UPDATE | `public.fn_validate_spk_task_material` | 11271 |
| `trg_validate_spk_work_item_project` | `public.spk_work_items` | BEFORE INSERT OR UPDATE OF spk_id, project_task_id, budget_item_id, spk_task_id | `public.fn_validate_spk_work_item_project` | 11278 |
| `trg_validate_subcon_task_work_item` | `public.subcon_contract_tasks` | BEFORE INSERT OR UPDATE OF contract_id, work_item_id | `public.fn_validate_subcon_task_work_item` | 11299 |
| `trg_validate_subcon_contract_spk` | `public.subcon_contracts` | BEFORE INSERT OR UPDATE OF spk_id, project_id, subcontractor_id | `public.fn_validate_subcon_contract_spk` | 11285 |
| `trg_validate_inspection_item` | `public.subcon_inspection_items` | BEFORE INSERT OR UPDATE OF inspection_id, progress_qty_item_id, qty_inspected... | `public.fn_validate_inspection_item` | 11243 |
| `trg_validate_subcon_invoice_certificate` | `public.subcon_invoices` | BEFORE INSERT OR UPDATE OF certificate_id, contract_id | `public.fn_validate_subcon_invoice_certificate` | 11292 |
| `trg_check_subcon_cert_item_within_passed` | `public.subcon_payment_certificate_items` | BEFORE INSERT OR UPDATE OF qty_certified | `public.fn_check_subcon_cert_item_within_passed` | 11159 |
| `trg_validate_certificate_item` | `public.subcon_payment_certificate_items` | BEFORE INSERT OR UPDATE OF certificate_id, inspection_item_id, work_item_id, ... | `public.fn_validate_certificate_item` | 11229 |
| `trg_validate_certificate_approval` | `public.subcon_payment_certificates` | BEFORE UPDATE OF status | `public.fn_validate_certificate_approval` | 11222 |
| `trg_validate_progress_qty_item` | `public.subcon_progress_qty_items` | BEFORE INSERT OR UPDATE OF progress_id, contract_task_id, work_item_id | `public.fn_validate_progress_qty_item` | 11250 |
| `trg_check_supplier_payment_within_invoice` | `public.supplier_payment_items` | BEFORE INSERT OR UPDATE OF amount_paid | `public.fn_check_supplier_payment_within_invoice` | 11166 |
| `trg_validate_task_expenses` | `public.task_expenses` | BEFORE INSERT OR UPDATE | `public.fn_validate_task_budget_allocation` | 11306 |
| `trg_check_task_material_category` | `public.task_materials` | BEFORE INSERT OR UPDATE | `public.fn_check_task_material_category` | 11173 |
| `trg_validate_task_materials` | `public.task_materials` | BEFORE INSERT OR UPDATE | `public.fn_validate_task_budget_allocation` | 11313 |

## Fungsi

| Fungsi | Baris dump | Jumlah RAISE |
|---|---|---|
| `public.fn_block_journal_for_closed_period` | 286 | 1 |
| `public.fn_block_journallines_for_closed_period` | 305 | 1 |
| `public.fn_block_posted_leftover_transaction_change` | 329 | 2 |
| `public.fn_budget_items_touch` | 352 | 0 |
| `public.fn_check_project_payment_items_within_header` | 365 | 1 |
| `public.fn_check_project_payment_within_invoice` | 393 | 1 |
| `public.fn_check_spk_task_material_alloc` | 423 | 2 |
| `public.fn_check_subcon_cert_item_within_passed` | 451 | 1 |
| `public.fn_check_supplier_payment_within_invoice` | 474 | 1 |
| `public.fn_check_task_material_category` | 502 | 1 |
| `public.fn_guard_budget_item_task_allocations` | 525 | 4 |
| `public.fn_post_spk_leftover_transaction` | 573 | 1 |
| `public.fn_validate_certificate_approval` | 624 | 3 |
| `public.fn_validate_certificate_item` | 665 | 4 |
| `public.fn_validate_financial_expense_allocation` | 713 | 5 |
| `public.fn_validate_inspection_item` | 763 | 2 |
| `public.fn_validate_progress_qty_item` | 803 | 2 |
| `public.fn_validate_spk_leftover_transaction` | 826 | 11 |
| `public.fn_validate_spk_task_expense` | 924 | 4 |
| `public.fn_validate_spk_task_material` | 966 | 6 |
| `public.fn_validate_spk_work_item_project` | 1033 | 4 |
| `public.fn_validate_subcon_contract_spk` | 1079 | 1 |
| `public.fn_validate_subcon_invoice_certificate` | 1101 | 1 |
| `public.fn_validate_subcon_task_work_item` | 1122 | 1 |
| `public.fn_validate_task_budget_allocation` | 1158 | 7 |
| `public.if_modified_func` | 1224 | 0 |
| `public.if_modified_func_old` | 1287 | 0 |
| `public.refresh_mat_view_items` | 1316 | 0 |
| `public.set_updated_at` | 1329 | 0 |
| `public.update_financial_expenses_modtime` | 1343 | 0 |
| `public.update_financial_incomes_modtime` | 1357 | 0 |

## Pesan RAISE di fungsi/trigger (jalur ditolak di level database)

| Fungsi | Baris dump | Level | Pesan |
|---|---|---|---|
| `public.fn_block_journal_for_closed_period` | 293 | EXCEPTION | 'Cannot post journal for a closed accounting period (period_id = %)', |
| `public.fn_block_journallines_for_closed_period` | 317 | EXCEPTION | 'Cannot post journal_line for a journal whose accounting period is closed (period_id = %)', |
| `public.fn_block_posted_leftover_transaction_change` | 335 | EXCEPTION | 'Transaksi material sisa POSTED tidak boleh dihapus; gunakan transaksi koreksi.'; |
| `public.fn_block_posted_leftover_transaction_change` | 341 | EXCEPTION | 'Transaksi material sisa POSTED tidak boleh diubah; gunakan transaksi koreksi.'; |
| `public.fn_check_project_payment_items_within_header` | 381 | EXCEPTION | 'Project payment item allocation (%.2F) exceeds payment total (%.2F)', |
| `public.fn_check_project_payment_within_invoice` | 411 | EXCEPTION | 'Project payment allocation (%.2F) exceeds invoice balance (%.2F)', |
| `public.fn_check_spk_task_material_alloc` | 434 | EXCEPTION | 'No active task_materials allocation found for task_material_id = % (spk_task_materials qty = %.4F)', |
| `public.fn_check_spk_task_material_alloc` | 439 | EXCEPTION | 'spk_task_materials qty (%.4F) exceeds task material allocation (%.4F)', |
| `public.fn_check_subcon_cert_item_within_passed` | 462 | EXCEPTION | 'subcon_payment_certificate_items qty_certified (%.4F) exceeds passed qty (%.4F)', |
| `public.fn_check_supplier_payment_within_invoice` | 490 | EXCEPTION | 'Supplier payment allocation (%.2F) exceeds invoice total (%.2F)', |
| `public.fn_check_task_material_category` | 512 | EXCEPTION | 'task_materials can only reference budget_items with category = Material (budget_item_id = %)', |
| `public.fn_guard_budget_item_task_allocations` | 538 | EXCEPTION | 'Item RAB tidak dapat dihapus karena sudah dialokasikan ke Task.'; |
| `public.fn_guard_budget_item_task_allocations` | 548 | EXCEPTION | 'Identitas item RAB tidak dapat diubah selama masih memiliki alokasi Task.'; |
| `public.fn_guard_budget_item_task_allocations` | 558 | EXCEPTION | 'Qty RAB tidak boleh lebih kecil dari total alokasi material Task.'; |
| `public.fn_guard_budget_item_task_allocations` | 562 | EXCEPTION | 'Nilai RAB tidak boleh lebih kecil dari total alokasi expenses Task.'; |
| `public.fn_post_spk_leftover_transaction` | 587 | EXCEPTION | 'Qty lot tidak cukup atau sudah berubah.'; |
| `public.fn_validate_certificate_approval` | 638 | EXCEPTION | 'Gross certificate harus sama dengan total detail qty tersertifikasi.'; |
| `public.fn_validate_certificate_approval` | 644 | EXCEPTION | 'Net payable certificate tidak sesuai gross, pajak, retention dan potongan.'; |
| `public.fn_validate_certificate_approval` | 653 | EXCEPTION | 'Payment certificate hanya dapat disetujui dari inspeksi APPROVED.'; |
| `public.fn_validate_certificate_item` | 683 | EXCEPTION | 'Sertifikat hanya dapat mengambil qty dari inspeksi APPROVED.'; |
| `public.fn_validate_certificate_item` | 686 | EXCEPTION | 'Work item sertifikat tidak sesuai dengan item inspeksi.'; |
| `public.fn_validate_certificate_item` | 693 | EXCEPTION | 'Sertifikat dan inspeksi harus berasal dari progress yang sama.'; |
| `public.fn_validate_certificate_item` | 702 | EXCEPTION | 'Qty sertifikat melebihi qty lolos inspeksi yang belum disertifikasi.'; |
| `public.fn_validate_financial_expense_allocation` | 728 | EXCEPTION | 'Transaksi financial expense tidak ditemukan.'; END IF; |
| `public.fn_validate_financial_expense_allocation` | 734 | EXCEPTION | 'Alokasi RAB expenses untuk Task tidak ditemukan.'; END IF; |
| `public.fn_validate_financial_expense_allocation` | 736 | EXCEPTION | 'Transaksi expense dan Task harus berasal dari proyek yang sama.'; |
| `public.fn_validate_financial_expense_allocation` | 743 | EXCEPTION | 'SPK yang dipilih tidak terhubung dengan Task expense ini.'; |
| `public.fn_validate_financial_expense_allocation` | 752 | EXCEPTION | 'Total alokasi melebihi nilai transaksi financial expense.'; |
| `public.fn_validate_inspection_item` | 782 | EXCEPTION | 'Detail inspeksi dan klaim progres tidak cocok.'; |
| `public.fn_validate_inspection_item` | 792 | EXCEPTION | 'Akumulasi qty inspeksi tidak boleh melebihi qty klaim.'; |
| `public.fn_validate_progress_qty_item` | 812 | EXCEPTION | 'Task detail dan progress harus berasal dari kontrak Subcon yang sama.'; |
| `public.fn_validate_progress_qty_item` | 815 | EXCEPTION | 'Work item harus sama dengan mapping pada subcon_contract_tasks.'; |
| `public.fn_validate_spk_leftover_transaction` | 840 | EXCEPTION | 'Lot material sisa tidak ditemukan.'; END IF; |
| `public.fn_validate_spk_leftover_transaction` | 842 | EXCEPTION | 'Qty transaksi melebihi qty sisa tersedia.'; |
| `public.fn_validate_spk_leftover_transaction` | 848 | EXCEPTION | 'RETURN_COMPANY hanya untuk material milik perusahaan.'; |
| `public.fn_validate_spk_leftover_transaction` | 854 | EXCEPTION | 'BUY_FROM_SUBCON harus membeli dari Subcon pemilik material saat ini.'; |
| `public.fn_validate_spk_leftover_transaction` | 859 | EXCEPTION | 'SELL_TO_CLIENT hanya untuk material milik perusahaan.'; |
| `public.fn_validate_spk_leftover_transaction` | 866 | EXCEPTION | 'Transaksi penerimaan/return wajib memakai dokumen material_leftover_header saja.'; |
| `public.fn_validate_spk_leftover_transaction` | 873 | EXCEPTION | 'Dokumen penerimaan inventory harus POSTED dan berasal dari proyek yang sama.'; |
| `public.fn_validate_spk_leftover_transaction` | 886 | EXCEPTION | 'Total transaksi yang ditautkan melebihi qty dokumen penerimaan inventory.'; |
| `public.fn_validate_spk_leftover_transaction` | 891 | EXCEPTION | 'Penjualan ke client wajib memakai dokumen material_out_header saja.'; |
| `public.fn_validate_spk_leftover_transaction` | 898 | EXCEPTION | 'Dokumen issue inventory harus POSTED dan berasal dari proyek yang sama.'; |
| `public.fn_validate_spk_leftover_transaction` | 911 | EXCEPTION | 'Total transaksi yang ditautkan melebihi qty dokumen issue inventory.'; |
| `public.fn_validate_spk_task_expense` | 936 | EXCEPTION | 'Relasi SPK-Task tidak ditemukan.'; END IF; |
| `public.fn_validate_spk_task_expense` | 944 | EXCEPTION | 'Expense belum dialokasikan ke Task pada RAB.'; |
| `public.fn_validate_spk_task_expense` | 947 | EXCEPTION | 'SPK dan Task expense harus berasal dari proyek yang sama.'; |
| `public.fn_validate_spk_task_expense` | 955 | EXCEPTION | 'Total nilai SPK untuk Task expenses melebihi alokasi anggaran Task.'; |
| `public.fn_validate_spk_task_material` | 980 | EXCEPTION | 'Relasi SPK-Task tidak ditemukan.'; END IF; |
| `public.fn_validate_spk_task_material` | 991 | EXCEPTION | 'Item material tidak dialokasikan ke Task pada RAB.'; |
| `public.fn_validate_spk_task_material` | 995 | EXCEPTION | 'SPK dan Task material harus berasal dari proyek yang sama.'; |
| `public.fn_validate_spk_task_material` | 1004 | EXCEPTION | 'Material belum tercantum pada detail SPK.'; |
| `public.fn_validate_spk_task_material` | 1012 | EXCEPTION | 'Total Qty SPK untuk Task melebihi alokasi material Task.'; |
| `public.fn_validate_spk_task_material` | 1022 | EXCEPTION | 'Total alokasi Task melebihi Qty material pada SPK.'; |
| `public.fn_validate_spk_work_item_project` | 1043 | EXCEPTION | 'SPK % tidak ditemukan.', NEW.spk_id; |
| `public.fn_validate_spk_work_item_project` | 1050 | EXCEPTION | 'Task harus berasal dari proyek yang sama dengan SPK.'; |
| `public.fn_validate_spk_work_item_project` | 1057 | EXCEPTION | 'Item RAB harus berasal dari proyek yang sama dengan SPK.'; |
| `public.fn_validate_spk_work_item_project` | 1067 | EXCEPTION | 'Mapping SPK task tidak cocok dengan SPK/task pada work item.'; |
| `public.fn_validate_subcon_contract_spk` | 1090 | EXCEPTION | 'Kontrak Subcon harus terhubung ke SPK SUBCON, proyek dan Subcon yang sama.'; |
| `public.fn_validate_subcon_invoice_certificate` | 1111 | EXCEPTION | 'Invoice harus mengacu pada sertifikat APPROVED dari kontrak yang sama.'; |
| `public.fn_validate_subcon_task_work_item` | 1147 | EXCEPTION | 'Work item harus berasal dari SPK SUBCON dengan proyek dan Subcon yang sama.'; |
| `public.fn_validate_task_budget_allocation` | 1174 | EXCEPTION | 'Task proyek tidak ditemukan.'; |
| `public.fn_validate_task_budget_allocation` | 1186 | EXCEPTION | 'Item RAB tidak ditemukan.'; |
| `public.fn_validate_task_budget_allocation` | 1189 | EXCEPTION | 'Task dan item RAB harus berasal dari proyek yang sama.'; |
| `public.fn_validate_task_budget_allocation` | 1194 | EXCEPTION | 'Alokasi material hanya boleh menggunakan item RAB kategori Material.'; |
| `public.fn_validate_task_budget_allocation` | 1201 | EXCEPTION | 'Total alokasi Task material melebihi Qty RAB.'; |
| `public.fn_validate_task_budget_allocation` | 1205 | EXCEPTION | 'Alokasi expense harus menggunakan item RAB non-Material yang terhubung ke Master Expense.'; |
| `public.fn_validate_task_budget_allocation` | 1212 | EXCEPTION | 'Total alokasi Task expenses melebihi nilai RAB.'; |
