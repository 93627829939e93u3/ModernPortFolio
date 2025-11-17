-- Portfolio Management System Database Schema
-- Complete MySQL Database Structure

CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portfolio_db;

-- ============================================
-- ADMIN & AUTHENTICATION
-- ============================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    profile_photo VARCHAR(255),
    totp_secret VARCHAR(255),
    totp_enabled TINYINT(1) DEFAULT 0,
    email_otp VARCHAR(10),
    email_otp_expiry DATETIME,
    last_login DATETIME,
    login_attempts INT DEFAULT 0,
    locked_until DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- ============================================
-- ABOUT SECTION
-- ============================================

CREATE TABLE about (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    tagline VARCHAR(500),
    summary TEXT,
    profile_photo VARCHAR(255),
    resume_file VARCHAR(255),
    phone VARCHAR(20),
    email VARCHAR(255),
    location VARCHAR(255),
    github_url VARCHAR(255),
    linkedin_url VARCHAR(255),
    twitter_url VARCHAR(255),
    instagram_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- SKILLS
-- ============================================

CREATE TABLE skill_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order (display_order)
) ENGINE=InnoDB;

CREATE TABLE skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    icon VARCHAR(255),
    proficiency INT DEFAULT 0,
    summary TEXT,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES skill_categories(id) ON DELETE CASCADE,
    INDEX idx_category (category_id),
    INDEX idx_order (display_order)
) ENGINE=InnoDB;

-- ============================================
-- SERVICES
-- ============================================

CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    icon VARCHAR(255),
    summary TEXT,
    description TEXT,
    price VARCHAR(100),
    duration VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
) ENGINE=InnoDB;

-- ============================================
-- APPOINTMENTS
-- ============================================

CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    tracking_id VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    preferred_date DATE NOT NULL,
    preferred_time TIME NOT NULL,
    contact_method ENUM('email', 'phone', 'whatsapp', 'zoom', 'meet') DEFAULT 'email',
    description TEXT,
    status ENUM('pending', 'approved', 'rejected', 'completed', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_date (preferred_date),
    INDEX idx_tracking (tracking_id)
) ENGINE=InnoDB;

-- ============================================
-- CERTIFICATES
-- ============================================

CREATE TABLE certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    institute VARCHAR(255) NOT NULL,
    issue_date DATE,
    certificate_file VARCHAR(255),
    thumbnail VARCHAR(255),
    description TEXT,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order (display_order)
) ENGINE=InnoDB;

-- ============================================
-- PROJECTS
-- ============================================

CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    category ENUM('frontend', 'backend', 'fullstack', 'ai_ml', 'mobile', 'other') DEFAULT 'other',
    summary TEXT,
    description TEXT,
    tech_stack TEXT,
    tags VARCHAR(500),
    thumbnail VARCHAR(255),
    live_url VARCHAR(255),
    github_url VARCHAR(255),
    download_url VARCHAR(255),
    project_path VARCHAR(255),
    readme_content TEXT,
    readme_file VARCHAR(255),
    views INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_slug (slug),
    INDEX idx_featured (is_featured),
    INDEX idx_views (views)
) ENGINE=InnoDB;

CREATE TABLE project_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    is_directory TINYINT(1) DEFAULT 0,
    parent_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_project (project_id),
    INDEX idx_path (file_path(255))
) ENGINE=InnoDB;

-- ============================================
-- MESSAGES & CONTACT
-- ============================================

CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(500),
    message TEXT NOT NULL,
    priority ENUM('low', 'normal', 'high', 'spam') DEFAULT 'normal',
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME,
    replied_at DATETIME,
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================
-- NEWSLETTER
-- ============================================

CREATE TABLE subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    name VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    verification_token VARCHAR(100),
    verified_at DATETIME,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME,
    INDEX idx_email (email),
    INDEX idx_active (is_active)
) ENGINE=InnoDB;

CREATE TABLE notifications_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    recipients_count INT DEFAULT 0,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_date (sent_at)
) ENGINE=InnoDB;

-- ============================================
-- ANALYTICS
-- ============================================

CREATE TABLE visits_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_url VARCHAR(500),
    page_type VARCHAR(50),
    project_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    referrer VARCHAR(500),
    country VARCHAR(100),
    city VARCHAR(100),
    device_type VARCHAR(50),
    browser VARCHAR(50),
    os VARCHAR(50),
    visit_date DATE,
    visit_time TIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (visit_date),
    INDEX idx_page (page_type),
    INDEX idx_project (project_id)
) ENGINE=InnoDB;

-- ============================================
-- CHATBOT
-- ============================================

CREATE TABLE chatbot_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100),
    user_message TEXT,
    bot_response TEXT,
    context_used TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================
-- SYSTEM SETTINGS
-- ============================================

CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50) DEFAULT 'text',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB;

-- ============================================
-- ADMIN LOGS
-- ============================================

CREATE TABLE admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    table_name VARCHAR(100),
    record_id INT,
    old_values TEXT,
    new_values TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- ============================================
-- DEFAULT DATA
-- ============================================

-- Insert default admin user (password: admin123)
-- Note: Run setup_admin.php after importing this schema to set up admin account
INSERT INTO users (email, password, name, totp_enabled) VALUES 
('admin@portfolio.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 0);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, setting_type) VALUES
('site_name', 'My Portfolio', 'text'),
('site_tagline', 'Full Stack Developer', 'text'),
('maintenance_mode', '0', 'boolean'),
('smtp_host', 'smtp.gmail.com', 'text'),
('smtp_port', '587', 'text'),
('smtp_username', '', 'text'),
('smtp_password', '', 'password'),
('smtp_from_email', '', 'text'),
('smtp_from_name', 'Portfolio System', 'text'),
('github_token', '', 'password'),
('github_username', '', 'text'),
('ai_api_key', '', 'password'),
('ai_api_url', '', 'text'),
('chatbot_enabled', '0', 'boolean'),
('chatbot_personality', 'friendly and helpful', 'text'),
('analytics_enabled', '1', 'boolean'),
('dark_mode_enabled', '1', 'boolean'),
('language', 'en', 'text');

-- Insert default about data
INSERT INTO about (name, tagline, summary, email) VALUES 
('Your Name', 'Full Stack Developer & Designer', 'Passionate developer with expertise in modern web technologies.', 'your@email.com');
