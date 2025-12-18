-- Migration script to update existing data structure
-- Run this AFTER setup_database.sql if you have existing data

USE `Db_jurnal`;

-- Create backup of existing proyek table if it exists
CREATE TABLE IF NOT EXISTS `proyek_backup` AS SELECT * FROM `proyek`;

-- Migrate data from old proyek table to new projects table
INSERT INTO `projects` (
    `project_name`, 
    `description`, 
    `location`, 
    `user_id`, 
    `estimated_budget`, 
    `start_date`, 
    `status`, 
    `created_at`
)
SELECT 
    `nama_proyek` as `project_name`,
    `deskripsi` as `description`,
    `lokasi` as `location`,
    `user_id`,
    `estimasi_biaya` as `estimated_budget`,
    `waktu_pelaksanaan` as `start_date`,
    CASE 
        WHEN `status` = 'menunggu_verifikasi' THEN 'pending_approval'
        WHEN `status` = 'disetujui' THEN 'approved'
        WHEN `status` = 'ditolak' THEN 'rejected'
        ELSE 'draft'
    END as `status`,
    NOW() as `created_at`
FROM `proyek` 
WHERE EXISTS (SELECT 1 FROM `proyek`);

-- Migrate documents from old structure to new project_documents table
INSERT INTO `project_documents` (
    `project_id`,
    `document_name`,
    `file_path`,
    `uploaded_by`,
    `upload_date`
)
SELECT 
    p.id as `project_id`,
    SUBSTRING_INDEX(p.dokumen, '/', -1) as `document_name`,
    p.dokumen as `file_path`,
    p.user_id as `uploaded_by`,
    NOW() as `upload_date`
FROM `proyek` p
WHERE p.dokumen IS NOT NULL AND p.dokumen != ''
AND EXISTS (SELECT 1 FROM `proyek` WHERE dokumen IS NOT NULL AND dokumen != '');

-- Update project status mapping
UPDATE `projects` SET 
    `status` = CASE 
        WHEN `status` = 'menunggu_verifikasi' THEN 'pending_approval'
        WHEN `status` = 'disetujui' THEN 'approved'
        WHEN `status` = 'ditolak' THEN 'rejected'
        ELSE 'draft'
    END;

-- Drop old tables after successful migration (uncomment when ready)
-- DROP TABLE IF EXISTS `proyek`;
-- DROP TABLE IF EXISTS `proyek_backup`;






