<?php
/* Migrated from reset_config.php - original logic kept as-is (exit/session/paths adapted for Laravel). */
/* Password-recovery configuration. Secrets are supplied through server/PHP environment variables. */
const PASSWORD_RESET_USERNAME = '';
const PR_CODE_TTL = 600;
const PR_COOLDOWN = 10;
const PR_MAX_TRIES = 5;
