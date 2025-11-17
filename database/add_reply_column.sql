-- Add reply_message column to messages table
-- Run this in phpMyAdmin to enable reply storage

ALTER TABLE messages 
ADD COLUMN reply_message TEXT AFTER message;
