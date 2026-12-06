-- Add account ownership to conversations in an existing Saha+ installation.
-- Requires the User module's `user` table and ai_conversation to exist.
-- Existing conversations remain unassigned (user_id NULL); new exchanges are linked.
SET NAMES utf8mb4;
USE saha_plus;

ALTER TABLE ai_conversation
    ADD COLUMN user_id INT UNSIGNED NULL AFTER id,
    ADD KEY idx_conversation_user_created (user_id, created_at, id),
    ADD CONSTRAINT fk_conversation_user FOREIGN KEY (user_id) REFERENCES user (id)
        ON UPDATE CASCADE ON DELETE CASCADE;
