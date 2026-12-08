---
name: regression-testing
description: Build risk-based regression test matrices for changes across PHP, ExtJS, CSS, API contracts, and PostgreSQL workflows.
---
# Regression Testing

Start from actual changed files and dependency map. Test the changed behavior plus likely neighboring consumers. Separate syntax, static, unit, contract, integration, browser, and database tests. Use exact environment and test data ownership. Prefer rollback transactions; never issue broad cleanup DELETE. Report commands, exit codes, evidence, and NOT_TESTED items. A syntax check alone cannot close a functional finding. Do not claim zero regression; state tested scope and residual risk.
