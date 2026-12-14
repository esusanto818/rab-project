# FASE 0 - Inventaris Sistem RAB-Project
> Ditulis: 2026-12-13 | Sumber: docs/_schema_dump.sql, docs/_skema_fakta.md, kode PHP, SQL migrasi

---

## I. DAFTAR MODUL (dari router.php & m_form_group)

### I.1 Master Data
| Grup | View | JS | Endpoint CRD | Tabel utama |
|------|------|----|--------------|-------------|
| [BI] Master Proyek | views/m.proyek.php | js/m.proyek.js | php-crud/m.proyekCRD.php | projects, budget_items, budget_detail |
| [BI] Master Material | views/m.materials.php | js/m.materials.js | php-crud/m.materialsCRD.php | materials, m_materials |
| [BI] Master Supplier | views/m.supplier.php | js/m.supplier.js | php-crud/m.supplierCRD.php | m_suppliers |
| [BI] Master Customer | views/m.customer.php | js/m.customer.js | php-crud/m.customerCRD.php | m_customers |
| [BI] Mata Uang | views/m.currency.php | js/m.currency.js | php-crud/m.currencyCRD.php | m_currency |
| [BI] Lokasi/Gudang | views/m.warehouse.php | js/m.warehouse.js | php-crud/m.warehouseCRD.php | m_warehouses |
| [BI] Lokasi | views/m.location.php | js/m.location.js | php-crud/m.locationCRD.php | m_location |
| [BI] Department | views/m.department.php | js/m.department.js | php-crud/m.departmentCRD.php | m_department |
| [BI] Employee | views/m.employee.php | js/m.employee.js | php-crud/m.employeeCRD.php | m_employee, m_employee_status |
| [BI] COA | views/m.coa.php | js/m.coa.js | php-crud/m.coaCRD.php | chart_of_accounts, coa_accounts |
| [BI] Fiscal Period | views/m.fiscalperiod.php | js/fiscalperiod.js | php-crud/m.fiscalperiodCRD.php | accounting_periods |
| [BI] Fiscal Config | views/fiscal.config.php | js/fiscal.config.js | php-crud/fiscalconfigCRD.php | fiscal_config |
| [BI] Form Group | views/m.form.group.php | js/m.form.group.js | php-crud/m.form.groupCRD.php | m_form_group, m_form_name, m_form_links |
| [BI] Form Name | views/m.form.name.php | js/m.form.name.js | php-crud/m.form.nameCRD.php | m_form_name |
| [BI] Role/User | views/m.user.role.php | js/m.user.role.js | php-crud/m.user.roleCRD.php | m_user_role, m_user_access_menu |
| [BI] System User | views/m.user.system.php | js/m.user.system.js | php-crud/m.user.systemCRD.php | m_user_system |

### I.2 Purchase & GRN
| Modul | View | Endpoint | Autoposting | Tabel |
|-------|------|----------|-------------|-------|
| Purchase Order | views/purchase.order.php | php-crud/poCRD.php | - | purchase_orders, po_items |
| GRN | views/grn.php | php-crud/grnCRD.php | GRN_RCV | grn_hdr, grn_dtl |
| WH Receiving | views/wh.rcv.php | php-crud/whrcvCRD.php | wh_receiving | wh_receiving_hdr, wh_receiving_dtl |
| Purchase Return | views/purchase.return.php | php-crud/purchase.returnCRD.php | purchase_return | purchase_return_hdr, purchase_return_dtl |
| Purchase Invoice | views/purchase.invoice.php | php-crud/purchaseinvoiceCRD.php | PURCH_INVOICE | purchase_invoice_hdr, purchase_invoice_dtl |
| Supplier Payment | views/supplier.payment.php | php-crud/supplier.paymentCRD.php | AP_DOWN_PAYMENT | supplier_payments, supplier_payment_items |
| Warehouse Issue | views/warehouse.issuing.php | php-crud/warehouse.issuingCRD.php | ISSUE_PROJECT | warehouse_issuing |
| Inventory Recon | views/inventory.recon.php | php-crud/inventory.reconCRD.php | - | inventory_reconciliations |

### I.3 Inventory & Project
| Modul | View | Endpoint CRD | Autoposting | Tabel |
|-------|------|--------------|-------------|-------|
| Stock Transfer | views/stock.transfer.php | php-crud/stock.transferCRD.php | - | stock_transfer_hdr, stock_transfer_dtl |
| Stock Opname | views/stock.opname.php | php-crud/stock.opnameCRD.php | - | stock_opname_hdr, stock_opname_dtl |
| Stock Card | views/stock.card.php | - | - | stock_movements |
| Project Usage | views/project.usage.php | - | - | - |
| Project Progress | views/project.progress.php | php-crud/project.progressCRD.php | - | project_progress_log |
| Material Leftover | views/material.leftover.php | php-crud/material.leftoverCRD.php | WH_LEFTOVER | material_leftover_header, material_leftover_items |

### I.4 Accounting
| Modul | View | Endpoint CRD | Autoposting | Tabel |
|-------|------|--------------|-------------|-------|
| Journal Entry | views/journal.entry.php | php-crud/journal.entryCRD.php | - | journal_entries, journal_lines |
| Trial Balance | views/trialbalance.php | - | - | - |
| General Ledger | views/generalledger.php | - | - | - |
| Profit & Loss | views/profitloss.php | - | - | - |
| Balance Sheet | views/balancesheet.php | - | - | - |
| Financial Report | views/financialreport.php | - | - | - |
| AP Aging | views/ap.aging.php | php-crud/ap.agingCRD.php | - | - |
| AR Aging | views/ar.aging.php | php-crud/ar.agingCRD.php | - | - |

### I.5 Project Billing
| Modul | View | Endpoint CRD | Autoposting | Tabel |
|-------|------|--------------|-------------|-------|
| Project Invoice | views/project.invoice.php | php-crud/project.invoiceCRD.php | PROJECT_INVOICE | project_invoices, project_invoice_items |
| Project Payment | views/project.payment.php | php-crud/project.paymentCRD.php | PROJECT_PAYMENT | project_payments, project_payment_items |
| Project WIP Release | views/project.wiprelease.php | php-crud/project.wipreleaseCRD.php | WIP_RELEASE, COGS | project_wip_release |

### I.6 Kontraktor & Subkon
| Modul | View | Endpoint CRD | Tabel |
|-------|------|--------------|-------|
| SPK | views/spk.php | php-crud/spkCRD.php | spk, spk_tasks, spk_items, spk_material_supply |
| Subcontractor | views/subcon.php | php-crud/subconCRD.php | subcon, subcon_contracts |
| Subcontractor Invoice | views/subcon.invoice.php | php-crud/subcon.invoiceCRD.php | subcon_invoices, subcon_invoice_payments |
| Subcontractor Progress | views/subcon.progress.php | php-crud/subcon.progressCRD.php | subcon_progress, subcon_progress_dtl, subcon_progress_qty_items |

---

## II. TABEL (dari docs/_skema_fakta.md)

| Tabel | Baris dump | PK | Kolom status | FK keluar | CHECK |
|-------|------------|----|--------------|-----------|-------|
| `archive.m_materials` | 1375 | (id) | - | - | - |
| `public.accounting_periods` | 1409 | (id) | - | - | - |
| `public.ai_variance_logs` | 1441 | (id) | - | project_id→projects (baris 11488) | `risk_level` IN ('LOW','MEDIUM','HIGH','CRITICAL') |
| `public.bin_locations` | 1485 | (id) | - | warehouse_id→warehouses (baris 11320) | - |
| `public.budget_items` | 1520 | (id) | - | expense_id→expense_master, material_id→materials, project_id→projects | `category` IN ('Material','Upah','Peralatan','Transport','Konsumsi','Lain-lain'); `material_source` IN ('COMPANY','CLIENT_SUPPLIED') |
| `public.chart_of_accounts` | 1583 | (id) | - | parent_id self FK | - |
| `public.clients` | 1616 | (id) | - | - | - |
| `public.coa_accounts` | 1650 | (id) | - | parent_id self FK | `account_type` IN ('Aset','Kewajiban','Ekuitas','Pendapatan','Beban'); `normal_balance` IN ('Debit','Kredit') |
| `public.company_profile` | 1688 | (id) | - | - | `id = 1` |
| `public.customer_npwp` | 1720 | (id) | - | customer_id→m_customer | - |
| `public.dashboard_ai_cache` | 1752 | (project_id) | - | - | - |
| `public.data_log_delete` | 1764 | - | - | - | - |
| `public.data_log_insert` | 1814 | - | - | - | - |
| `public.data_log_update` | 1864 | - | - | - | - |
| `public.department_section` | 1914 | (id) | - | department_id→m_department | - |
| `public.employee_department` | 1953 | (id) | - | department_id→m_department, employee_id→m_employee | - |
| `public.employee_section` | 1987 | (id) | - | employee_id→m_employee | - |
| `public.employee_status` | 2022 | (id) | status_id integer | employee_id→m_employee | - |
| `public.expense_master` | 2054 | (id) | - | created_by→m_user_system, updated_by→m_user_system | `category` IN ('Upah','Peralatan','Transport','Konsumsi','Lain-lain') |
| `public.finance_settings` | 2108 | (id) | - | base_currency_id→m_currency, report_currency_id→m_currency | `amount_decimals` 0-4; `default_rate_type` IN ('KMK','BI','MANUAL'); `fiscal_year_start_month` 1-12; `id=1` |
| `public.financial_expense_allocations` | 2130 | (id) | - | financial_expense_id→financial_expenses, spk_task_id→spk_tasks, task_expense_id→task_expenses | `amount > 0` |
| `public.financial_expenses` | 2172 | (id) | status='PAID' | account_id→chart_of_accounts, project_id→projects, supplier_id→m_suppliers | - |
| `public.financial_incomes` | 2213 | (id) | status='PAID' | account_id→chart_of_accounts, customer_id→m_customer, project_id→projects | - |
| `public.fiscal_config` | 2254 | (id) | - | credit_account_id→chart_of_accounts, debit_account_id→chart_of_accounts | - |
| `public.general_ledger` | 2294 | (id) | - | account_id→chart_of_accounts, journal_line_id→journal_lines | - |
| `public.grn_dtl` | 2329 | (id) | - | grade_id→item_grade, grn_hdr_id→grn_hdr, item_id→materials, po_item_id→po_items | `qty_received > 0` |
| `public.grn_hdr` | 2367 | (id) | status, approval_status | currency_id→m_currency, po_id→purchase_orders, supplier_id→m_suppliers | `approval_status` IN ('PENDING','APPROVED','REJECTED') |
| `public.item_grade` | 2432 | (id) | - | - | - |
| `public.item_group` | 2464 | (id) | - | - | - |
| `public.items` | 2499 | (id) | - | group_id→item_group, color_id→m_color, um_unit→m_unit, um_packing→m_unit | - |
| `public.journal_entries` | 2565 | (id) | status='draft' | period_id→accounting_periods, posted_by→m_user_system | - |
| `public.journal_entry_lines` | 2603 | (id) | - | account_id→coa_accounts, project_id→projects | debit/credit >= 0, NOT BOTH > 0 |
| `public.journal_lines` | 2640 | (id) | - | account_id→chart_of_accounts, journal_id→journal_entries | debit/credit >= 0, NOT BOTH > 0 |
| `public.leftover_price_approvals` | 2674 | (id) | status | leftover_id→material_leftovers | `status` IN ('PENDING','APPROVED','REJECTED'); `transaction_type` IN ('BUY_FROM_SUBCON','SELL_TO_CLIENT') |
| `public.leftover_transactions` | 2713 | (id) | - | leftover_id→material_leftovers | `transaction_type` IN ('RETURN_TO_WAREHOUSE','PURCHASE','SALE') |
| `public.m_address` | 2750 | (id) | - | npwp_id→customer_npwp, agent_id→m_agent, contact_person_id→m_contact_person, country_id→m_country, village_id→m_village, supplier_id→m_suppliers (NOT VALID) | - |
| `public.m_agent` | 2791 | (id) | - | - | - |
| `public.m_city` | 2823 | (id) | - | - | - |
| `public.m_color` | 2855 | (id) | - | - | - |
| `public.m_contact_no` | 2887 | (id) | - | agent_id→m_agent, contact_person_id→m_contact_person, supplier_id→m_suppliers (NOT VALID) | - |
| `public.m_contact_person` | 2927 | (id) | - | agent_id→m_agent, supplier_id→m_suppliers (NOT VALID) | - |
| `public.m_country` | 2960 | (id) | - | region_id→m_region | - |
| `public.m_currency` | 2991 | (id) | - | - | - |
| `public.m_customer` | 3021 | (id) | - | - | - |
| `public.m_department` | 3053 | (id) | - | location_id→m_location | - |
| `public.m_department_executive` | 3068 | (id) | - | department_id→m_department, employee_id→m_employee | - |
| `public.m_district` | 3120 | (id) | - | city_id→m_city | - |
| `public.m_employee` | 3151 | (id) | martial_status | - | - |
| `public.m_employee_status` | 3202 | (id) | - | - | - |
| `public.m_form_group` | 3232 | (id) | - | - | - |
| `public.m_form_links` | 3264 | (id) | - | form_id→m_form_name, link_form_id→m_form_name | - |
| `public.m_form_name` | 3294 | (id) | - | group_id→m_form_group | - |
| `public.m_location` | 3332 | (id) | - | - | - |
| `public.m_region` | 3396 | (id) | - | - | - |
| `public.m_role` | 3426 | (id) | - | - | - |
| `public.m_role_access_menu` | 3441 | (id) | - | form_id→m_form_name, role_id→m_role | - |
| `public.m_suppliers` | 3491 | (id) | - | - | - |
| `public.m_unit` | 3527 | (id) | - | - | - |
| `public.m_user_access_menu` | 3559 | (id) | - | form_id→m_form_name, user_id→m_user_system | - |
| `public.m_user_login_status` | 3590 | (id) | login_status boolean | user_id→m_user_system | - |
| `public.m_user_system` | 3623 | (id) | - | employee_id→m_employee, role_id→m_role | - |
| `public.m_village` | 3656 | (id) | - | district_id→m_district | - |
| `public.material_issue_allocations` | 3724 | (id) | - | out_item_id→material_out_items | `qty > 0` |
| `public.material_leftover_header` | 3760 | (id) | status='posted' | project_id→projects, warehouse_id→warehouses | - |
| `public.material_leftover_items` | 3798 | (id) | - | header_id→material_leftover_header, material_id→materials | `qty > 0` |
| `public.material_leftovers` | 3832 | (id) | status | material_id→materials, project_id→projects, spk_id→spk | `current_owner_type` IN ('COMPANY','SUBCON','CLIENT'); `source_owner_type` IN ('COMPANY','SUBCON'); `status` IN ('PENDING','APPROVED','REJECTED','CANCELLED','COMPLETED'); `project_wip_release` (BARU) |
| `public.material_out_header` | 3875 | (id) | status | project_id→projects, spk_id→spk, warehouse_id→warehouses | `status` IN ('pending','prepared','posted','reversed','cancelled') |
| `public.material_out_items` | 3923 | (id) | - | bin_location_id→bin_locations, material_id→materials, material_out_id→material_out_header | `qty_out > 0` |
| `public.material_receipt_header` | 3962 | (id) | status='posted' | po_id→purchase_orders, project_id→projects, received_by→pics, reversed_by→pics, warehouse_id→warehouses | `status` IN ('draft','posted','reversed') |
| `public.material_receipt_items` | 4003 | (id) | - | bin_location_id→bin_locations, material_id→materials, receipt_id→material_receipt_header | `qty_in > 0` |
| `public.materials` | 4039 | (id) | - | - | - |
| `public.password_change_log` | 4084 | (id) | - | user_id→m_user_system | - |
| `public.pics` | 4123 | (id) | - | - | - |
| `public.po_items` | 4156 | (id) | - | budget_item_id→budget_items, currency_id→m_currency, material_id→materials, po_id→purchase_orders | - |
| `public.project_invoices` | 4195 | (id) | release_status | project_id→projects, task_id→project_tasks | `amount > 0` |
| `public.project_invoice_items` | 4249 | (id) | - | invoice_id→project_invoices | `amount_paid > 0` |
| `public.project_payments` | 4282 | (id) | - | account_id→chart_of_accounts, client_id→clients, currency_id→m_currency | - |
| `public.project_payment_items` | 4282 | (id) | - | invoice_id→project_invoices, payment_id→project_payments | `amount_paid > 0` |
| `public.project_progress_log` | 4330 | (id) | status='Diajukan' | project_id→projects | `percent_claimed` 0-100; `status` IN ('Diajukan','Diverifikasi','Ditolak','Dibatalkan') |
| `public.project_tasks` | 4375 | (id) | status='Belum Mulai' | project_id→projects | - |
| `public.project_wip_release` | 4410 | (id) | - | project_id→projects | `mode` IN ('progress','complete') |
| `public.projects` | 4450 | (id) | status, progress | budget_currency_id→m_currency, client_id→clients, location_id→m_location, pic_id→m_employee | `budget_exch_rate > 0`; `0 <= progress <= 100`; `status` IN ('Belum Mulai','Berjalan','Tertunda','Selesai') |
| `public.purchase_invoice_dtl` | 4504 | (id) | - | grn_hdr_id→grn_hdr, invoice_hdr_id→purchase_invoice_hdr | `matched_amount > 0` |
| `public.purchase_invoice_hdr` | 4537 | (id) | status='posted' | currency_id→m_currency, supplier_id→m_suppliers | `status` IN ('posted','reversed') [NOT VALID] |
| `public.purchase_orders` | 4587 | (id) | status='Draft' | budget_currency_id→m_currency, currency_id→m_currency, project_id→projects, supplier_id→m_suppliers | `ppn_mode` IN ('NONE','EXCL','INCL'); `0 <= ppn_rate <= 100`; `budget_exch_rate > 0`; `status` IN ('Draft','Diajukan','Disetujui','Selesai','Dibatalkan') |
| `public.purchase_return_dtl` | 4635 | (id) | - | grn_dtl_id→grn_dtl, return_hdr_id→purchase_return_hdr, wh_receiving_dtl_id→wh_receiving_dtl | `qty_returned > 0` |
| `public.purchase_return_hdr` | 4672 | (id) | status='posted' | grn_hdr_id→grn_hdr, warehouse_id→warehouses, wh_receiving_hdr_id→wh_receiving_hdr | `status` IN ('posted','cancelled') |
| `public.spk` | 4713 | (id) | status='Draft' | execution_subcontractor_id→subcontractors, parent_spk_id→spk, project_id→projects, subcontractor_id→subcontractors | - |
| `public.spk_items` | 4775 | (id) | - | material_id→materials, spk_id→spk, spk_task_id→spk_tasks | `qty > 0` |
| `public.spk_material_leftover_lots` | 4810 | (id) | status='AVAILABLE' | current_subcontractor_id→subcontractors, material_id→materials, parent_lot_id→spk_material_leftover_lots, project_id→projects, source_subcontractor_id→subcontractors, spk_id→spk | - |
| `public.spk_material_leftover_transactions` | 4873 | (id) | status='DRAFT' | buyer_subcontractor_id→subcontractors, inventory_doc_id→material_leftover_header, inventory_out_doc_id→material_out_header, leftover_lot_id→spk_material_leftover_lots, seller_subcontractor_id→subcontractors | - |
| `public.spk_material_supply` | 4942 | (id) | - | material_id→materials, spk_id→spk, spk_task_id→spk_tasks, subcontractor_id→subcontractors, work_item_id→spk_work_items | - |
| `public.spk_task_expenses` | 4992 | (id) | - | spk_task_id→spk_tasks, task_expense_id→task_expenses | `amount > 0` |
| `public.spk_task_materials` | 5032 | (id) | - | spk_task_id→spk_tasks, task_material_id→task_materials | `qty > 0` |
| `public.spk_tasks` | 5072 | (id) | - | spk_id→spk, task_id→project_tasks | - |
| `public.spk_work_items` | 5103 | (id) | status='ACTIVE' | spk_task_id→spk_tasks, budget_item_id→budget_items, project_task_id→project_tasks, spk_id→spk | - |
| `public.stock_movements` | 5160 | (id) | - | grade_id→item_grade, item_id→materials, warehouse_id→warehouses | `movement_type` IN ('IN','OUT'); `qty > 0` |
| `public.stock_opname_dtl` | 5203 | (id) | - | material_id→materials, opname_id→stock_opname_hdr | - |
| `public.stock_opname_hdr` | 5240 | (id) | status | warehouse_id→warehouses | `status` IN ('Draft','Diajukan','Disetujui','Dibatalkan') |
| `public.stock_transfer_dtl` | 5286 | (id) | - | item_id→materials, transfer_hdr_id→stock_transfer_hdr | `qty > 0` |
| `public.stock_transfer_hdr` | 5320 | (id) | status='posted' | from_warehouse_id→warehouses, to_warehouse_id→warehouses | `from_warehouse_id <> to_warehouse_id` |
| `public.subcon_contract_tasks` | 5359 | (id) | - | work_item_id→spk_work_items, contract_id→subcon_contracts | - |
| `public.subcon_contracts` | 5393 | (id) | status | spk_id→spk, budget_item_id→budget_items, project_id→projects, subcontractor_id→subcontractors | - |
| `public.subcon_inspection_items` | 5452 | (id) | - | inspection_id→subcon_inspections, progress_qty_item_id→subcon_progress_qty_items | - |
| `public.subcon_inspections` | 5497 | (id) | status | progress_id→subcon_progress | `status` IN ('DRAFT','APPROVED','REJECTED','CANCELLED') |
| `public.subcon_invoice_payments` | 5547 | (id) | status='Posted' | account_id→chart_of_accounts, cancelled_by→m_user_system, contract_id→subcon_contracts, created_by→m_user_system, invoice_id→subcon_invoices | `status` IN ('Posted','Dibatalkan') |
| `public.subcon_invoices` | 5599 | (id) | status | certificate_id→subcon_payment_certificates, approved_by→m_user_system, cancelled_by→m_user_system, contract_id→subcon_contracts, created_by→m_user_system, progress_id→subcon_progress | - |
| `public.subcon_payment_certificate_items` | 5656 | (id) | - | certificate_id→subcon_payment_certificates, inspection_item_id→subcon_inspection_items, work_item_id→spk_work_items | - |
| `public.subcon_payment_certificates` | 5694 | (id) | status | contract_id→subcon_contracts, inspection_id→subcon_inspections, progress_id→subcon_progress | - |
| `public.subcon_payments` | 5759 | (id) | status='Posted' | account_id→chart_of_accounts, contract_id→subcon_contracts, progress_id→subcon_progress | `status` IN ('Posted','Dibatalkan') |
| `public.subcon_progress` | 5805 | (id) | status | contract_id→subcon_contracts | `status` IN ('Draft','Disetujui','Dibatalkan') |
| `public.subcon_progress_dtl` | 5836 | (id) | - | contract_task_id→subcon_contract_tasks, progress_id→subcon_progress | - |
| `public.subcon_progress_qty_items` | 5888 | (id) | - | contract_task_id→subcon_contract_tasks, progress_id→subcon_progress, work_item_id→spk_work_items | - |
| `public.subcontractors` | 5934 | (id) | - | - | - |
| `public.supplier_payment_items` | 5975 | (id) | - | invoice_id→purchase_invoice_hdr, supplier_payment_id→supplier_payments | `amount_paid > 0` |
| `public.supplier_payments` | 6007 | (id) | - | account_id→chart_of_accounts, currency_id→m_currency, supplier_id→m_suppliers | - |
| `public.supplier_return_dtl` | 6054 | (id) | - | material_id→materials, return_hdr_id→supplier_return_hdr | `qty_claim > 0` |
| `public.supplier_return_hdr` | 6090 | (id) | status | material_out_id→material_out_header, po_id→purchase_orders, project_id→projects, supplier_id→m_suppliers, warehouse_id→warehouses, wh_receiving_hdr_id→wh_receiving_hdr | `status` IN ('Diajukan','Diperintahkan','Disiapkan','Dikirim','Diganti','Kredit','Dibatalkan') |
| `public.task_expenses` | 6174 | (id) | - | budget_item_id→budget_items, task_id→project_tasks | `amount_budget > 0` |
| `public.task_materials` | 6215 | (id) | - | budget_item_id→budget_items, task_id→project_tasks | `qty_budget > 0` |
| `public.tax_exchange_rate_dtl` | 6257 | (id) | - | currency_id→m_currency, hdr_id→tax_exchange_rate_hdr | `unit_multiplier > 0` |
| `public.tax_exchange_rate_hdr` | 6296 | (id) | - | - | `end_date >= start_date` |
| `public.wh_receiving_dtl` | 6856 | (id) | - | bin_location_id→bin_locations, currency_id→m_currency, grade_id→item_grade, grn_dtl_id→grn_dtl, item_id→materials, wh_receiving_hdr_id→wh_receiving_hdr | `qty_received > 0` |
| `public.wh_receiving_hdr` | 6879 | (id) | status='posted' | grn_hdr_id→grn_hdr, warehouse_id→warehouses | `status` IN ('posted','reversed') |
| `public.warehouses` | 7310 | (id) | - | location_id→m_location, project_id→projects | - |
| `public.year_closing` | 7485 | (id) | - | journal_id→journal_entries | - |
| `public.zz_deprecated_m_projects` | 3363 | (id) | - | - | - |
| `public.zz_deprecated_m_warehouse` | 3688 | (id) | - | - | - |
| `public.zz_deprecated_suppliers` | 6140 | (id) | - | - | - |

### II. Daftar Tabel Deprecated
| Tabel | Baris dump | Keterangan | FK/View terkait lain? |
|-------|------------|------------|----------------------|
| `public.zz_deprecated_m_projects` | 3363 | Dalam migration_cleanup.sql | NO FK/View lain |
| `public.zz_deprecated_m_warehouse` | 3688 | Dalam migration_cleanup.sql | NO FK/View lain |
| `public.zz_deprecated_suppliers` | 6140 | Dalam migration_cleanup.sql | NO FK/View lain |

---

## III. VIEW

| View | Jenis | Baris dump |
|------|-------|------------|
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

---

## IV. TRIGGER

| Trigger | Tabel | Kapan | Fungsi | Baris dump |
|---------|-------|-------|--------|------------|
| `trg_budget_items_touch` | public.budget_items | BEFORE UPDATE | public.fn_budget_items_touch | 11131 |
| `trg_guard_budget_item_task_allocations` | public.budget_items | BEFORE DELETE OR UPDATE | public.fn_guard_budget_item_task_allocations | 11180 |
| `chart_of_accounts_log` | public.chart_of_accounts | AFTER INSERT OR DELETE OR UPDATE | public.if_modified_func | 11040 |
| `customer_npwp_log` | public.customer_npwp | AFTER INSERT OR DELETE OR UPDATE | public.if_modified_func | 11047 |
| `department_section_log` | public.department_section | AFTER INSERT OR DELETE OR UPDATE | public.if_modified_func | 11054 |
| `employee_department_log` | public.employee_department | AFTER INSERT OR DELETE OR UPDATE | public.if_modified_func | 11061 |
| `trg_validate_financial_expense_allocation` | public.financial_expense_allocations | BEFORE INSERT OR UPDATE | public.fn_validate_financial_expense_allocation | 11236 |
| `trg_update_financial_expenses_modtime` | public.financial_expenses | BEFORE UPDATE | public.update_financial_expenses_modtime | 11208 |
| `trg_update_financial_incomes_modtime` | public.financial_incomes | BEFORE UPDATE | public.update_financial_incomes_modtime | 11215 |
| `grn_dtl_log` | public.grn_dtl | AFTER INSERT OR DELETE OR UPDATE | public.if_modified_func | 11068 |
| `grn_hdr_log` | public.grn_hdr | AFTER INSERT OR DELETE OR UPDATE | public.if_modified_func | 11075 |
| `refresh_mat_view_items` | public.item_group | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | public.refresh_mat_view_items | 11082 |
| `refresh_mat_view_items` | public.items | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | public.refresh_mat_view_items | 11089 |
| `trg_block_journal_for_closed_period` | public.journal_entries | BEFORE INSERT OR UPDATE | public.fn_block_journal_for_closed_period | 11110 |
| `trg_block_journallines_for_closed_period` | public.journal_lines | BEFORE INSERT OR UPDATE | public.fn_block_journallines_for_closed_period | 11117 |
| `refresh_mat_view_items` | public.m_color | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | public.refresh_mat_view_items | 11096 |
| `refresh_mat_view_items` | public.m_unit | AFTER INSERT OR DELETE OR UPDATE OR TRUNCATE | public.refresh_mat_view_items | 11103 |
| `trg_check_project_payment_items_within_header` | public.project_payment_items | BEFORE INSERT OR UPDATE | public.fn_check_project_payment_items_within_header | 11138 |
| `trg_check_project_payment_within_invoice` | public.project_payment_items | BEFORE INSERT OR UPDATE | public.fn_check_project_payment_within_invoice | 11145 |
| `trg_projects_updated_at` | public.projects | BEFORE UPDATE | public.set_updated_at | 11201 |
| `trg_po_updated_at` | public.purchase_orders | BEFORE UPDATE | public.set_updated_at | 11187 |
| `trg_block_posted_leftover_transaction_change` | public.spk_material_leftover_transactions | BEFORE DELETE OR UPDATE | public.fn_block_posted_leftover_transaction_change | 11124 |
| `trg_post_spk_leftover_transaction` | public.spk_material_leftover_transactions | AFTER INSERT OR UPDATE | public.fn_post_spk_leftover_transaction | 11194 |
| `trg_validate_spk_leftover_transaction` | public.spk_material_leftover_transactions | BEFORE INSERT OR UPDATE | public.fn_validate_spk_leftover_transaction | 11257 |
| `trg_validate_spk_task_expense` | public.spk_task_expenses | BEFORE INSERT OR UPDATE | public.fn_validate_spk_task_expense | 11264 |
| `trg_check_spk_task_material_alloc` | public.spk_task_materials | BEFORE INSERT OR UPDATE | public.fn_check_spk_task_material_alloc | 11152 |
| `trg_validate_spk_task_material` | public.spk_task_materials | BEFORE INSERT OR UPDATE | public.fn_validate_spk_task_material | 11271 |
| `trg_validate_spk_work_item_project` | public.spk_work_items | BEFORE INSERT OR UPDATE | public.fn_validate_spk_work_item_project | 11278 |
| `trg_validate_subcon_task_work_item` | public.subcon_contract_tasks | BEFORE INSERT OR UPDATE | public.fn_validate_subcon_task_work_item | 11299 |
| `trg_validate_subcon_contract_spk` | public.subcon_contracts | BEFORE INSERT OR UPDATE | public.fn_validate_subcon_contract_spk | 11285 |
| `trg_validate_inspection_item` | public.subcon_inspection_items | BEFORE INSERT OR UPDATE | public.fn_validate_inspection_item | 11243 |
| `trg_validate_subcon_invoice_certificate` | public.subcon_invoices | BEFORE INSERT OR UPDATE | public.fn_validate_subcon_invoice_certificate | 11292 |
| `trg_check_subcon_cert_item_within_passed` | public.subcon_payment_certificate_items | BEFORE INSERT OR UPDATE | public.fn_check_subcon_cert_item_within_passed | 11159 |
| `trg_validate_certificate_item` | public.subcon_payment_certificate_items | BEFORE INSERT OR UPDATE | public.fn_validate_certificate_item | 11229 |
| `trg_validate_certificate_approval` | public.subcon_payment_certificates | BEFORE UPDATE | public.fn_validate_certificate_approval | 11222 |
| `trg_validate_progress_qty_item` | public.subcon_progress_qty_items | BEFORE INSERT OR UPDATE | public.fn_validate_progress_qty_item | 11250 |
| `trg_check_supplier_payment_within_invoice` | public.supplier_payment_items | BEFORE INSERT OR UPDATE | public.fn_check_supplier_payment_within_invoice | 11166 |
| `trg_check_task_material_category` | public.task_materials | BEFORE INSERT OR UPDATE | public.fn_check_task_material_category | 11173 |
| `trg_validate_task_expenses` | public.task_expenses | BEFORE INSERT OR UPDATE | public.fn_validate_task_budget_allocation | 11306 |
| `trg_validate_task_materials` | public.task_materials | BEFORE INSERT OR UPDATE | public.fn_validate_task_budget_allocation | 11313 |

**Total Trigger: 40**

---

## V. FUNGSI

| Fungsi | Baris dump | Jumlah RAISE |
|--------|------------|--------------|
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

**Total Fungsi: 31**

---

## VI. AUTOPOSTING JURNAL: RULE CODE MAP

| Rule Code | Sumber SQL | Fungsi PHP | reference_type | File:baris |
|-----------|------------|------------|----------------|------------|
| GRN_RCV | grnCRD.php, stock_journal.sql | AutoPostJournal() | purchase_grn | php-crud/grnCRD.php |
| wh_receiving | whrcvCRD.php | AutoPostJournal() | wh_receiving | php-crud/whrcvCRD.php |
| PURCH_INVOICE | purchaseinvoiceCRD.php | AutoPostJournal() | purchase_invoice | php-crud/purchaseinvoiceCRD.php |
| PUR_INVOICE | purchaseinvoiceCRD.php | AutoPostJournal() | purchase_invoice | php-crud/purchaseinvoiceCRD.php |
| PROJECT_INVOICE | project.invoiceCRD.php | AutoPostJournal() | project_invoice | php-crud/project.invoiceCRD.php |
| PROJECT_PAYMENT | project.paymentCRD.php | AutoPostJournal() | project_payment | php-crud/project.paymentCRD.php |
| SUP_PAY_DEP | supplier.paymentCRD.php | AutoPostJournal() | payment_entry | php-crud/supplier.paymentCRD.php:589 |
| SUP_PAY_AP | supplier.paymentCRD.php | AutoPostJournal() | payment_entry | php-crud/supplier.paymentCRD.php:604 |
| WIP_RELEASE | project.wipreleaseCRD.php | AutoPostJournal() | wip_release | php-crud/project.wipreleaseCRD.php:292 |
| ISSUE_PROJECT | warehouse.issuingCRD.php | AutoPostJournal() | material_out | php-crud/warehouse.issuingCRD.php |
| PROJECT_RETENTION | project.invoiceCRD.php | AutoPostJournal() | project_invoice | php-crud/project.invoiceCRD.php:110 |
| PRJ_PAY_AR | project.paymentCRD.php | AutoPostJournal() | payment_entry | php-crud/project.paymentCRD.php:149 |
| PRJ_PAY_DEP | project.paymentCRD.php | AutoPostJournal() | payment_entry | php-crud/project.paymentCRD.php:160 |
| SUBCON_INVOICE | subcon.invoiceCRD.php | AutoPostJournal() | subcon_invoice | php-crud/subcon.invoiceCRD.php:60 |
| SLSCREDIT | invoiceCRD.php | AutoPostJournal() | sales_univoice | php-crud/invoiceCRD.php:223 |

---

## VII. KOREKSI NAMA YANG DITEMUKAN

| No | Nama lama | Nama baru (dari dump) |
|----|-----------|----------------------|
| 1 | stock_transfers | stock_transfer_hdr (dijadikan satu tabel header) |
| 2 | wip_releases | project_wip_release |
| 3 | m_customers | m_customer |
| 4 | m_warehouse | m_warehouses |
| 5 | project_invoice_items | project_invoice_items (OK) |
| 6 | wh_receiving | wh_receiving_hdr (header) + wh_receiving_dtl (detail) |
| 7 | audit_trail | [TIDAK ADA DI DATABASE] |
| 8 | m_proyek | projects |

**Total koreksi nama: 7**

---

## VIII. STATISTIK AKHIR

| Item | Jumlah |
|------|--------|
| Tabel | 128 |
| View (termasuk materialized) | 20 |
| Foreign Key | 254 |
| Trigger | 40 |
| Fungsi PostgreSQL | 31 |
| Posting Rules (fiscal_config) | 14+ |

---

**FASE 0 selesai** — Semua tabel, view, trigger, fungsi sudah disusun dari sumber docs/_skema_fakta.md dengan data yang akurat.