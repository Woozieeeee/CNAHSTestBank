-- Migration: back-fill id_number from username
-- Run this in your MySQL console or via phpMyAdmin

UPDATE users
SET id_number = username
WHERE id_number IS NULL OR id_number = '';
