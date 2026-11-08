-- Record the local server time when a specialist accepts an assigned referral.
ALTER TABLE specialist_referrals
    ADD COLUMN accepted_at DATETIME NULL AFTER status;
