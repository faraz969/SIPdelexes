-- Editable admission letter content + registrar interview/exam workflow.

ALTER TABLE `admission_form_defaults`
  ADD COLUMN `letter_content` LONGTEXT NULL AFTER `payment_reference_2`;

ALTER TABLE `admission_form_data`
  ADD COLUMN `letter_content_snapshot` LONGTEXT NULL AFTER `registrar_signature`;

ALTER TABLE `applications`
  ADD COLUMN `interview_scheduled_at` VARCHAR(255) NULL AFTER `registrar_reviewed_at`,
  ADD COLUMN `interview_details` TEXT NULL AFTER `interview_scheduled_at`,
  ADD COLUMN `examination_scheduled_at` VARCHAR(255) NULL AFTER `interview_details`,
  ADD COLUMN `examination_details` TEXT NULL AFTER `examination_scheduled_at`;

ALTER TABLE `applications`
  MODIFY COLUMN `registrar_status`
    ENUM('pending','interview_required','examination_required','approved','rejected')
    NOT NULL DEFAULT 'pending';
