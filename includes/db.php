<?php

declare(strict_types=1);

function get_db_connection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $configPath = dirname(__DIR__) . '/config/database.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Database config not found.');
    }

    $config = require $configPath;

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options'] ?? []);

    ensure_database_schema($pdo);

    return $pdo;
}

function ensure_database_schema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $initialized = true;

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS inquiries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            company VARCHAR(255) NOT NULL DEFAULT "",
            plan_key VARCHAR(50) NULL,
            plan VARCHAR(100) NOT NULL,
            meeting_date DATE NOT NULL,
            meeting_time TIME NOT NULL,
            status ENUM("New", "Replied", "Resolved") NOT NULL DEFAULT "New",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_inquiries_user_id (user_id),
            INDEX idx_inquiries_plan_key (plan_key),
            INDEX idx_inquiries_created_at (created_at),
            INDEX idx_inquiries_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    if ($pdo->query("SHOW COLUMNS FROM inquiries LIKE 'user_id'")->fetch() === false) {
        $pdo->exec('ALTER TABLE inquiries ADD COLUMN user_id INT NULL AFTER id');
    }
    if ($pdo->query("SHOW COLUMNS FROM inquiries LIKE 'plan_key'")->fetch() === false) {
        $pdo->exec('ALTER TABLE inquiries ADD COLUMN plan_key VARCHAR(50) NULL AFTER company');
    }
    if ($pdo->query("SHOW COLUMNS FROM inquiries LIKE 'status'")->fetch() === false) {
        $pdo->exec('ALTER TABLE inquiries ADD COLUMN status ENUM("New", "Replied", "Resolved") NOT NULL DEFAULT "New" AFTER meeting_time');
        $pdo->exec('ALTER TABLE inquiries ADD INDEX idx_inquiries_status (status)');
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS inquiry_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            inquiry_id INT NOT NULL,
            sender ENUM("client", "admin") NOT NULL DEFAULT "client",
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_inquiry_messages_inquiry_id (inquiry_id),
            CONSTRAINT fk_inquiry_messages_inquiry
                FOREIGN KEY (inquiry_id) REFERENCES inquiries(id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_code VARCHAR(32) NOT NULL UNIQUE,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM("user", "admin") NOT NULL DEFAULT "user",
            phone VARCHAR(30) NOT NULL DEFAULT "",
            company VARCHAR(255) NOT NULL DEFAULT "",
            status ENUM("Active", "Inactive") NOT NULL DEFAULT "Active",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_users_role (role),
            INDEX idx_users_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS plans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            plan_key VARCHAR(50) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            best_for VARCHAR(255) NOT NULL DEFAULT "",
            description TEXT NOT NULL,
            price VARCHAR(60) NOT NULL,
            billing VARCHAR(60) NOT NULL,
            monthly VARCHAR(60) NOT NULL DEFAULT "",
            delivery VARCHAR(80) NOT NULL DEFAULT "Scoped on a call",
            tokens_label VARCHAR(80) NOT NULL DEFAULT "Project: No tokens",
            features_json TEXT NOT NULL,
            popular TINYINT(1) NOT NULL DEFAULT 0,
            buyable TINYINT(1) NOT NULL DEFAULT 1,
            cta_label VARCHAR(60) NOT NULL DEFAULT "Choose Plan",
            is_agent TINYINT(1) NOT NULL DEFAULT 0,
            token_limit INT NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS user_agents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            plan_key VARCHAR(50) NOT NULL,
            agent_name VARCHAR(150) NOT NULL,
            tier_label VARCHAR(150) NOT NULL DEFAULT "",
            next_billing VARCHAR(80) NOT NULL DEFAULT "One-time setup",
            billing_note VARCHAR(100) NOT NULL DEFAULT "No recurring fee",
            api_used INT NOT NULL DEFAULT 0,
            api_limit INT NOT NULL DEFAULT 0,
            status ENUM("live", "building", "terminated") NOT NULL DEFAULT "live",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_agents_user_id (user_id),
            INDEX idx_user_agents_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            reference VARCHAR(32) NOT NULL UNIQUE,
            order_no VARCHAR(32) NOT NULL DEFAULT "",
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(30) NOT NULL DEFAULT "",
            package_key VARCHAR(50) NOT NULL,
            package_name VARCHAR(100) NOT NULL,
            agent_name VARCHAR(150) NOT NULL DEFAULT "",
            price_label VARCHAR(100) NOT NULL,
            payment_method VARCHAR(100) NOT NULL,
            eta VARCHAR(50) NOT NULL DEFAULT "",
            status VARCHAR(30) NOT NULL DEFAULT "pending",
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_payments_user_id (user_id),
            INDEX idx_payments_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    // Safe column migrations for pre-existing payments tables
    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'phone'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN phone VARCHAR(30) NOT NULL DEFAULT "" AFTER email');
    }
    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'user_id'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN user_id INT NULL AFTER id');
        $pdo->exec('ALTER TABLE payments ADD INDEX idx_payments_user_id (user_id)');
    }
    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'agent_name'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN agent_name VARCHAR(150) NOT NULL DEFAULT "" AFTER package_name');
    }
    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'eta'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN eta VARCHAR(50) NOT NULL DEFAULT "" AFTER payment_method');
    }
    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'order_no'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN order_no VARCHAR(32) NOT NULL DEFAULT "" AFTER reference');
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS order_activity (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            message VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_order_activity_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    seed_initial_data($pdo);
    ensure_foreign_keys($pdo);
}

function ensure_foreign_keys(PDO $pdo): void
{
    // Backfill inquiries.user_id and inquiries.plan_key from existing users & plans
    $pdo->exec(
        'UPDATE inquiries i
         INNER JOIN users u ON LOWER(u.email) = LOWER(i.email)
         SET i.user_id = u.id
         WHERE i.user_id IS NULL'
    );
    $pdo->exec(
        'UPDATE inquiries i
         INNER JOIN plans p ON (LOWER(p.plan_key) = LOWER(i.plan) OR LOWER(p.name) = LOWER(i.plan))
         SET i.plan_key = p.plan_key
         WHERE i.plan_key IS NULL'
    );

    $indexes = [
        ['user_agents', 'idx_user_agents_plan_key', 'plan_key'],
        ['payments', 'idx_payments_package_key', 'package_key'],
        ['inquiries', 'idx_inquiries_user_id', 'user_id'],
        ['inquiries', 'idx_inquiries_plan_key', 'plan_key'],
    ];
    foreach ($indexes as [$table, $indexName, $column]) {
        $chk = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $chk->execute([$table, $indexName]);
        if ((int) $chk->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` (`{$column}`)");
        }
    }

    $fks = [
        ['user_agents', 'fk_user_agents_user', 'user_id', 'users', 'id', 'CASCADE', 'CASCADE'],
        ['user_agents', 'fk_user_agents_plan', 'plan_key', 'plans', 'plan_key', 'RESTRICT', 'CASCADE'],
        ['payments', 'fk_payments_user', 'user_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ['payments', 'fk_payments_plan', 'package_key', 'plans', 'plan_key', 'RESTRICT', 'CASCADE'],
        ['order_activity', 'fk_order_activity_user', 'user_id', 'users', 'id', 'CASCADE', 'CASCADE'],
        ['inquiries', 'fk_inquiries_user', 'user_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ['inquiries', 'fk_inquiries_plan', 'plan_key', 'plans', 'plan_key', 'SET NULL', 'CASCADE'],
        ['inquiry_messages', 'fk_inquiry_messages_inquiry', 'inquiry_id', 'inquiries', 'id', 'CASCADE', 'CASCADE'],
    ];

    $fkChk = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?'
    );
    foreach ($fks as [$table, $name, $col, $refTable, $refCol, $onDelete, $onUpdate]) {
        $fkChk->execute([$table, $name]);
        if ((int) $fkChk->fetchColumn() === 0) {
            $pdo->exec(
                "ALTER TABLE `{$table}`
                 ADD CONSTRAINT `{$name}`
                 FOREIGN KEY (`{$col}`) REFERENCES `{$refTable}`(`{$refCol}`)
                 ON DELETE {$onDelete} ON UPDATE {$onUpdate}"
            );
        }
    }
}

function seed_initial_data(PDO $pdo): void
{
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        $hash = '$2y$12$.yvYdm.nr0zttCu2P3DmyecXEL3F3Ueu8HTrriuD1l0NiJo/GOdpW'; // reka123
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO users (id, user_code, name, email, password_hash, role, phone, company, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seedUsers = [
            [1, 'ADM-2026-001', 'reka.ai Admin', 'admin@reka.com', $hash, 'admin', '+60 3-2000 8800', 'reka.ai Sdn Bhd', 'Active', '2026-10-01 09:00:00'],
            [2, 'USR-2026-001', 'Ahmad Razak', 'ahmad@kopico.my', $hash, 'user', '+60 12-345 6789', 'Kopi & Co Sdn Bhd', 'Active', '2026-10-28 10:15:00'],
            [3, 'USR-2026-002', 'Siti Nurhaliza', 'siti@klinikharmoni.my', $hash, 'user', '+60 13-882 1409', 'Klinik Harmoni', 'Active', '2026-11-12 11:30:00'],
            [4, 'USR-2026-003', 'Daniel Tan', 'daniel@apexlog.my', $hash, 'user', '+60 16-441 9023', 'Apex Logistics Sdn Bhd', 'Active', '2026-11-29 14:20:00'],
            [5, 'USR-2026-004', 'Mei Ling Wong', 'meiling@bloomstudio.my', $hash, 'user', '+60 19-203 5518', 'Bloom Studio', 'Active', '2026-12-08 16:00:00'],
            [6, 'USR-2026-005', 'Farid Kamil', 'farid@warungdigital.my', $hash, 'user', '+60 11-774 3310', 'Warung Digital Enterprise', 'Inactive', '2026-12-16 09:45:00'],
            [7, 'USR-2026-006', 'Nurul Huda', 'huda@sentosacare.my', $hash, 'user', '+60 17-619 8842', 'Sentosa Care Pharmacy', 'Inactive', '2026-12-19 13:10:00'],
        ];
        foreach ($seedUsers as $row) {
            $stmt->execute($row);
        }
    }

    $planCount = (int) $pdo->query('SELECT COUNT(*) FROM plans')->fetchColumn();
    if ($planCount === 0) {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO plans (plan_key, name, best_for, description, price, billing, monthly, delivery, tokens_label, features_json, popular, buyable, cta_label, is_agent, token_limit, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seedPlans = [
            ['starter', 'Starter', 'One-off fixes, landing pages and small scripts', 'Fast, on-demand custom scripts, bug fixes, landing pages, or small feature builds tailored to your request.', 'RM 800', 'per project', '', '3-5 working days', 'Project: No tokens', json_encode(['Custom web pages, scripts & automation helpers', 'API integrations, form handlers & UI fixes', 'Clean, documented source code delivered fast', '2 revision rounds until it works as needed']), 0, 1, 'Choose Starter', 0, 0, 1],
            ['plus', 'Plus', 'Answering WhatsApp customers 24/7 or extracting invoices', 'A production-ready AI agent for Customer Support (24/7 WhatsApp/Web), Invoice & Document Extraction, or Sales Follow-up.', 'RM 1,500', 'one-time setup', '', 'About 2 weeks', '1,000 tokens / month', json_encode(['1 dedicated agent (Support, Invoice or Sales)', 'Claude, Gemini & GPT routing per task', 'WhatsApp, Email, CRM or Sheet integration', '30 days of post-launch tuning included']), 0, 1, 'Choose Plus', 1, 1000, 2],
            ['premium', 'Premium', 'An assistant that knows your SOPs and automates 2 workflows', 'A ready-to-deploy AI solution that automates everyday business tasks, answers company-specific questions and improves operational efficiency.', 'RM 4,500', 'setup', '+ RM 600/month', '3-4 weeks', '5,000 tokens / month', json_encode(['AI trained on your company documents and SOPs', 'One personalised agent for a specific business function', 'Up to 2 automated business workflows', 'Claude, Gemini & GPT routing per task', 'Ongoing monitoring with a monthly performance report']), 1, 1, 'Choose Premium', 1, 5000, 3],
            ['custom', 'Custom', 'Complex automation across several systems', 'Multi-agent workflows custom-engineered around your proprietary rules, internal databases, and APIs.', 'From RM 9,500', 'setup', '+ RM 1,200/month', 'Scoped on a call', '10,000 tokens / month', json_encode(['Multi-step autonomous agent orchestration', 'Custom ERP, SQL & internal API tool calls', 'Company documents, SOPs and databases connected for context-aware answers', 'Personalised AI memory']), 0, 0, 'Book a call', 1, 10000, 4],
        ];
        foreach ($seedPlans as $row) {
            $stmt->execute($row);
        }
    }

    $agentCount = (int) $pdo->query('SELECT COUNT(*) FROM user_agents')->fetchColumn();
    if ($agentCount === 0) {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO user_agents (id, user_id, plan_key, agent_name, tier_label, next_billing, billing_note, api_used, api_limit, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seedAgents = [
            [1, 2, 'premium', '24/7 Customer Support Bot', 'Premium · WhatsApp & Web', '15 Jan 2027', 'RM 600 / month', 1842, 5000, 'live'],
            [2, 2, 'plus', 'Lead Qualification Assistant', 'Plus · Web Form & CRM', 'One-time setup', 'No recurring fee', 350, 1000, 'live'],
            [3, 3, 'plus', 'WhatsApp Booking Assistant', 'Plus · WhatsApp', 'One-time setup', 'No recurring fee', 350, 1000, 'live'],
            [4, 4, 'custom', 'Multi-Agent ERP & Invoice Orchestrator', 'Custom · ERP & SQL', '01 Feb 2027', 'RM 1,200 / month', 6200, 10000, 'live'],
            [5, 5, 'starter', 'Lead Qualification Helper', 'Starter · Web Form', 'One-time setup', 'No recurring fee', 0, 0, 'live'],
            [6, 6, 'plus', 'WhatsApp Menu Bot', 'Plus · WhatsApp', 'One-time setup', 'No recurring fee', 180, 1000, 'building'],
        ];
        foreach ($seedAgents as $row) {
            $stmt->execute($row);
        }
    }

    $paymentCount = (int) $pdo->query('SELECT COUNT(*) FROM payments WHERE user_id IS NOT NULL')->fetchColumn();
    if ($paymentCount === 0) {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO payments (user_id, reference, order_no, name, email, phone, package_key, package_name, agent_name, price_label, payment_method, eta, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seedPayments = [
            [2, 'REKA-20261219-A7D3E9', '#REKA-2026-1042', 'Ahmad Razak', 'ahmad@kopico.my', '+60 12-345 6789', 'premium', 'Premium', 'WhatsApp Booking Assistant', 'RM 4,500 setup + RM 600/month', 'FPX Online Banking', '24 Dec 2026', 'in_progress', '2026-12-19 10:00:00'],
            [2, 'REKA-20261216-4A91B2', '#REKA-2026-1039', 'Ahmad Razak', 'ahmad@kopico.my', '+60 12-345 6789', 'plus', 'Plus', 'Invoice & Receipt Extractor', 'RM 1,500 one-time setup', 'Credit / Debit Card', '29 Dec 2026', 'accepted', '2026-12-16 14:30:00'],
            [3, 'REKA-20261112-8C21D4', '', 'Siti Nurhaliza', 'siti@klinikharmoni.my', '+60 13-882 1409', 'plus', 'Plus', 'WhatsApp Booking Assistant', 'RM 1,500 one-time setup', 'FPX Online Banking', '26 Nov 2026', 'delivered', '2026-11-12 11:45:00'],
            [4, 'REKA-20261129-5E77A1', '', 'Daniel Tan', 'daniel@apexlog.my', '+60 16-441 9023', 'custom', 'Custom', 'Multi-Agent ERP & Invoice Orchestrator', 'From RM 9,500 setup + RM 1,200/month', 'Scoped on call', '20 Dec 2026', 'delivered', '2026-11-29 15:00:00'],
        ];
        foreach ($seedPayments as $row) {
            $stmt->execute($row);
        }
    }

    // Restore original order numbers for Ahmad's active orders on existing databases
    $orderNoFix = $pdo->prepare("UPDATE payments SET order_no = ? WHERE reference = ? AND user_id = 2 AND order_no = ''");
    $orderNoFix->execute(['#REKA-2026-1042', 'REKA-20261219-A7D3E9']);
    $orderNoFix->execute(['#REKA-2026-1039', 'REKA-20261216-4A91B2']);

    $activityCount = (int) $pdo->query('SELECT COUNT(*) FROM order_activity')->fetchColumn();
    if ($activityCount === 0) {
        $stmt = $pdo->prepare('INSERT INTO order_activity (user_id, message, created_at) VALUES (?, ?, ?)');
        $seedActivity = [
            [2, 'Order #REKA-2026-1042 moved to In progress', '2026-12-20 01:00:00'],
            [2, 'New message about WhatsApp Booking Assistant', '2026-12-19 16:15:00'],
            [2, 'Order #REKA-2026-1039 was accepted', '2026-12-17 09:00:00'],
            [2, 'Payment received for Invoice & Receipt Extractor', '2026-12-16 14:30:00'],
            [2, '24/7 Customer Support Bot was delivered', '2026-12-08 10:00:00'],
        ];
        foreach ($seedActivity as $row) {
            $stmt->execute($row);
        }
    }

    $msgCount = (int) $pdo->query('SELECT COUNT(*) FROM inquiry_messages')->fetchColumn();
    if ($msgCount === 0) {
        $inqStmt = $pdo->prepare(
            'INSERT IGNORE INTO inquiries (id, name, email, company, plan, meeting_date, meeting_time, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seedInquiries = [
            [2, 'Ahmad Razak', 'ahmad@kopico.my', 'Kopi & Co Sdn Bhd', 'Premium', '2026-12-22', '10:00:00', 'New', '2026-12-19 15:20:00'],
            [3, 'Siti Nurhaliza', 'siti@klinikharmoni.my', 'Klinik Harmoni', 'Plus', '2026-12-23', '14:30:00', 'Replied', '2026-12-18 11:05:00'],
            [4, 'Daniel Tan', 'daniel@apexlog.my', 'Apex Logistics Sdn Bhd', 'Custom', '2026-12-26', '09:30:00', 'New', '2026-12-19 18:45:00'],
            [5, 'Mei Ling Wong', 'meiling@bloomstudio.my', 'Bloom Studio', 'Starter', '2026-12-21', '16:00:00', 'Resolved', '2026-12-15 10:15:00'],
            [6, 'Farid Kamil', 'farid@warungdigital.my', 'Warung Digital Enterprise', 'Plus', '2026-12-27', '11:00:00', 'New', '2026-12-20 00:40:00'],
        ];
        foreach ($seedInquiries as $row) {
            $inqStmt->execute($row);
        }

        $msgStmt = $pdo->prepare(
            'INSERT IGNORE INTO inquiry_messages (id, inquiry_id, sender, message, created_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $seedMessages = [
            [1, 2, 'client', 'Hi team, we want an AI assistant trained on our SOPs to automate WhatsApp bookings and daily inventory updates. Can we discuss during the call?', '2026-12-19 15:20:00'],
            [2, 2, 'client', 'We currently handle around 300 messages a day across two outlets.', '2026-12-19 15:22:00'],
            [3, 3, 'client', 'Hello! Looking for a Plus agent to confirm clinic appointments via WhatsApp and sync with Google Sheets.', '2026-12-18 11:05:00'],
            [4, 3, 'admin', 'Hi Siti, thanks for reaching out! Plus supports WhatsApp and Google Sheets out of the box. I have sent a calendar invite for 23 Dec at 2:30 PM.', '2026-12-18 13:10:00'],
            [5, 4, 'client', 'We need a multi-agent workflow connected to our internal SQL ERP to reconcile supplier invoices automatically.', '2026-12-19 18:45:00'],
            [6, 5, 'client', 'Could you build a simple landing page with a lead capture form connected to email?', '2026-12-15 10:15:00'],
            [7, 5, 'admin', 'Hi Mei Ling, yes — Starter covers that within 3-5 working days. Proposal sent and confirmed!', '2026-12-15 14:00:00'],
            [8, 6, 'client', 'Hi, interested in the Plus plan for automated WhatsApp menu replies for our catering business.', '2026-12-20 00:40:00'],
        ];
        foreach ($seedMessages as $row) {
            $msgStmt->execute($row);
        }
    }
}

function get_db_plans(PDO $pdo): array
{
    $rows = $pdo->query('SELECT * FROM plans ORDER BY sort_order ASC, id ASC')->fetchAll();
    $packages = [];
    foreach ($rows as $row) {
        $features = json_decode((string) $row['features_json'], true);
        if (!is_array($features)) {
            $features = [];
        }
        $priceLabel = trim($row['price'] . ' ' . $row['billing'] . ($row['monthly'] !== '' ? ' ' . $row['monthly'] : ''));
        $packages[$row['plan_key']] = [
            'id'           => (int) $row['id'],
            'key'          => (string) $row['plan_key'],
            'name'         => (string) $row['name'],
            'price'        => (string) $row['price'],
            'billing'      => (string) $row['billing'],
            'monthly'      => (string) $row['monthly'],
            'price_label'  => $priceLabel,
            'best_for'     => (string) $row['best_for'],
            'description'  => (string) $row['description'],
            'delivery'     => (string) $row['delivery'],
            'tokens'       => (string) $row['tokens_label'],
            'features'     => $features,
            'popular'      => (bool) $row['popular'],
            'buyable'      => (bool) $row['buyable'],
            'cta_label'    => (string) $row['cta_label'],
            'cta_href'     => 'src/user module/billing.php?package=' . rawurlencode((string) $row['plan_key']),
            'is_agent'     => (bool) $row['is_agent'],
            'token_limit'  => (int) $row['token_limit'],
        ];
    }
    return $packages;
}
