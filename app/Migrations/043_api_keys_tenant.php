<?php

declare(strict_types=1);

/*
 * Bind each legacy Agent API v1 key to one business (docs/DECISIONS.md, D1).
 *
 * Existing keys keep tenant_id NULL and read no business data until an
 * operator binds them. Deleting the business deletes its keys.
 *
 * MySQL commits DDL before the migration checkpoint, so each step is safe to
 * resume after a process stops partway through.
 *
 * Down (the Migrator does not run it yet; CLAUDE.md rule 3):
 *   ALTER TABLE `api_keys` DROP FOREIGN KEY `api_keys_tenant_fk`;
 *   ALTER TABLE `api_keys` DROP KEY `api_keys_tenant_idx`;
 *   ALTER TABLE `api_keys` DROP COLUMN `tenant_id`;
 */
return [
    "SET @vb_api_key_tenant_sql = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'api_keys' AND column_name = 'tenant_id'), 'DO 0', 'ALTER TABLE `api_keys` ADD COLUMN `tenant_id` CHAR(26) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL AFTER `role`')",
    'PREPARE vb_api_key_tenant_stmt FROM @vb_api_key_tenant_sql',
    'EXECUTE vb_api_key_tenant_stmt',
    'DEALLOCATE PREPARE vb_api_key_tenant_stmt',
    "SET @vb_api_key_index_sql = IF(EXISTS(SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'api_keys' AND index_name = 'api_keys_tenant_idx'), 'DO 0', 'ALTER TABLE `api_keys` ADD KEY `api_keys_tenant_idx` (`tenant_id`)')",
    'PREPARE vb_api_key_index_stmt FROM @vb_api_key_index_sql',
    'EXECUTE vb_api_key_index_stmt',
    'DEALLOCATE PREPARE vb_api_key_index_stmt',
    "SET @vb_api_key_fk_sql = IF(EXISTS(SELECT 1 FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = 'api_keys' AND constraint_name = 'api_keys_tenant_fk'), 'DO 0', 'ALTER TABLE `api_keys` ADD CONSTRAINT `api_keys_tenant_fk` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE')",
    'PREPARE vb_api_key_fk_stmt FROM @vb_api_key_fk_sql',
    'EXECUTE vb_api_key_fk_stmt',
    'DEALLOCATE PREPARE vb_api_key_fk_stmt',
];
