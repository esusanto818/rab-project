# MATRIX KETERGANTUNGAN DATA (otomatis)
_Modul penulis -> tabel -> modul pembaca (hasil analisis statis; lengkapi dengan telaah manusia)._

| Tabel | Ditulis oleh | Dibaca oleh (modul lain) |
|---|---|---|
| `accounting_periods` | m.fiscalperiod, year.closing | balancesheet, financialreport, generalledger, journal.entry, po, profitloss, project.invoice, trialbalance |
| `bin_locations` | bin.location | whrcv |
| `budget_items` | m.proyek, rab | dashboard, grn, material.leftover, po, purchase.planning, spk, subcon, warehouse.issuing, whrcv |
| `clients` | clients | ar.aging, m.proyek, ppn.report, project.invoice, project.payment, rab |
| `company_profile` | settings | - |
| `employee_department` | m.employee | - |
| `employee_section` | m.employee | - |
| `employee_status` | m.employee | - |
| `expense_master` | m.expenses, m.proyek | rab |
| `finance_settings` | settings | grn, po, whrcv |
| `fiscal_config` | fiscalconfig | project.invoice, subcon.invoice |
| `grn_dtl` | grn | po, purchaseinvoice, whrcv |
| `grn_hdr` | grn | dashboard, po, ppn.report, purchase.return, purchaseinvoice, whrcv |
| `journal_entries` | journal.entry, m.fiscalperiod, year.closing | balancesheet, dashboard, financialreport, generalledger, m.proyek, material.leftover, ppn.backfill, profitloss, project.invoice, project.payment, project.wiprelease, purchaseinvoice, stock.opname, subcon, subcon.invoice, supplier.payment, trialbalance, warehouse.issuing |
| `journal_lines` | journal.entry, m.fiscalperiod, year.closing | balancesheet, dashboard, financialreport, generalledger, profitloss, project.wiprelease, supplier.payment, trialbalance |
| `m_employee` | m.employee | change.pass, grn, m.proyek, project.invoice, project.payment, project.progress, purchaseinvoice |
| `m_role` | m.user.role | - |
| `m_role_access_menu` | m.user.role | m.user.system |
| `m_user_access_menu` | m.user.role, m.user.system | dashboard |
| `material_leftover_header` | material.leftover | - |
| `material_leftover_items` | material.leftover | - |
| `material_out_header` | purchase.return, warehouse.issuing | dashboard, m.proyek, project.wiprelease, rab, spk |
| `material_out_items` | purchase.return, warehouse.issuing | dashboard, m.proyek, material.leftover, project.wiprelease, rab, spk |
| `materials` | m.materials, m.proyek | dashboard, grn, leftover, material.leftover, po, purchase.planning, purchase.return, rab, spk, stock.card, stock.opname, stock.transfer, warehouse.issuing |
| `po_dtl_doc_req` | purchase.order | - |
| `po_items` | po | dashboard, grn, m.proyek, purchase.planning, rab, whrcv |
| `project_invoices` | m.proyek, ppn.backfill, project.invoice, project.payment, project.progress | ar.aging, dashboard, ppn.report |
| `project_payment_items` | project.payment | ar.aging, dashboard, m.proyek, project.invoice |
| `project_payments` | project.payment | ar.aging, dashboard, project.invoice |
| `project_progress` | projectprogress | - |
| `project_progress_log` | project.progress | - |
| `project_progress_photos` | projectprogress | - |
| `project_tasks` | m.proyek | dashboard, spk, subcon |
| `project_wip_release` | project.wiprelease | - |
| `projects` | m.proyek, ppn.backfill, project.progress, rab | ar.aging, clients, dashboard, grn, leftover, material.leftover, po, ppn.report, project.invoice, project.payment, project.wiprelease, projectprogress, purchase.planning, purchase.return, spk, subcon, warehouse.issuing |
| `proyekoice_items` | invoice | - |
| `proyekoices` | invoice | - |
| `purchase_invoice_dtl` | purchaseinvoice | dashboard, grn, ppn.report |
| `purchase_invoice_hdr` | purchaseinvoice | ap.aging, dashboard, ppn.report, supplier.payment |
| `purchase_orders` | po | dashboard, grn, m.proyek, ppn.report, purchase.planning, purchase.return, purchaseinvoice |
| `spk` | spk | subcon |
| `spk_items` | spk | - |
| `spk_material_leftover_lots` | leftover | - |
| `spk_material_leftover_transactions` | leftover | - |
| `spk_material_supply` | spk | - |
| `spk_tasks` | spk | m.proyek |
| `spk_work_items` | spk | m.proyek, rab, subcon, subcon.progress |
| `stock_movements` | material.leftover | bin.location, po, stock.card, stock.opname, stock.transfer, warehouse.issuing, whrcv |
| `stock_opname_dtl` | stock.opname | - |
| `stock_opname_hdr` | stock.opname | dashboard |
| `stock_transfer_dtl` | stock.transfer | - |
| `stock_transfer_hdr` | stock.transfer | - |
| `subcon_contract_tasks` | subcon | m.proyek, spk |
| `subcon_contracts` | subcon | dashboard, m.proyek, rab, spk, subcon.invoice, subcon.progress |
| `subcon_inspection_items` | subcon, subcon.progress | - |
| `subcon_inspections` | subcon, subcon.progress | - |
| `subcon_invoice_payments` | subcon.invoice | - |
| `subcon_invoices` | subcon.invoice | - |
| `subcon_payments` | subcon | dashboard, spk |
| `subcon_progress` | subcon | dashboard, spk, subcon.invoice, subcon.progress |
| `subcon_progress_dtl` | subcon | - |
| `subcon_progress_qty_items` | subcon | spk, subcon.progress |
| `subcontractors` | subcon | leftover, spk, subcon.invoice, subcon.progress |
| `supplier_payment_items` | supplier.payment | ap.aging, purchaseinvoice |
| `supplier_payments` | supplier.payment | ap.aging |
| `supplier_return_dtl` | purchase.return, warehouse.issuing | purchaseinvoice |
| `supplier_return_hdr` | purchase.return, warehouse.issuing | dashboard, purchaseinvoice |
| `task_materials` | m.proyek | - |
| `tax_exchange_rate_hdr` | m.taxexchangerate | dashboard, project.payment |
| `wh_receiving_dtl` | whrcv | grn, purchase.return |
| `wh_receiving_hdr` | whrcv | grn, purchase.return, purchaseinvoice |
| `year_closing` | year.closing | - |

## Rule jurnal per modul
| Modul | rule_code | reference_type |
|---|---|---|
| invoice | SLSCREDIT | sales_proyekoice |
| m.proyek | PROJECT_INVOICE | - |
| ppn.backfill | PROJECT_INVOICE | - |
| project.invoice | PROJECT_INVOICE, PROJECT_RETENTION | - |
| project.payment | PROJECT_INVOICE | - |
| purchase.return | RETURN_CREDIT_NOTE | - |
| purchaseinvoice | PPH_SUPPLIER, PURCHASE_INVOICE_PPN, PUR_INVOICE | - |
| stock.opname | STOCK_ADJ_GAIN, STOCK_ADJ_LOSS | stock_adjustment |
| supplier.payment | SUP_PAY_ADV, SUP_PAY_AP, SUP_PAY_DEP | supplier_payment |
| warehouse.issuing | ISSUE_PROJECT, RETURN_SUPPLIER | - |
| whrcv | GRN_RCV | wh_receiving |