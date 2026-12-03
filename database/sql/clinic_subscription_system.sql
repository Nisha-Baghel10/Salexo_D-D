-- =====================================================================
-- Clinic Registration, OTP, Plans, Subscriptions & Razorpay Payments
-- MySQL / MariaDB SQL equivalent of the 6 Laravel migrations
--   database/migrations/2026_11_20_000001 ... 000006
--
-- Use EITHER `php artisan migrate` (recommended) OR this file - not both.
-- If you run this file, the last block registers the migrations so that
-- `php artisan migrate` will not try to run them again.
-- Take a database backup before running.
-- =====================================================================

create table `plans` (`plan_id` bigint unsigned not null auto_increment primary key, `name` varchar(100) not null, `description` text null, `price` decimal(10, 2) not null, `start_date` date not null, `end_date` date not null, `duration_days` int unsigned not null, `iStatus` tinyint not null default '1' comment '1=Active, 0=Inactive', `isDelete` tinyint not null default '0', `strIP` varchar(45) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_general_ci';
alter table `plans` add index `plans_istatus_isdelete_end_date_index`(`iStatus`, `isDelete`, `end_date`);
alter table `clinic` add `is_verified` tinyint not null default '1' comment '1=Verified, 0=OTP pending', add `email_verified_at` timestamp null, add `registration_source` varchar(20) not null default 'admin' comment 'admin / self';
create table `clinic_otp_verifications` (`id` bigint unsigned not null auto_increment primary key, `clinic_id` bigint unsigned not null, `channel` varchar(20) not null default 'email', `destination` varchar(150) not null comment 'Email address or phone number the OTP was sent to', `purpose` varchar(30) not null default 'registration', `otp_hash` varchar(255) not null, `attempts` tinyint unsigned not null default '0', `expires_at` datetime not null, `verified_at` timestamp null, `strIP` varchar(45) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_general_ci';
alter table `clinic_otp_verifications` add index `clinic_otp_verifications_clinic_id_purpose_index`(`clinic_id`, `purpose`);
create table `clinic_subscriptions` (`subscription_id` bigint unsigned not null auto_increment primary key, `clinic_id` bigint unsigned not null, `plan_id` bigint unsigned null, `plan_name` varchar(100) not null comment 'Snapshot of the plan name at purchase time', `type` varchar(20) not null comment 'trial / new / renewal / manual / legacy', `amount` decimal(10, 2) not null default '0', `start_date` date null comment 'Filled when the subscription is activated', `end_date` date null, `duration_days` int unsigned not null default '0', `status` varchar(20) not null default 'pending_payment', `clinic_payment_id` bigint unsigned null, `created_by` bigint unsigned null comment 'users.id of the Super Admin for manual entries', `remarks` varchar(255) null, `activated_at` timestamp null, `cancelled_at` timestamp null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_general_ci';
alter table `clinic_subscriptions` add index `clinic_subscriptions_lookup_index`(`clinic_id`, `status`, `start_date`, `end_date`);
create table `clinic_payments` (`clinic_payment_id` bigint unsigned not null auto_increment primary key, `clinic_id` bigint unsigned not null, `plan_id` bigint unsigned not null, `subscription_id` bigint unsigned null, `is_renewal` tinyint(1) not null default '0', `amount` decimal(10, 2) not null, `currency` varchar(3) not null default 'INR', `razorpay_order_id` varchar(50) not null, `razorpay_payment_id` varchar(50) null, `razorpay_signature` varchar(255) null, `payment_method` varchar(30) null, `status` varchar(20) not null default 'created' comment 'created / paid / failed', `failure_reason` varchar(255) null, `billing_name` varchar(100) not null, `billing_email` varchar(150) not null, `billing_mobile` varchar(15) not null, `billing_clinic_name` varchar(150) not null, `billing_address` varchar(255) not null, `billing_city` varchar(100) null, `billing_state` varchar(100) null, `billing_pincode` varchar(10) null, `gst_number` varchar(20) null, `created_by` bigint unsigned null comment 'users.id who started the payment', `paid_at` timestamp null, `strIP` varchar(45) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_general_ci';
alter table `clinic_payments` add index `clinic_payments_clinic_id_status_index`(`clinic_id`, `status`);
alter table `clinic_payments` add unique `clinic_payments_razorpay_order_id_unique`(`razorpay_order_id`);
alter table `clinic_payments` add unique `clinic_payments_razorpay_payment_id_unique`(`razorpay_payment_id`);

-- ---------------------------------------------------------------------
-- Data: copy existing clinic.start_date / end_date into the history
-- as "legacy" subscriptions (14-day trials and Super Admin orders).
-- ---------------------------------------------------------------------
INSERT INTO `clinic_subscriptions`
    (`clinic_id`, `plan_id`, `plan_name`, `type`, `amount`, `start_date`, `end_date`,
     `duration_days`, `status`, `remarks`, `activated_at`, `created_at`, `updated_at`)
SELECT c.`clinic_id`,
       NULL,
       IF(IFNULL(o.`amount`, 0) > 0, 'Existing Plan', 'Free Trial'),
       'legacy',
       IFNULL(o.`amount`, 0),
       c.`start_date`,
       c.`end_date`,
       DATEDIFF(c.`end_date`, c.`start_date`) + 1,
       'active',
       'Imported from existing clinic start/end date',
       NOW(), NOW(), NOW()
FROM `clinic` c
LEFT JOIN `Clinic_order` o ON o.`Clinic_order_id` = c.`iorder_id`
WHERE c.`start_date` IS NOT NULL
  AND c.`end_date` IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `clinic_subscriptions` s
                  WHERE s.`clinic_id` = c.`clinic_id` AND s.`type` = 'legacy');

-- ---------------------------------------------------------------------
-- Mark the migrations as run (only needed when using this SQL file)
-- ---------------------------------------------------------------------
SET @batch = (SELECT IFNULL(MAX(`batch`), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('2026_11_20_000001_create_plans_table', @batch),
    ('2026_11_20_000002_add_registration_columns_to_clinic_table', @batch),
    ('2026_11_20_000003_create_clinic_otp_verifications_table', @batch),
    ('2026_11_20_000004_create_clinic_subscriptions_table', @batch),
    ('2026_11_20_000005_create_clinic_payments_table', @batch),
    ('2026_11_20_000006_import_existing_clinic_periods_into_subscriptions', @batch);
