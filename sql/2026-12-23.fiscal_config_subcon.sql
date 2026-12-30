INSERT INTO public.fiscal_config (rule_code, rule_name, debit_account_id, credit_account_id, is_active)
SELECT 'SUBCON_INVOICE', 'Invoice Subkontraktor (Dr WIP / Cr Hutang Subkon)', 47, 50, true
WHERE NOT EXISTS (SELECT 1 FROM public.fiscal_config WHERE rule_code = 'SUBCON_INVOICE');

INSERT INTO public.fiscal_config (rule_code, rule_name, debit_account_id, credit_account_id, is_active)
SELECT 'SUBCON_INVOICE_PAY', 'Pembayaran Invoice Subkon (Dr Hutang Subkon / Cr Kas-Bank)', 50, 41, true
WHERE NOT EXISTS (SELECT 1 FROM public.fiscal_config WHERE rule_code = 'SUBCON_INVOICE_PAY');

INSERT INTO public.fiscal_config (rule_code, rule_name, debit_account_id, credit_account_id, is_active)
SELECT 'SUBCON_RETENTION_LIAB', 'Hutang Retensi Subkontraktor (Dr WIP / Cr Retensi Subkon)', 47, 51, true
WHERE NOT EXISTS (SELECT 1 FROM public.fiscal_config WHERE rule_code = 'SUBCON_RETENTION_LIAB');
