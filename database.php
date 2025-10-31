<?php
require_once 'config.php';

function initDatabase($pdo) {
    $tables = [
        "users" => "
            CREATE TABLE IF NOT EXISTS users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                email VARCHAR(255) UNIQUE NOT NULL,
                phone VARCHAR(20),
                password_hash VARCHAR(255) NOT NULL,
                full_name VARCHAR(255) NOT NULL,
                kyc_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
                is_admin BOOLEAN DEFAULT FALSE,
                is_active BOOLEAN DEFAULT TRUE,
                two_factor_enabled BOOLEAN DEFAULT FALSE,
                two_factor_secret VARCHAR(255),
                referral_code VARCHAR(20) UNIQUE,
                last_login DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_email (email),
                INDEX idx_kyc_status (kyc_status),
                INDEX idx_referral_code (referral_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "wallets" => "
            CREATE TABLE IF NOT EXISTS wallets (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                wallet_type ENUM('hot', 'cold') DEFAULT 'hot',
                coin_symbol VARCHAR(10) NOT NULL,
                balance DECIMAL(20, 8) DEFAULT 0,
                reserved_balance DECIMAL(20, 8) DEFAULT 0,
                wallet_address VARCHAR(255) UNIQUE,
                private_key_encrypted VARCHAR(1024),
                public_key VARCHAR(255),
                is_primary BOOLEAN DEFAULT FALSE,
                status ENUM('active', 'frozen', 'deleted') DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_wallet (user_id, coin_symbol, wallet_type),
                INDEX idx_coin (coin_symbol),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "transactions" => "
            CREATE TABLE IF NOT EXISTS transactions (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                transaction_type ENUM('buy', 'sell', 'transfer', 'deposit', 'withdrawal') NOT NULL,
                from_wallet_id INT,
                to_wallet_id INT,
                from_coin VARCHAR(10),
                to_coin VARCHAR(10),
                from_amount DECIMAL(20, 8),
                to_amount DECIMAL(20, 8),
                exchange_rate DECIMAL(20, 8),
                fee DECIMAL(20, 8) DEFAULT 0,
                status ENUM('pending', 'confirmed', 'failed', 'cancelled') DEFAULT 'pending',
                tx_hash VARCHAR(255),
                reference_code VARCHAR(50) UNIQUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (from_wallet_id) REFERENCES wallets(id),
                FOREIGN KEY (to_wallet_id) REFERENCES wallets(id),
                INDEX idx_user (user_id),
                INDEX idx_status (status),
                INDEX idx_type (transaction_type),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "market_prices" => "
            CREATE TABLE IF NOT EXISTS market_prices (
                id INT PRIMARY KEY AUTO_INCREMENT,
                coin_id VARCHAR(100) NOT NULL,
                coin_symbol VARCHAR(10) NOT NULL,
                coin_name VARCHAR(100) NOT NULL,
                price DECIMAL(20, 2),
                market_cap DECIMAL(25, 2),
                volume_24h DECIMAL(25, 2),
                change_24h DECIMAL(8, 2),
                recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_symbol (coin_symbol),
                INDEX idx_recorded (recorded_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "fees" => "
            CREATE TABLE IF NOT EXISTS fees (
                id INT PRIMARY KEY AUTO_INCREMENT,
                fee_type ENUM('buy', 'sell', 'transfer', 'withdrawal') NOT NULL,
                from_coin VARCHAR(10),
                to_coin VARCHAR(10),
                percentage DECIMAL(8, 2),
                fixed_amount DECIMAL(20, 8),
                min_fee DECIMAL(20, 8),
                max_fee DECIMAL(20, 8),
                is_active BOOLEAN DEFAULT TRUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_type (fee_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "audit_logs" => "
            CREATE TABLE IF NOT EXISTS audit_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT,
                action VARCHAR(255) NOT NULL,
                entity_type VARCHAR(100),
                entity_id INT,
                old_values JSON,
                new_values JSON,
                ip_address VARCHAR(45),
                user_agent TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_user (user_id),
                INDEX idx_action (action),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "withdrawals" => "
            CREATE TABLE IF NOT EXISTS withdrawals (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                wallet_id INT NOT NULL,
                amount DECIMAL(20, 8) NOT NULL,
                fee DECIMAL(20, 8) DEFAULT 0,
                to_address VARCHAR(255) NOT NULL,
                tx_hash VARCHAR(255),
                status ENUM('pending', 'confirmed', 'failed', 'cancelled') DEFAULT 'pending',
                reference_code VARCHAR(50) UNIQUE,
                confirmed_at DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (wallet_id) REFERENCES wallets(id),
                INDEX idx_user (user_id),
                INDEX idx_status (status),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "deposits" => "
            CREATE TABLE IF NOT EXISTS deposits (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                wallet_id INT NOT NULL,
                amount DECIMAL(20, 8) NOT NULL,
                tx_hash VARCHAR(255) NOT NULL,
                from_address VARCHAR(255),
                status ENUM('pending', 'confirmed', 'failed', 'cancelled') DEFAULT 'pending',
                reference_code VARCHAR(50) UNIQUE,
                confirmed_at DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (wallet_id) REFERENCES wallets(id),
                INDEX idx_user (user_id),
                INDEX idx_status (status),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "referrals" => "
            CREATE TABLE IF NOT EXISTS referrals (
                id INT PRIMARY KEY AUTO_INCREMENT,
                referrer_id INT NOT NULL,
                referred_id INT NOT NULL,
                status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_referral (referrer_id, referred_id),
                INDEX idx_referrer (referrer_id),
                INDEX idx_referred (referred_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "referral_bonuses" => "
            CREATE TABLE IF NOT EXISTS referral_bonuses (
                id INT PRIMARY KEY AUTO_INCREMENT,
                referrer_id INT NOT NULL,
                referred_id INT NOT NULL,
                transaction_id INT,
                bonus_amount DECIMAL(20, 8) NOT NULL,
                status ENUM('pending', 'confirmed', 'withdrawn') DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (transaction_id) REFERENCES transactions(id),
                INDEX idx_referrer (referrer_id),
                INDEX idx_status (status),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "api_logs" => "
            CREATE TABLE IF NOT EXISTS api_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT,
                endpoint VARCHAR(255),
                method VARCHAR(10),
                status_code INT,
                response_time INT,
                ip_address VARCHAR(45),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_endpoint (endpoint),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "market_prices_timeseries" => "
            CREATE TABLE IF NOT EXISTS market_prices_timeseries (
                id BIGINT PRIMARY KEY AUTO_INCREMENT,
                coin_id VARCHAR(100) NOT NULL,
                coin_symbol VARCHAR(10) NOT NULL,
                coin_name VARCHAR(100) NOT NULL,
                price DECIMAL(20, 8),
                market_cap DECIMAL(25, 2),
                volume_24h DECIMAL(25, 2),
                change_24h DECIMAL(8, 2),
                recorded_at DATETIME NOT NULL,
                KEY idx_symbol_time (coin_symbol, recorded_at),
                KEY idx_recorded (recorded_at),
                KEY idx_coin_id (coin_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "user_trading_metrics" => "
            CREATE TABLE IF NOT EXISTS user_trading_metrics (
                id BIGINT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                transaction_type VARCHAR(50),
                amount DECIMAL(20, 8),
                fee DECIMAL(20, 8),
                coin_symbol VARCHAR(10),
                recorded_at DATETIME NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                KEY idx_user_time (user_id, recorded_at),
                KEY idx_recorded (recorded_at),
                KEY idx_type (transaction_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "backup_logs" => "
            CREATE TABLE IF NOT EXISTS backup_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                backup_type ENUM('daily', 'weekly', 'monthly', 'manual') DEFAULT 'manual',
                entity_type VARCHAR(50),
                entity_id INT,
                file_path VARCHAR(500),
                file_size BIGINT,
                status ENUM('completed', 'failed', 'verified') DEFAULT 'completed',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                KEY idx_entity_type (entity_type),
                KEY idx_created (created_at),
                KEY idx_backup_type (backup_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "replication_logs" => "
            CREATE TABLE IF NOT EXISTS replication_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                entity_type VARCHAR(50),
                entity_id INT,
                source_file VARCHAR(500),
                replica_file VARCHAR(500),
                status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                KEY idx_entity (entity_type, entity_id),
                KEY idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "backup_schedules" => "
            CREATE TABLE IF NOT EXISTS backup_schedules (
                id INT PRIMARY KEY AUTO_INCREMENT,
                backup_type ENUM('daily', 'weekly', 'monthly') NOT NULL,
                scheduled_time TIME,
                next_run DATETIME,
                last_run DATETIME,
                status ENUM('active', 'disabled', 'paused') DEFAULT 'active',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                KEY idx_status (status),
                KEY idx_next_run (next_run)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "backup_schedule_logs" => "
            CREATE TABLE IF NOT EXISTS backup_schedule_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                schedule_id INT NOT NULL,
                start_time DATETIME,
                end_time DATETIME,
                status ENUM('completed', 'failed', 'running') DEFAULT 'running',
                result VARCHAR(500),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (schedule_id) REFERENCES backup_schedules(id) ON DELETE CASCADE,
                KEY idx_schedule (schedule_id),
                KEY idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "kyc_applications" => "
            CREATE TABLE IF NOT EXISTS kyc_applications (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL UNIQUE,
                status ENUM('pending', 'approved', 'rejected', 'expired') DEFAULT 'pending',
                submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                approved_at DATETIME,
                rejected_at DATETIME,
                approved_by INT,
                rejected_by INT,
                rejection_reason TEXT,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (approved_by) REFERENCES users(id),
                FOREIGN KEY (rejected_by) REFERENCES users(id),
                KEY idx_status (status),
                KEY idx_submitted (submitted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "kyc_data" => "
            CREATE TABLE IF NOT EXISTS kyc_data (
                id INT PRIMARY KEY AUTO_INCREMENT,
                kyc_app_id INT NOT NULL,
                first_name VARCHAR(100),
                last_name VARCHAR(100),
                date_of_birth DATE,
                nationality VARCHAR(100),
                address VARCHAR(255),
                city VARCHAR(100),
                state VARCHAR(100),
                postal_code VARCHAR(20),
                country VARCHAR(100),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (kyc_app_id) REFERENCES kyc_applications(id) ON DELETE CASCADE,
                KEY idx_app_id (kyc_app_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "kyc_documents" => "
            CREATE TABLE IF NOT EXISTS kyc_documents (
                id INT PRIMARY KEY AUTO_INCREMENT,
                kyc_app_id INT NOT NULL,
                user_id INT NOT NULL,
                document_type VARCHAR(50),
                file_path VARCHAR(500),
                file_hash VARCHAR(64),
                file_size BIGINT,
                verification_status ENUM('pending', 'verified', 'rejected', 'expired') DEFAULT 'pending',
                verified_by INT,
                verified_at DATETIME,
                uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (kyc_app_id) REFERENCES kyc_applications(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (verified_by) REFERENCES users(id),
                KEY idx_app_id (kyc_app_id),
                KEY idx_user_id (user_id),
                KEY idx_document_type (document_type),
                KEY idx_status (verification_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "kyc_logs" => "
            CREATE TABLE IF NOT EXISTS kyc_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                kyc_app_id INT,
                action VARCHAR(100),
                status VARCHAR(50),
                notes TEXT,
                admin_id INT,
                logged_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (kyc_app_id) REFERENCES kyc_applications(id) ON DELETE SET NULL,
                FOREIGN KEY (admin_id) REFERENCES users(id),
                KEY idx_user (user_id),
                KEY idx_logged (logged_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "aml_reports" => "
            CREATE TABLE IF NOT EXISTS aml_reports (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                transaction_id INT,
                reason VARCHAR(255),
                evidence JSON,
                status ENUM('pending', 'under_review', 'resolved', 'dismissed') DEFAULT 'pending',
                resolved_by INT,
                resolution TEXT,
                reported_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                resolved_at DATETIME,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL,
                FOREIGN KEY (resolved_by) REFERENCES users(id),
                KEY idx_status (status),
                KEY idx_user (user_id),
                KEY idx_reported (reported_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "aml_freezes" => "
            CREATE TABLE IF NOT EXISTS aml_freezes (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                reason TEXT,
                frozen_by INT NOT NULL,
                frozen_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                unfrozen_at DATETIME,
                unfrozen_by INT,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (frozen_by) REFERENCES users(id),
                FOREIGN KEY (unfrozen_by) REFERENCES users(id),
                KEY idx_user (user_id),
                KEY idx_frozen (frozen_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "aml_watchlist" => "
            CREATE TABLE IF NOT EXISTS aml_watchlist (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                reason TEXT,
                added_by INT NOT NULL,
                added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                removed_at DATETIME,
                removed_by INT,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (added_by) REFERENCES users(id),
                FOREIGN KEY (removed_by) REFERENCES users(id),
                KEY idx_user (user_id),
                KEY idx_added (added_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "aml_logs" => "
            CREATE TABLE IF NOT EXISTS aml_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                action VARCHAR(100),
                details TEXT,
                admin_id INT,
                logged_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (admin_id) REFERENCES users(id),
                KEY idx_user (user_id),
                KEY idx_action (action),
                KEY idx_logged (logged_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "cft_blocks" => "
            CREATE TABLE IF NOT EXISTS cft_blocks (
                id INT PRIMARY KEY AUTO_INCREMENT,
                transaction_id INT NOT NULL,
                reason TEXT,
                blocked_by INT NOT NULL,
                blocked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
                FOREIGN KEY (blocked_by) REFERENCES users(id),
                KEY idx_transaction (transaction_id),
                KEY idx_blocked (blocked_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "cft_designated_list" => "
            CREATE TABLE IF NOT EXISTS cft_designated_list (
                id INT PRIMARY KEY AUTO_INCREMENT,
                name VARCHAR(255) NOT NULL UNIQUE,
                type ENUM('individual', 'organization', 'entity') DEFAULT 'entity',
                reason TEXT,
                added_by INT NOT NULL,
                added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                removed_at DATETIME,
                removed_by INT,
                FOREIGN KEY (added_by) REFERENCES users(id),
                FOREIGN KEY (removed_by) REFERENCES users(id),
                KEY idx_name (name),
                KEY idx_type (type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "cft_investigations" => "
            CREATE TABLE IF NOT EXISTS cft_investigations (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                reason TEXT,
                started_by INT NOT NULL,
                started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                closed_at DATETIME,
                closed_by INT,
                findings TEXT,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (started_by) REFERENCES users(id),
                FOREIGN KEY (closed_by) REFERENCES users(id),
                KEY idx_user (user_id),
                KEY idx_started (started_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "cft_logs" => "
            CREATE TABLE IF NOT EXISTS cft_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT,
                action VARCHAR(100),
                details TEXT,
                admin_id INT,
                logged_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (admin_id) REFERENCES users(id),
                KEY idx_user (user_id),
                KEY idx_action (action),
                KEY idx_logged (logged_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "trading_pairs" => "
            CREATE TABLE IF NOT EXISTS trading_pairs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                base_coin VARCHAR(10) NOT NULL,
                quote_coin VARCHAR(10) NOT NULL,
                min_amount DECIMAL(20, 8) DEFAULT 0.0001,
                max_amount DECIMAL(20, 8) DEFAULT 1000000,
                is_active BOOLEAN DEFAULT TRUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_pair (base_coin, quote_coin),
                INDEX idx_active (is_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "orders" => "
            CREATE TABLE IF NOT EXISTS orders (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                order_type ENUM('buy', 'sell') NOT NULL,
                base_coin VARCHAR(10) NOT NULL,
                quote_coin VARCHAR(10) NOT NULL,
                price DECIMAL(20, 8) NOT NULL,
                original_amount DECIMAL(20, 8) NOT NULL,
                filled_amount DECIMAL(20, 8) DEFAULT 0,
                remaining_amount DECIMAL(20, 8) NOT NULL,
                total_cost DECIMAL(20, 8),
                filled_total DECIMAL(20, 8) DEFAULT 0,
                status ENUM('pending', 'partial', 'filled', 'cancelled') DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_user (user_id),
                INDEX idx_type (order_type),
                INDEX idx_pair (base_coin, quote_coin),
                INDEX idx_status (status),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "trades" => "
            CREATE TABLE IF NOT EXISTS trades (
                id INT PRIMARY KEY AUTO_INCREMENT,
                buy_order_id INT NOT NULL,
                sell_order_id INT NOT NULL,
                buyer_id INT NOT NULL,
                seller_id INT NOT NULL,
                base_coin VARCHAR(10) NOT NULL,
                quote_coin VARCHAR(10) NOT NULL,
                price DECIMAL(20, 8) NOT NULL,
                amount DECIMAL(20, 8) NOT NULL,
                total DECIMAL(20, 8) NOT NULL,
                buyer_fee DECIMAL(20, 8) DEFAULT 0,
                seller_fee DECIMAL(20, 8) DEFAULT 0,
                status ENUM('completed', 'pending', 'failed') DEFAULT 'completed',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (buy_order_id) REFERENCES orders(id) ON DELETE CASCADE,
                FOREIGN KEY (sell_order_id) REFERENCES orders(id) ON DELETE CASCADE,
                FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_buyer (buyer_id),
                INDEX idx_seller (seller_id),
                INDEX idx_pair (base_coin, quote_coin),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ",
        
        "market_data" => "
            CREATE TABLE IF NOT EXISTS market_data (
                id INT PRIMARY KEY AUTO_INCREMENT,
                base_coin VARCHAR(10) NOT NULL,
                quote_coin VARCHAR(10) NOT NULL,
                last_price DECIMAL(20, 8),
                highest_24h DECIMAL(20, 8),
                lowest_24h DECIMAL(20, 8),
                volume_24h DECIMAL(20, 8) DEFAULT 0,
                bid DECIMAL(20, 8),
                ask DECIMAL(20, 8),
                recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_pair (base_coin, quote_coin),
                INDEX idx_recorded (recorded_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        "
    ];
    
    foreach ($tables as $name => $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            error_log("خطأ في إنشاء جدول $name: " . $e->getMessage());
        }
    }
}

initDatabase($pdo);
?>
