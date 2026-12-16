delimiter ;

create table if not exists mail_inbox (
    id varchar(36) primary key,
    message_id varchar(255) not null,
    subject text,
    from_address varchar(255),
    from_name text,
    received_at datetime
) ;

alter table mail_inbox
    convert to character set utf8mb4 collate utf8mb4_unicode_ci,
    modify message_id varchar(255) character set utf8mb4 collate utf8mb4_bin not null,
    modify subject text,
    modify from_name text,
    add column if not exists mailbox_key char(64) character set ascii collate ascii_bin null,
    add unique index if not exists mail_inbox_mailbox_message (mailbox_key, message_id),
    add index if not exists mail_inbox_from_address (from_address);


-- Add marked_as_done column to mail_inbox table if it doesn't exist
-- marked as done entries are keept in the table for reference
-- this allows tracking which emails have been processed without deleting them
alter table mail_inbox
    add column if not exists marked_as_done tinyint(1) default 0;