<?php

declare(strict_types=1);

/**
 * Idempotent MySQL 8+ schema & baseline bootstrapper for POGI SKP Tracker Docker containers.
 *
 * Reads DB connection details strictly from environment variables.
 * Never drops existing databases or tables if `users` and `doctors` already exist.
 */

$host     = getenv('DB_HOST') ?: 'db';
$port     = (int) (getenv('DB_PORT') ?: 3306);
$database = getenv('DB_DATABASE') ?: 'pogi_skp_tracker';
$username = getenv('DB_USERNAME') ?: 'pogi';
$password = getenv('DB_PASSWORD') ?: '';
$seedDemo = in_array(strtolower((string) (getenv('APP_SEED_DEMO_DATA') ?: 'false')), ['1', 'true', 'yes', 'on'], true);

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_TIMEOUT => 5,
];

$sslCa = getenv('MYSQL_ATTR_SSL_CA') ?: '';
if ($sslCa !== '' && file_exists($sslCa) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
    $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
}

$pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, $options);
$quotedDb = str_replace('`', '``', $database);

try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$quotedDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (Throwable $e) {
    // Non-root DB users on managed databases may already have the database pre-created.
}

$pdo->exec("USE `{$quotedDb}`");

$existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
if (in_array('users', $existingTables, true) && in_array('doctors', $existingTables, true)) {
    fwrite(STDOUT, "[docker-bootstrap] Schema already present in `{$database}` — skipping initial DDL.\n");
    exit(0);
}

try {
    $pdo->exec("ALTER DATABASE `{$quotedDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (Throwable $e) {
    // Ignore if user lacks ALTER privilege on pre-provisioned managed DB.
}

fwrite(STDOUT, "[docker-bootstrap] Initializing base schema in `{$database}`...\n");

$tables = [
    "CREATE TABLE IF NOT EXISTS provinces (
        id VARCHAR(10) PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        region_island VARCHAR(50) NOT NULL,
        latitude DECIMAL(9,6) NULL,
        longitude DECIMAL(9,6) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS pogi_branches (
        id CHAR(36) PRIMARY KEY,
        province_id VARCHAR(10) NOT NULL,
        branch_code VARCHAR(30) NOT NULL UNIQUE,
        branch_name VARCHAR(150) NOT NULL,
        secretariat_address TEXT NULL,
        contact_email VARCHAR(150) NULL,
        contact_phone VARCHAR(30) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_branches_province (province_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS institutions (
        id CHAR(36) PRIMARY KEY,
        province_id VARCHAR(10) NOT NULL,
        branch_id CHAR(36) NULL,
        code VARCHAR(50) NULL UNIQUE,
        name VARCHAR(200) NOT NULL,
        institution_type VARCHAR(50) NOT NULL,
        hospital_class VARCHAR(10) NULL,
        address TEXT NULL,
        city VARCHAR(100) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_inst_province (province_id),
        INDEX idx_inst_branch (branch_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS users (
        id CHAR(36) PRIMARY KEY,
        role VARCHAR(64) NOT NULL,
        full_name VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        phone_number VARCHAR(30) NULL,
        password_hash VARCHAR(255) NOT NULL,
        branch_id CHAR(36) NULL,
        is_active BOOLEAN NOT NULL DEFAULT TRUE,
        account_status ENUM('ACTIVE', 'INACTIVE', 'BLOCK') NOT NULL DEFAULT 'ACTIVE',
        remember_token VARCHAR(100) NULL,
        email_verified_at TIMESTAMP NULL,
        last_login_at TIMESTAMP NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL,
        INDEX idx_users_role (role),
        INDEX idx_users_branch (branch_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS password_reset_tokens (
        email VARCHAR(255) PRIMARY KEY,
        token VARCHAR(255) NOT NULL,
        created_at TIMESTAMP NULL
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS sessions (
        id VARCHAR(255) PRIMARY KEY,
        user_id CHAR(36) NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        payload LONGTEXT NOT NULL,
        last_activity INT NOT NULL,
        INDEX idx_sessions_user_id (user_id),
        INDEX idx_sessions_last_activity (last_activity)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS cache (
        `key` VARCHAR(255) PRIMARY KEY,
        value MEDIUMTEXT NOT NULL,
        expiration INT NOT NULL
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS cache_locks (
        `key` VARCHAR(255) PRIMARY KEY,
        owner VARCHAR(255) NOT NULL,
        expiration INT NOT NULL
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS jobs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        queue VARCHAR(255) NOT NULL,
        payload LONGTEXT NOT NULL,
        attempts TINYINT UNSIGNED NOT NULL,
        reserved_at INT UNSIGNED NULL,
        available_at INT UNSIGNED NOT NULL,
        created_at INT UNSIGNED NOT NULL,
        INDEX idx_jobs_queue (queue)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS job_batches (
        id VARCHAR(255) PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        total_jobs INT NOT NULL,
        pending_jobs INT NOT NULL,
        failed_jobs INT NOT NULL,
        failed_job_ids LONGTEXT NOT NULL,
        options MEDIUMTEXT NULL,
        cancelled_at INT NULL,
        created_at INT NOT NULL,
        finished_at INT NULL
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS failed_jobs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        uuid VARCHAR(255) NOT NULL UNIQUE,
        connection TEXT NOT NULL,
        queue TEXT NOT NULL,
        payload LONGTEXT NOT NULL,
        exception LONGTEXT NOT NULL,
        failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS doctors (
        id CHAR(36) PRIMARY KEY,
        user_id CHAR(36) NULL,
        npa_pogi VARCHAR(50) NULL UNIQUE,
        full_name VARCHAR(200) NOT NULL,
        specialization_title VARCHAR(100) NOT NULL DEFAULT 'Sp.OG',
        nik_encrypted BLOB NULL,
        nik_hash VARCHAR(64) NULL,
        str_number VARCHAR(50) NOT NULL UNIQUE,
        sip_number VARCHAR(50) NULL,
        sip_expiry_date DATE NULL,
        email VARCHAR(150) NULL,
        whatsapp_number VARCHAR(30) NULL,
        branch_id CHAR(36) NOT NULL,
        province_id VARCHAR(10) NOT NULL,
        primary_institution_id CHAR(36) NULL,
        assigned_pic_id CHAR(36) NULL,
        plataran_sehat_username VARCHAR(100) NULL,
        plataran_sehat_pass_encrypted BLOB NULL,
        status ENUM('COMPLETE', 'INCOMPLETE', 'PENDING_REVIEW') NOT NULL DEFAULT 'INCOMPLETE',
        dashboard_updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        kemenkes_updated_at TIMESTAMP NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL,
        INDEX idx_doctors_user (user_id),
        INDEX idx_doctors_branch (branch_id),
        INDEX idx_doctors_province (province_id),
        INDEX idx_doctors_status (status)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS doctor_skp_periods (
        id CHAR(36) PRIMARY KEY,
        doctor_id CHAR(36) NOT NULL,
        cycle_number INT NOT NULL DEFAULT 1,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        target_total_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        target_pembelajaran_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        target_pelayanan_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        target_pengabdian_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        target_flexibility_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        achieved_pembelajaran_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        achieved_pelayanan_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        achieved_pengabdian_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        achieved_total_credits DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        is_active BOOLEAN NOT NULL DEFAULT TRUE,
        account_status ENUM('ACTIVE', 'INACTIVE', 'BLOCK') NOT NULL DEFAULT 'ACTIVE',
        is_completed BOOLEAN NOT NULL DEFAULT FALSE,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_periods_doctor (doctor_id),
        INDEX idx_periods_active (is_active)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS event_categories (
        id CHAR(36) PRIMARY KEY,
        name VARCHAR(150) NOT NULL UNIQUE,
        domain ENUM('PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN', 'PUBLIKASI_ILMIAH') NOT NULL,
        default_credit_value DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        description TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS skp_events (
        id CHAR(36) PRIMARY KEY,
        category_id CHAR(36) NOT NULL,
        title VARCHAR(250) NOT NULL,
        organizer VARCHAR(150) NOT NULL,
        event_date DATE NOT NULL,
        credit_value DECIMAL(5,2) NOT NULL,
        kemenkes_accreditation_number VARCHAR(100) NULL,
        plataran_sehat_course_id VARCHAR(100) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_events_category (category_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS skp_entries (
        id CHAR(36) PRIMARY KEY,
        doctor_id CHAR(36) NOT NULL,
        period_id CHAR(36) NOT NULL,
        event_id CHAR(36) NULL,
        category_id CHAR(36) NOT NULL,
        domain ENUM('PEMBELAJARAN', 'PELAYANAN', 'PENGABDIAN', 'PUBLIKASI_ILMIAH') NOT NULL,
        title VARCHAR(250) NOT NULL,
        activity_date DATE NOT NULL,
        credit_amount DECIMAL(5,2) NOT NULL,
        status ENUM('NOT_SUBMITTED', 'SUBMITTED', 'DONE', 'REJECTED') NOT NULL DEFAULT 'NOT_SUBMITTED',
        verified_by_user_id CHAR(36) NULL,
        verified_at TIMESTAMP NULL,
        rejection_reason TEXT NULL,
        kemenkes_log_reference VARCHAR(100) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_entries_doctor (doctor_id),
        INDEX idx_entries_period (period_id),
        INDEX idx_entries_status (status)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS doctor_documents (
        id CHAR(36) PRIMARY KEY,
        doctor_id CHAR(36) NOT NULL,
        skp_entry_id CHAR(36) NULL,
        document_type VARCHAR(50) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        google_drive_url TEXT NOT NULL,
        file_size_bytes BIGINT NULL,
        mime_type VARCHAR(100) DEFAULT 'application/pdf',
        storage_bucket VARCHAR(100) DEFAULT 'google-drive',
        storage_object_key VARCHAR(500) NULL,
        sha256_checksum CHAR(64) NULL,
        is_verified BOOLEAN NOT NULL DEFAULT FALSE,
        verified_by_user_id CHAR(36) NULL,
        verified_at TIMESTAMP NULL,
        uploaded_by_user_id CHAR(36) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        deleted_at TIMESTAMP NULL,
        INDEX idx_docs_doctor (doctor_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS monthly_cutoff_snapshots (
        id CHAR(36) PRIMARY KEY,
        period_year INT NOT NULL,
        period_month INT NOT NULL,
        cutoff_timestamp TIMESTAMP NOT NULL,
        total_doctors_monitored INT NOT NULL,
        total_complete_doctors INT NOT NULL,
        total_incomplete_doctors INT NOT NULL,
        total_skp_verified DECIMAL(10,2) NOT NULL,
        total_skp_pending DECIMAL(10,2) NOT NULL,
        pdf_storage_key VARCHAR(500) NOT NULL,
        pdf_sha256 CHAR(64) NOT NULL,
        pdf_file_size_bytes BIGINT NOT NULL,
        is_locked BOOLEAN NOT NULL DEFAULT TRUE,
        generated_by_user_id CHAR(36) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS monthly_doctor_cutoff_details (
        id CHAR(36) PRIMARY KEY,
        snapshot_id CHAR(36) NOT NULL,
        doctor_id CHAR(36) NOT NULL,
        branch_id CHAR(36) NOT NULL,
        total_achieved_credits DECIMAL(5,2) NOT NULL,
        status VARCHAR(50) NOT NULL,
        pembelajaran_credits DECIMAL(5,2) NOT NULL,
        pelayanan_credits DECIMAL(5,2) NOT NULL,
        pengabdian_credits DECIMAL(5,2) NOT NULL,
        INDEX idx_cutoff_snapshot (snapshot_id),
        INDEX idx_cutoff_doctor (doctor_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS wa_blast_campaigns (
        id CHAR(36) PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        trigger_type VARCHAR(50) NOT NULL,
        template_type VARCHAR(50) NOT NULL,
        message_template TEXT NOT NULL,
        target_filters JSON NULL,
        total_recipients INT NOT NULL DEFAULT 0,
        successful_sends INT NOT NULL DEFAULT 0,
        failed_sends INT NOT NULL DEFAULT 0,
        created_by_user_id CHAR(36) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS wa_message_queue (
        id CHAR(36) PRIMARY KEY,
        campaign_id CHAR(36) NULL,
        doctor_id CHAR(36) NOT NULL,
        recipient_phone VARCHAR(30) NOT NULL,
        recipient_name VARCHAR(200) NOT NULL,
        message_body TEXT NOT NULL,
        status VARCHAR(50) NOT NULL DEFAULT 'QUEUED',
        retry_count INT NOT NULL DEFAULT 0,
        jitter_ms INT NOT NULL DEFAULT 0,
        scheduled_at TIMESTAMP NOT NULL,
        sent_at TIMESTAMP NULL,
        failure_reason TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_queue_doctor (doctor_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS audit_logs (
        id CHAR(36) PRIMARY KEY,
        user_id CHAR(36) NULL,
        action VARCHAR(100) NOT NULL,
        entity_name VARCHAR(100) NOT NULL,
        entity_id CHAR(36) NOT NULL,
        old_values JSON NULL,
        new_values JSON NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_audit_user (user_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS verifier_performance_logs (
        id CHAR(36) PRIMARY KEY,
        verifier_user_id CHAR(36) NOT NULL,
        doctor_id CHAR(36) NULL,
        skp_entry_id CHAR(36) NULL,
        document_id CHAR(36) NULL,
        action_type VARCHAR(50) NOT NULL,
        turnaround_time_seconds INT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_perf_verifier (verifier_user_id)
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS skp_regulation_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        regulation_name VARCHAR(150) NOT NULL DEFAULT 'KMK HK.01.07/MENKES/1111/2026',
        target_total_credits DECIMAL(5,2) NOT NULL DEFAULT 160.00,
        pct_pelayanan DECIMAL(5,2) NOT NULL DEFAULT 60.00,
        target_pelayanan_credits DECIMAL(5,2) NOT NULL DEFAULT 96.00,
        pct_pembelajaran DECIMAL(5,2) NOT NULL DEFAULT 20.00,
        target_pembelajaran_credits DECIMAL(5,2) NOT NULL DEFAULT 32.00,
        pct_pengabdian DECIMAL(5,2) NOT NULL DEFAULT 2.00,
        target_pengabdian_credits DECIMAL(5,2) NOT NULL DEFAULT 3.20,
        description TEXT NULL,
        updated_by VARCHAR(100) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;",

    "CREATE TABLE IF NOT EXISTS migrations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL,
        batch INT NOT NULL
    ) ENGINE=InnoDB;",
];

foreach ($tables as $ddl) {
    $pdo->exec($ddl);
}

$pdo->exec("INSERT INTO skp_regulation_settings (id, regulation_name, target_total_credits, pct_pelayanan, target_pelayanan_credits, pct_pembelajaran, target_pembelajaran_credits, pct_pengabdian, target_pengabdian_credits, description, updated_by)
    VALUES (1, 'KMK No. HK.01.07/MENKES/1111/2026', 160.00, 60.00, 96.00, 20.00, 32.00, 2.00, 3.20, 'Standar resmi Kemenkes RI KMK No. HK.01.07/MENKES/1111/2026', 'SYSTEM')
    ON DUPLICATE KEY UPDATE id=id");

foreach ([
    '0001_01_01_000000_create_users_table',
    '0001_01_01_000001_create_cache_table',
    '0001_01_01_000002_create_jobs_table',
] as $baselineMigration) {
    $stmt = $pdo->prepare('SELECT 1 FROM migrations WHERE migration = ? LIMIT 1');
    $stmt->execute([$baselineMigration]);
    if (!$stmt->fetchColumn()) {
        $pdo->prepare('INSERT INTO migrations (migration, batch) VALUES (?, 1)')->execute([$baselineMigration]);
    }
}

$seedsPath = file_exists('/var/www/html/database/sql/seeds.sql')
    ? '/var/www/html/database/sql/seeds.sql'
    : dirname(__DIR__) . '/pogi-backend/database/sql/seeds.sql';
if (file_exists($seedsPath)) {
    $sqlContent = str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($seedsPath));

    if (!$seedDemo) {
        // Production clean boot: import only official 38 Provinces and 38 POGI Branches before section 3.
        $pos = strpos($sqlContent, '-- 3. SEED INSTITUTIONS');
        if ($pos !== false) {
            $sqlContent = substr($sqlContent, 0, $pos);
        }
        fwrite(STDOUT, "[docker-bootstrap] Loading clean geographic data (38 Provinces & 38 Branches)...\n");
    } else {
        fwrite(STDOUT, "[docker-bootstrap] APP_SEED_DEMO_DATA=true — loading full demonstration dataset...\n");
    }

    $lines = array_filter(explode("\n", $sqlContent), fn(string $line) => !str_starts_with(trim($line), '--'));
    $sqlContent = implode("\n", $lines);

    $sqlContent = preg_replace("/'([0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2})\+[0-9]{2}'/", "'$1'", $sqlContent);
    $sqlContent = preg_replace("/'\\\\x([0-9a-fA-F]+)'::bytea/", "UNHEX('$1')", $sqlContent);
    $sqlContent = preg_replace("/'0812'\\s*\\|\\|\\s*lpad\\(([^,]+),\\s*([^,]+),\\s*'([^']+)'\\)/", "CONCAT('0812', LPAD($1, $2, '$3'))", $sqlContent);
    $sqlContent = preg_replace_callback("/interval\s*'([0-9]+)\s*(day|days|hour|hours)'/i", function (array $m): string {
        $unit = stripos($m[2], 'hour') !== false ? 'HOUR' : 'DAY';
        return "INTERVAL {$m[1]} {$unit}";
    }, $sqlContent);
    $sqlContent = preg_replace("/REFRESH MATERIALIZED VIEW[^;]+;/i", '', $sqlContent);
    $sqlContent = preg_replace("/SET session_replication_role[^;]+;/i", '', $sqlContent);
    $sqlContent = preg_replace("/\b(BEGIN|COMMIT);/i", '', $sqlContent);
    $sqlContent = preg_replace("/ON CONFLICT\s*\([^)]+\)\s*DO NOTHING/i", 'ON DUPLICATE KEY UPDATE id=id', $sqlContent);
    $sqlContent = preg_replace_callback("/ON CONFLICT\s*\([^)]+\)\s*DO UPDATE SET\s*([^;]+);/i", function (array $m): string {
        $converted = preg_replace("/EXCLUDED\.([a-zA-Z0-9_]+)/", 'VALUES($1)', $m[1]);
        return 'ON DUPLICATE KEY UPDATE ' . $converted . ';';
    }, $sqlContent);

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
    foreach (array_filter(array_map('trim', explode(";\n", $sqlContent))) as $stmtSql) {
        $stmtSql = trim($stmtSql, " \t\n\r;");
        if ($stmtSql !== '') {
            $pdo->exec($stmtSql);
        }
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
}

fwrite(STDOUT, "[docker-bootstrap] Base database initialization complete.\n");
