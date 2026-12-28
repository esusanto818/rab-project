# DEPLOYMENT_LOG_2026-12-28.md

## Timestamp
2026-12-28 17:44 WIB

## Backup
- Location: `/home/myadmin/backups/pre_deploy_20261228_174443`
- Database: `proyekGMN_pre_deploy.dump` (213M)
- Files: `proyekgmn_files_pre_deploy.tar.gz` (551M)

## Files Copied
All application code files excluding sensitive configs (`config.php`, `.env`, etc.) and uploads were copied from `/home/myadmin/proyekgmn-dev` to `/home/myadmin/proyekgmn`.

## Migration Results
- Migration `2026-12-25.live_remediation_package.sql` executed successfully on `proyekGMN`.
- 16 duplicate journal entries removed.

## Audit Results
- GL Balance: 0.00 (Balanced)

## Rollback Command
- Restore DB: `pg_restore -h 127.0.0.1 -p 5432 -U postgres -d proyekGMN -Fc /home/myadmin/backups/pre_deploy_20261228_174443/proyekGMN_pre_deploy.dump`
- Restore Files: `tar -xzf /home/myadmin/backups/pre_deploy_20261228_174443/proyekgmn_files_pre_deploy.tar.gz -C /home/myadmin/`
