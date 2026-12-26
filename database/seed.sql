-- Sports League Platform - example seed data
-- All names, contact details, bank details, links and figures below are
-- fictional placeholders. Import after database/schema.sql.
--
-- Demo accounts (change these passwords immediately on any shared server):
--   Administrator : admin        / Admin@12345
--   Publisher     : alex_morgan  / Publisher@12345   (approved)
--   Publisher     : jordan_lee   / Pending@12345     (waiting for approval)

SET NAMES utf8mb4;

INSERT INTO `users`
  (`id`, `username`, `email`, `password_hash`, `role`, `phone`, `social_url`, `status`, `remarks`, `last_login_at`, `last_ip`, `created_at`)
VALUES
  (1, 'admin', 'admin@example.com', '$2y$10$514D1GDGqycPpwkgVFNjEudxdfN.Tf3CCwPXN6TSYZfuAcXY8V1se', 'admin', '+1 555 0100', '', 'APPROVED', 'Platform administrator', NULL, NULL, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (2, 'alex_morgan', 'alex@example.com', '$2y$10$Cr71UqJYWcGJabZ8udc9MOU7Jc36s34UF/isztJodHvjTYZjrKCxW', 'publisher', '+1 555 0101', 'https://example.com/alex-sports', 'APPROVED', 'Approved example publisher', DATE_SUB(NOW(), INTERVAL 1 DAY), '192.0.2.10', DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (3, 'jordan_lee', 'jordan@example.com', '$2y$10$GoLbOB0DUCxMmrocyI3G8OVF95.j8f9B7brLt.SUrgzIjtEbN8dfG', 'publisher', '+1 555 0102', 'jordan.sports', 'PENDING', 'Waiting for approval', NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO `campaigns`
  (`id`, `title`, `slug`, `destination_url`, `image_url`, `category`, `status`, `created_at`)
VALUES
  (1, 'Weekend Football Roundup', 'weekend-football-roundup', 'https://example.com/campaigns/weekend-football-roundup', '', 'Football', 'ACTIVE', DATE_SUB(NOW(), INTERVAL 20 DAY)),
  (2, 'Grand Slam Tennis Highlights', 'grand-slam-tennis-highlights', 'https://example.com/campaigns/grand-slam-tennis-highlights', '', 'Tennis', 'ACTIVE', DATE_SUB(NOW(), INTERVAL 12 DAY)),
  (3, 'Marathon Season Preview', 'marathon-season-preview', 'https://example.com/campaigns/marathon-season-preview', '', 'Athletics', 'PAUSED', DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO `links` (`id`, `user_id`, `campaign_id`, `link_key`, `created_at`) VALUES
  (1, 2, 1, 'a1b2c3d4e5f6', DATE_SUB(NOW(), INTERVAL 10 DAY)),
  (2, 2, 2, 'b2c3d4e5f6a1', DATE_SUB(NOW(), INTERVAL 8 DAY));

INSERT INTO `link_reports`
  (`user_id`, `campaign_id`, `report_date`, `device`, `pageviews`, `valid_sessions`, `avg_session_seconds`, `bounce_rate`, `earnings`)
VALUES
  (2, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Mobile',  3100, 2700,  91.20, 0.4300, 12.40),
  (2, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Desktop',  900,  760, 150.00, 0.3010,  3.60),
  (2, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Mobile',  4200, 3650,  96.40, 0.4120, 16.80),
  (2, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Desktop', 1800, 1500, 142.30, 0.3350,  7.20),
  (2, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Mobile',  2600, 2100,  88.10, 0.4610, 10.40);

INSERT INTO `payments`
  (`user_id`, `amount`, `txn_date`, `txn_mode`, `txn_reference`, `txn_status`, `notes`)
VALUES
  (2, 25.00, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Bank transfer', 'EXAMPLE-REF-0001', 'PAID', 'Weekly payout'),
  (2, 15.00, CURDATE(), 'UPI', '', 'PENDING', 'Example pending payout');

INSERT INTO `bank_details`
  (`user_id`, `beneficiary_name`, `bank_name`, `account_number`, `ifsc_code`, `pan_number`, `bank_address`, `paytm_number`, `upi_id`, `pan_card_file`, `cheque_file`)
VALUES
  (2, 'Alex Morgan', 'Sample National Bank', '000123456789', 'EXAM0000123', 'ABCDE1234F', '123 Example Street, Sample City', '+1 555 0101', 'alex@example', NULL, NULL);

INSERT INTO `deductions` (`user_id`, `deduction_percent`) VALUES
  (2, 0);

INSERT INTO `messages` (`user_id`, `sender`, `body`, `is_read`, `created_at`) VALUES
  (2, 'publisher', 'Hello team, how do I add my payout details?', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (2, 'admin', 'Hi Alex, open Bank Details from the sidebar and fill in your preferred payout method.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO `contact_messages` (`name`, `email`, `message`, `created_at`) VALUES
  ('Sample Visitor', 'visitor@example.com', 'I would like to know more about the publisher programme.', DATE_SUB(NOW(), INTERVAL 3 DAY));
