-- Existing databases only (fresh installs get the same result from schema.sql).
-- Run once: mysql -u root -p itsm_ticketing < migrations/2026-12-02-roles-and-groups.sql
USE itsm_ticketing;

-- 1) New roles: developer and consultant (existing roles are kept as they are).
ALTER TABLE users MODIFY role ENUM('employee','support','admin','developer','consultant') NOT NULL DEFAULT 'employee';

-- 2) New support groups: ERP / Applications, Cybersecurity/Network, IT Support, Consultants.
UPDATE support_groups SET name = 'ERP / Applications'    WHERE name = 'Applications / ERP';
UPDATE support_groups SET name = 'Cybersecurity/Network' WHERE name = 'Cybersecurity';
UPDATE support_groups SET name = 'Consultants'           WHERE name = 'Service Desk';
DELETE FROM support_groups WHERE name = 'Infrastructure & Network';
INSERT IGNORE INTO support_groups (name) VALUES ('IT Support');

-- 3) Move existing tickets to the new group names so the group dropdown still matches them.
UPDATE tickets SET assignment_group = 'ERP / Applications'    WHERE assignment_group = 'Applications / ERP';
UPDATE tickets SET assignment_group = 'Cybersecurity/Network' WHERE assignment_group IN ('Cybersecurity', 'Infrastructure & Network');
UPDATE tickets SET assignment_group = 'Consultants'           WHERE assignment_group = 'Service Desk';
