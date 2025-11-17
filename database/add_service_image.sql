-- Add image column to services table for Gemini AI generated images
ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon;
ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image;
ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt;

-- Create index for faster queries
CREATE INDEX idx_image ON services(image);
