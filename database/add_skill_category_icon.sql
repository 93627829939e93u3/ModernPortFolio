-- Add icon column to skill_categories table
ALTER TABLE skill_categories ADD COLUMN icon VARCHAR(255) AFTER name;
