-- Add year and batch columns to users table if they don't exist
ALTER TABLE users
ADD COLUMN IF NOT EXISTS year VARCHAR(10) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS batch VARCHAR(10) DEFAULT NULL;