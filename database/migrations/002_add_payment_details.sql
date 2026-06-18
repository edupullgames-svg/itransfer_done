ALTER TABLE payments
ADD COLUMN sender_name VARCHAR(255) NULL AFTER payment_method,
ADD COLUMN sender_bank VARCHAR(255) NULL AFTER sender_name,
ADD COLUMN sender_account_number VARCHAR(255) NULL AFTER sender_bank;
