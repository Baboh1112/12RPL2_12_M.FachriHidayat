-- Add needs_revision status to existing projects table
-- Run this to add the new status option

USE `Db_jurnal`;

-- Add needs_revision to status enum
ALTER TABLE `projects` MODIFY COLUMN `status` enum('draft','pending_approval','approved','in_progress','completed','cancelled','rejected','needs_revision') NOT NULL DEFAULT 'draft';

-- If using old proyek table, add the status there too
ALTER TABLE `proyek` MODIFY COLUMN `status` enum('menunggu_verifikasi','disetujui','ditolak','perlu_revisi') NOT NULL DEFAULT 'menunggu_verifikasi';






