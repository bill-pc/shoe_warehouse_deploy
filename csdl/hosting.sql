CREATE TABLE demo_images (
    path text PRIMARY KEY,
    mime text NOT NULL,
    content text NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now()
);
-- Periodically remove scan images older than one day:
-- DELETE FROM demo_images WHERE path LIKE 'assets/img_temp/%' AND created_at < now() - interval '1 day';
