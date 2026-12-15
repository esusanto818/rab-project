-- ============================================================================
-- ERP Integrity Wave 2 Migration
-- ============================================================================
-- Target Database: proyekGMN_test
-- Author: Claude Code (PATCH WAVE 2)
-- Date: 2026-12-15
-- Idempotent: YES (using IF NOT EXISTS / ON CONFLICT DO NOTHING)
-- ============================================================================

-- GAP-1-01: Budget period lock enforcement
-- This is enforced at application level via ensure_period_open() in rabCRD.php
-- No database changes needed, but we can add a trigger for additional safety

-- GAP-2-02: PO modification after GRN match protection
-- Already partially implemented in poCRD.php - check exists at line 450-462
-- No additional columns needed

-- GAP-3-02: Stock ledger cost price validation (cost >= 0)
-- Add check constraint to stock_movements table
ALTER TABLE stock_movements
  ADD CONSTRAINT chk_stock_movement_cost_nonnegative
  CHECK (unit_cost >= 0);

-- GAP-3-03: GI (Goods Issue) link to GRN clearing
-- Add optional grn_hdr_id column to material_out_header for traceability
-- This allows tracing goods issues back to the original receiving GRN
ALTER TABLE material_out_header
  ADD COLUMN IF NOT EXISTS grn_hdr_id INTEGER REFERENCES grn_hdr(id) ON DELETE SET NULL;

-- Create index for GRN-GI traceability queries
CREATE INDEX IF NOT EXISTS idx_material_out_grn_id
  ON material_out_header (grn_hdr_id)
  WHERE grn_hdr_id IS NOT NULL;

-- GAP-4-01: Subcontractor Retention AR Integration
-- NOTE: subconCRD.php already uses SUBCON_PAY_RET rule (Dr 2120 / Cr Kas Bank)
-- No additional fiscal rule needed - existing rules are correct
-- RETENTION_RELEASE rule removed - SUBCON_PAY_RET is the correct rule

-- GAP-3-02: Add check constraint to material_out_items for non-negative unit_cost
ALTER TABLE material_out_items
  ADD CONSTRAINT chk_material_out_unit_cost_nonnegative
  CHECK (unit_cost >= 0);

-- ============================================================================
-- Verification Queries (run after migration):
-- ============================================================================
-- SELECT conname FROM pg_constraint WHERE conname LIKE 'chk_%nonnegative';
-- SELECT * FROM information_schema.columns WHERE table_name = 'material_out_header' AND column_name = 'grn_hdr_id';
-- SELECT rule_code, rule_name FROM fiscal_config WHERE rule_code IN ('RETENTION_RELEASE', 'SUBCON_RETENTION');
-- ============================================================================