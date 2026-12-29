USE portfolio1;

-- register.php inserts role 'new_client', which the original ENUM did not include.
-- This made registration fail in strict SQL mode. Add it (and make it the default).
ALTER TABLE users
    MODIFY COLUMN role ENUM('new_client','client','artist','admin')
    NOT NULL DEFAULT 'new_client';
