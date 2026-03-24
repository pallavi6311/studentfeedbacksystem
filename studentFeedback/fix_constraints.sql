USE students_feedback_db;

-- Remove rating constraint and allow NULL
ALTER TABLE feedback_responses MODIFY rating INT NULL;

-- Remove check constraint if exists
ALTER TABLE feedback_responses DROP CHECK `feedback_responses.rating`;
