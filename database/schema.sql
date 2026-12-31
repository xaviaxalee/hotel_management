-- database/schema.sql
-- ============================================
-- HOTEL MANAGEMENT SYSTEM - STAGE 0 FOUNDATION
-- ============================================

-- Create database
CREATE DATABASE IF NOT EXISTS hotel_management_system
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE hotel_management_system;

-- ============================================
-- 1. CORE TABLES (Access Control)
-- ============================================

-- Branches table (for future multi-branch support)
CREATE TABLE branches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    country VARCHAR(50),
    postal_code VARCHAR(20),
    phone VARCHAR(20),
    email VARCHAR(100),
    website VARCHAR(255),
    tax_number VARCHAR(50),
    registration_number VARCHAR(50),
    manager_id INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_branch_code (code),
    INDEX idx_branch_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Roles table
CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) UNIQUE NOT NULL,
    slug VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    level INT DEFAULT 1 COMMENT '1=lowest, 100=highest',
    is_system BOOLEAN DEFAULT FALSE COMMENT 'Prevent deletion of system roles',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role_level (level),
    INDEX idx_role_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Permissions table
CREATE TABLE permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    module VARCHAR(50) NOT NULL COMMENT 'reservation, frontdesk, inventory, etc.',
    action VARCHAR(50) NOT NULL COMMENT 'create, read, update, delete, approve',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_permission_module (module),
    INDEX idx_permission_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Role permissions junction table
CREATE TABLE role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    role_id INT NOT NULL,
    branch_id INT DEFAULT 1,
    department VARCHAR(50),
    designation VARCHAR(100),
    employee_id VARCHAR(50) UNIQUE,
    profile_image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    email_verified_at TIMESTAMP NULL,
    remember_token VARCHAR(100) NULL,
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45),
    login_count INT DEFAULT 0,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id),
    FOREIGN KEY (branch_id) REFERENCES branches(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_user_email (email),
    INDEX idx_user_username (username),
    INDEX idx_user_active (is_active),
    INDEX idx_user_role (role_id),
    INDEX idx_user_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User sessions table
CREATE TABLE user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload TEXT,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_token (session_token),
    INDEX idx_user_sessions (user_id, last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Activity logs table
CREATE TABLE activity_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    changes TEXT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    request_method VARCHAR(10),
    request_url TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_activity_user (user_id),
    INDEX idx_activity_entity (entity_type, entity_id),
    INDEX idx_activity_action (action),
    INDEX idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 2. CONFIGURATION TABLES
-- ============================================

-- System settings table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json', 'file') DEFAULT 'text',
    category VARCHAR(50) DEFAULT 'general',
    description TEXT,
    is_public BOOLEAN DEFAULT FALSE,
    created_by INT NULL,
    updated_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_settings_key (setting_key),
    INDEX idx_settings_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Email templates table
CREATE TABLE email_templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_key VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    variables TEXT COMMENT 'JSON array of available variables',
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NULL,
    updated_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_template_key (template_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 3. ERROR LOGGING
-- ============================================

-- Error logs table
CREATE TABLE error_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    error_type VARCHAR(50) NOT NULL,
    error_message TEXT,
    error_file VARCHAR(255),
    error_line INT,
    stack_trace TEXT,
    request_url TEXT,
    request_method VARCHAR(10),
    request_data TEXT,
    user_id INT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_error_type (error_type),
    INDEX idx_error_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- INSERT DEFAULT DATA (SEEDERS)
-- ============================================

-- Insert default branch
INSERT INTO branches (name, code, address, city, country, phone, email) VALUES
('Main Branch', 'MAIN', '123 Hotel Street', 'Downtown', 'Country', '+1234567890', 'info@hotel.com');

-- Insert roles
INSERT INTO roles (name, slug, description, level, is_system) VALUES
('Super Admin', 'super-admin', 'Full system access with all permissions', 100, TRUE),
('Executive', 'executive', 'View all reports, strategic oversight', 90, TRUE),
('General Manager', 'general-manager', 'Department oversight, approvals', 80, TRUE),
('Finance Manager', 'finance-manager', 'Financial reports, reconciliation', 70, TRUE),
('Front Desk Manager', 'frontdesk-manager', 'Reservation oversight', 60, TRUE),
('Front Desk Staff', 'frontdesk-staff', 'Check-in/out, reservations', 50, TRUE),
('Restaurant Manager', 'restaurant-manager', 'F&B operations', 60, TRUE),
('Restaurant Staff', 'restaurant-staff', 'Order taking', 40, TRUE),
('Kitchen Staff', 'kitchen-staff', 'View orders, update preparation', 30, TRUE),
('Bar Staff', 'bar-staff', 'Bar tabs, drink orders', 40, TRUE),
('Housekeeping Manager', 'housekeeping-manager', 'Task assignment', 50, TRUE),
('Housekeeping Staff', 'housekeeping-staff', 'Room cleaning', 30, TRUE),
('Inventory Manager', 'inventory-manager', 'Stock control, suppliers', 50, TRUE),
('Inventory Staff', 'inventory-staff', 'Stock updates', 30, TRUE),
('Guest', 'guest', 'Public user with booking access', 10, TRUE);

-- Insert permissions (modules: system, user, role, reservation, room, guest, frontdesk, restaurant, housekeeping, inventory, finance, report)
INSERT INTO permissions (name, slug, module, action, description) VALUES
-- System permissions
('View System Settings', 'view-system-settings', 'system', 'view', 'Can view system settings'),
('Edit System Settings', 'edit-system-settings', 'system', 'update', 'Can edit system settings'),

-- User management permissions
('View Users', 'view-users', 'user', 'view', 'Can view user list'),
('Create Users', 'create-users', 'user', 'create', 'Can create new users'),
('Edit Users', 'edit-users', 'user', 'update', 'Can edit existing users'),
('Delete Users', 'delete-users', 'user', 'delete', 'Can delete users'),

-- Role management permissions
('View Roles', 'view-roles', 'role', 'view', 'Can view roles'),
('Create Roles', 'create-roles', 'role', 'create', 'Can create new roles'),
('Edit Roles', 'edit-roles', 'role', 'update', 'Can edit roles'),
('Delete Roles', 'delete-roles', 'role', 'delete', 'Can delete roles'),
('Assign Permissions', 'assign-permissions', 'role', 'assign', 'Can assign permissions to roles'),

-- Reservation permissions
('View Reservations', 'view-reservations', 'reservation', 'view', 'Can view reservations'),
('Create Reservations', 'create-reservations', 'reservation', 'create', 'Can create reservations'),
('Edit Reservations', 'edit-reservations', 'reservation', 'update', 'Can edit reservations'),
('Cancel Reservations', 'cancel-reservations', 'reservation', 'cancel', 'Can cancel reservations'),
('Approve Reservations', 'approve-reservations', 'reservation', 'approve', 'Can approve reservations'),

-- Room permissions
('View Rooms', 'view-rooms', 'room', 'view', 'Can view rooms'),
('Manage Rooms', 'manage-rooms', 'room', 'manage', 'Can manage rooms'),
('Update Room Status', 'update-room-status', 'room', 'update', 'Can update room status'),

-- Guest permissions
('View Guests', 'view-guests', 'guest', 'view', 'Can view guest profiles'),
('Create Guests', 'create-guests', 'guest', 'create', 'Can create guest profiles'),
('Edit Guests', 'edit-guests', 'guest', 'update', 'Can edit guest profiles'),

-- Front Desk permissions
('Check-in Guests', 'checkin-guests', 'frontdesk', 'checkin', 'Can check in guests'),
('Check-out Guests', 'checkout-guests', 'frontdesk', 'checkout', 'Can check out guests'),
('Process Payments', 'process-payments', 'frontdesk', 'payment', 'Can process payments'),
('View Folio', 'view-folio', 'frontdesk', 'view', 'Can view guest folio'),

-- Restaurant permissions
('View Orders', 'view-orders', 'restaurant', 'view', 'Can view restaurant orders'),
('Create Orders', 'create-orders', 'restaurant', 'create', 'Can create orders'),
('Update Orders', 'update-orders', 'restaurant', 'update', 'Can update orders'),
('Charge to Room', 'charge-to-room', 'restaurant', 'charge', 'Can charge orders to room'),

-- Housekeeping permissions
('View Tasks', 'view-tasks', 'housekeeping', 'view', 'Can view housekeeping tasks'),
('Assign Tasks', 'assign-tasks', 'housekeeping', 'assign', 'Can assign tasks'),
('Update Task Status', 'update-task-status', 'housekeeping', 'update', 'Can update task status'),

-- Inventory permissions
('View Inventory', 'view-inventory', 'inventory', 'view', 'Can view inventory'),
('Manage Inventory', 'manage-inventory', 'inventory', 'manage', 'Can manage inventory'),
('View Suppliers', 'view-suppliers', 'inventory', 'view', 'Can view suppliers'),
('Manage Suppliers', 'manage-suppliers', 'inventory', 'manage', 'Can manage suppliers'),

-- Finance permissions
('View Finance', 'view-finance', 'finance', 'view', 'Can view financial data'),
('Manage Finance', 'manage-finance', 'finance', 'manage', 'Can manage financial data'),
('View Reports', 'view-reports', 'report', 'view', 'Can view reports'),
('Export Reports', 'export-reports', 'report', 'export', 'Can export reports');

-- Assign all permissions to Super Admin role (role_id = 1)
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Insert default admin user (password: Admin@123)
INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, branch_id, email_verified) VALUES
('admin', 'admin@hotel.com', '$2y$10$YourHashedPasswordHere', 'Super', 'Admin', 1, 1, TRUE);

-- Insert system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, category, description) VALUES
('site_name', 'Grand Hotel', 'text', 'general', 'Hotel name'),
('site_email', 'info@hotel.com', 'text', 'general', 'Primary contact email'),
('site_phone', '+1234567890', 'text', 'general', 'Primary contact phone'),
('site_address', '123 Hotel Street, City', 'text', 'general', 'Hotel address'),
('timezone', 'UTC', 'text', 'regional', 'System timezone'),
('date_format', 'Y-m-d', 'text', 'regional', 'Date display format'),
('time_format', 'H:i:s', 'text', 'regional', 'Time display format'),
('currency', 'USD', 'text', 'financial', 'Default currency'),
('tax_rate', '10.00', 'number', 'financial', 'Default tax rate percentage'),
('booking_prefix', 'BK', 'text', 'booking', 'Booking reference prefix'),
('booking_auto_confirm', '1', 'boolean', 'booking', 'Auto confirm online bookings'),
('maintenance_mode', '0', 'boolean', 'system', 'Put site in maintenance mode'),
('session_lifetime', '120', 'number', 'security', 'Session lifetime in minutes'),
('max_login_attempts', '5', 'number', 'security', 'Maximum login attempts before lockout');

-- Insert email templates
INSERT INTO email_templates (template_key, name, subject, body, variables) VALUES
('welcome_email', 'Welcome Email', 'Welcome to {{site_name}}', '<h1>Welcome {{name}}!</h1><p>Thank you for registering with us.</p>', '["name", "email", "site_name"]'),
('booking_confirmation', 'Booking Confirmation', 'Your Booking Confirmation - {{booking_reference}}', '<h1>Booking Confirmed!</h1><p>Dear {{guest_name}},</p><p>Your booking is confirmed.</p>', '["guest_name", "booking_reference", "check_in", "check_out", "room_type", "total_amount"]'),
('password_reset', 'Password Reset', 'Reset Your Password', '<p>Click the link below to reset your password:</p><p><a href="{{reset_link}}">Reset Password</a></p>', '["name", "reset_link"]'),
('contact_autoreply', 'Contact Auto-reply', 'Thank You for Contacting Us', '<h1>Thank You {{name}}!</h1><p>We have received your message and will get back to you soon.</p>', '["name"]');






-- Add to database/schema.sql or run separately

-- ============================================
-- PUBLIC WEBSITE TABLES
-- ============================================

-- Rooms table (dynamic content)
CREATE TABLE IF NOT EXISTS rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    room_type ENUM('standard', 'deluxe', 'suite', 'family', 'presidential') DEFAULT 'standard',
    description TEXT,
    short_description VARCHAR(255),
    price_per_night DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2) NULL,
    max_adults INT DEFAULT 2,
    max_children INT DEFAULT 1,
    max_guests INT DEFAULT 2,
    bed_type VARCHAR(50) DEFAULT 'Queen',
    size_sqft INT,
    view VARCHAR(100),
    amenities JSON, -- Store as JSON array
    images JSON, -- Store as JSON array of image paths
    featured_image VARCHAR(255),
    is_featured BOOLEAN DEFAULT FALSE,
    is_available BOOLEAN DEFAULT TRUE,
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords VARCHAR(255),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_room_type (room_type),
    INDEX idx_featured (is_featured),
    INDEX idx_price (price_per_night),
    INDEX idx_slug (slug),
    FULLTEXT INDEX idx_search (name, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Gallery images table
CREATE TABLE IF NOT EXISTS gallery (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255),
    description TEXT,
    image_path VARCHAR(255) NOT NULL,
    thumbnail_path VARCHAR(255),
    category VARCHAR(50) DEFAULT 'hotel', -- hotel, room, restaurant, event
    sort_order INT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Blog posts table
CREATE TABLE IF NOT EXISTS blog_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    excerpt TEXT,
    content LONGTEXT NOT NULL,
    featured_image VARCHAR(255),
    author VARCHAR(100),
    published_date DATETIME,
    is_published BOOLEAN DEFAULT FALSE,
    views_count INT DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description TEXT,
    meta_keywords VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_published (is_published, published_date),
    INDEX idx_slug (slug),
    FULLTEXT INDEX idx_search (title, content, excerpt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Contact messages table
CREATE TABLE IF NOT EXISTS contact_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    is_replied BOOLEAN DEFAULT FALSE,
    replied_at DATETIME NULL,
    replied_by INT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (replied_by) REFERENCES users(id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Newsletter subscribers table
CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) UNIQUE NOT NULL,
    name VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME NULL,
    INDEX idx_email (email),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample room data
INSERT INTO rooms (name, slug, room_type, description, short_description, price_per_night, max_guests, bed_type, size_sqft, amenities, featured_image, is_featured) VALUES
('Deluxe Room', 'deluxe-room', 'deluxe', 'Experience luxury in our spacious Deluxe Room featuring modern amenities, elegant furnishings, and stunning city views. Perfect for both business and leisure travelers.', 'Spacious room with city view and modern amenities', 199.00, 2, 'King', 350, '["WiFi", "TV", "Air Conditioning", "Mini Bar", "Room Service", "Coffee Maker"]', 'room1.jpg', TRUE),
('Executive Suite', 'executive-suite', 'suite', 'Our Executive Suite offers the ultimate in comfort and style. Separate living area, work desk, and luxurious bathroom with Jacuzzi. Perfect for executives and special occasions.', 'Premium suite with separate living area', 349.00, 3, 'King', 550, '["WiFi", "TV", "Air Conditioning", "Mini Bar", "Jacuzzi", "Work Desk", "Living Area"]', 'room2.jpg', TRUE),
('Family Room', 'family-room', 'family', 'Designed with families in mind, this spacious room features two queen beds, children\'s amenities, and plenty of space for everyone to relax and enjoy.', 'Perfect for families with two queen beds', 279.00, 4, '2 Queens', 450, '["WiFi", "TV", "Air Conditioning", "Mini Bar", "Kids Corner", "Extra Beds Available"]', 'room3.jpg', TRUE),
('Presidential Suite', 'presidential-suite', 'presidential', 'The epitome of luxury. Our Presidential Suite offers panoramic city views, butler service, private terrace, and exclusive amenities for the most discerning guests.', 'Ultimate luxury with butler service', 599.00, 4, 'King', 800, '["WiFi", "TV", "Air Conditioning", "Mini Bar", "Jacuzzi", "Butler Service", "Private Terrace", "Dining Area"]', 'room4.jpg', TRUE),
('Standard Room', 'standard-room', 'standard', 'Comfortable and affordable, our Standard Room provides everything you need for a pleasant stay. Ideal for budget-conscious travelers.', 'Comfortable and affordable', 129.00, 2, 'Queen', 250, '["WiFi", "TV", "Air Conditioning", "Coffee Maker"]', 'room5.jpg', FALSE),
('Pool View Room', 'pool-view-room', 'deluxe', 'Wake up to beautiful pool views from your private balcony. These rooms offer a perfect blend of comfort and scenic beauty.', 'Beautiful pool views with private balcony', 229.00, 2, 'King', 325, '["WiFi", "TV", "Air Conditioning", "Mini Bar", "Balcony", "Pool View"]', 'room6.jpg', TRUE);

-- Insert sample gallery images
INSERT INTO gallery (title, image_path, category, is_featured) VALUES
('Hotel Lobby', 'gallery1.jpg', 'hotel', TRUE),
('Swimming Pool', 'gallery2.jpg', 'hotel', TRUE),
('Restaurant', 'gallery3.jpg', 'restaurant', TRUE),
('Spa', 'gallery4.jpg', 'hotel', TRUE),
('Conference Room', 'gallery5.jpg', 'event', FALSE),
('Gym', 'gallery6.jpg', 'hotel', FALSE),
('Garden', 'gallery7.jpg', 'hotel', FALSE),
('Rooftop Bar', 'gallery8.jpg', 'restaurant', TRUE);

-- Insert sample blog posts
INSERT INTO blog_posts (title, slug, excerpt, content, featured_image, author, published_date, is_published) VALUES
('Top 10 Things to Do in Our City', 'top-10-things-to-do', 'Discover the best attractions and hidden gems our beautiful city has to offer.', '<p>Planning a visit to our beautiful city? Here are the top 10 things you absolutely cannot miss...</p><h2>1. Visit the Historic Downtown</h2><p>Take a stroll through our charming historic district...</p><h2>2. Explore the Local Cuisine</h2><p>From street food to fine dining, our city has it all...</p>', 'blog1.jpg', 'Travel Guide', NOW(), TRUE),
('5 Reasons to Book Directly with Us', 'reasons-to-book-directly', 'Save money and get exclusive benefits when you book your stay directly through our website.', '<p>Did you know that booking directly with us comes with many advantages? Here are 5 reasons why you should always book direct...</p><h2>1. Best Price Guarantee</h2><p>We promise the lowest rates when you book through our official website...</p>', 'blog2.jpg', 'Hotel Manager', NOW(), TRUE),
('Spa Treatments You Must Try', 'spa-treatments-you-must-try', 'Rejuvenate your body and mind with our signature spa treatments.', '<p>Our award-winning spa offers a variety of treatments designed to help you relax and rejuvenate...</p><h2>Signature Massage</h2><p>Our most popular treatment combines techniques from around the world...</p>', 'blog3.jpg', 'Spa Director', NOW(), TRUE);



-- Add to your existing database

-- ============================================
-- BOOKINGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_reference VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NULL,
    guest_name VARCHAR(100) NOT NULL,
    guest_email VARCHAR(100) NOT NULL,
    guest_phone VARCHAR(20),
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    adults INT DEFAULT 1,
    children INT DEFAULT 0,
    total_nights INT GENERATED ALWAYS AS (DATEDIFF(check_out_date, check_in_date)) STORED,
    room_rate DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) GENERATED ALWAYS AS (room_rate * DATEDIFF(check_out_date, check_in_date)) STORED,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    advance_paid DECIMAL(10,2) DEFAULT 0.00,
    payment_status ENUM('pending', 'partial', 'paid') DEFAULT 'pending',
    booking_status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    special_requests TEXT,
    booking_source ENUM('website', 'direct', 'agent') DEFAULT 'website',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    INDEX idx_booking_reference (booking_reference),
    INDEX idx_dates (check_in_date, check_out_date),
    INDEX idx_email (guest_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- TEMPORARY BOOKINGS (CART)
-- ============================================
CREATE TABLE IF NOT EXISTS temp_bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id VARCHAR(100) NOT NULL,
    room_id INT NOT NULL,
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    adults INT DEFAULT 1,
    children INT DEFAULT 0,
    room_rate DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    INDEX idx_session (session_id),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- ADD USER FIELDS TO EXISTING USERS TABLE
-- ============================================
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS phone VARCHAR(20) AFTER email,
ADD COLUMN IF NOT EXISTS email_verified BOOLEAN DEFAULT FALSE AFTER is_active,
ADD COLUMN IF NOT EXISTS verification_token VARCHAR(100) NULL AFTER email_verified,
ADD COLUMN IF NOT EXISTS reset_token VARCHAR(100) NULL AFTER verification_token,
ADD COLUMN IF NOT EXISTS reset_expires DATETIME NULL AFTER reset_token;

-- ============================================
-- CREATE A TEST USER (password: Test@123)
-- ============================================
-- Note: You'll need to generate a proper password hash
-- For now, you can create users through the registration form




-- Add to database/schema.sql

-- ============================================
-- FRONT DESK TABLES
-- ============================================

-- Extend bookings table with front desk fields
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS (
    checked_in_at DATETIME NULL,
    checked_in_by INT NULL,
    checked_out_at DATETIME NULL,
    checked_out_by INT NULL,
    room_number VARCHAR(10) NULL,
    room_key_given BOOLEAN DEFAULT FALSE,
    id_proof_verified BOOLEAN DEFAULT FALSE,
    id_proof_type VARCHAR(50),
    id_proof_number VARCHAR(100),
    id_proof_image VARCHAR(255),
    vehicle_registration VARCHAR(50),
    vehicle_parked BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (checked_in_by) REFERENCES users(id),
    FOREIGN KEY (checked_out_by) REFERENCES users(id)
);

-- Folio/Charges table
CREATE TABLE IF NOT EXISTS folio_charges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    charge_date DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    charge_type ENUM('room', 'restaurant', 'bar', 'spa', 'laundry', 'mini_bar', 'other') DEFAULT 'other',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments table (extended)
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    payment_reference VARCHAR(50) UNIQUE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'bank_transfer', 'online') NOT NULL,
    card_type VARCHAR(20),
    card_last_four VARCHAR(4),
    transaction_id VARCHAR(100),
    notes TEXT,
    received_by INT,
    received_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (received_by) REFERENCES users(id),
    INDEX idx_booking_payment (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Room maintenance table
CREATE TABLE IF NOT EXISTS room_maintenance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT NOT NULL,
    reported_by INT,
    issue_type ENUM('maintenance', 'cleaning', 'repair', 'other') NOT NULL,
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    description TEXT NOT NULL,
    status ENUM('pending', 'in_progress', 'resolved', 'cancelled') DEFAULT 'pending',
    resolved_at DATETIME NULL,
    resolved_by INT NULL,
    resolution_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    FOREIGN KEY (reported_by) REFERENCES users(id),
    FOREIGN KEY (resolved_by) REFERENCES users(id),
    INDEX idx_room_status (room_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Shift table for front desk
CREATE TABLE IF NOT EXISTS front_desk_shifts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    shift_date DATE NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NULL,
    opening_cash DECIMAL(10,2) DEFAULT 0.00,
    closing_cash DECIMAL(10,2) NULL,
    cash_sales DECIMAL(10,2) DEFAULT 0.00,
    card_sales DECIMAL(10,2) DEFAULT 0.00,
    total_collected DECIMAL(10,2) DEFAULT 0.00,
    cash_deposited DECIMAL(10,2) DEFAULT 0.00,
    cash_difference DECIMAL(10,2) GENERATED ALWAYS AS (closing_cash - opening_cash - cash_sales) STORED,
    notes TEXT,
    status ENUM('open', 'closed') DEFAULT 'open',
    closed_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (closed_by) REFERENCES users(id),
    INDEX idx_user_date (user_id, shift_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- UPDATE ROOM STATUSES
-- ============================================

-- Add more detailed room statuses
ALTER TABLE rooms MODIFY COLUMN status ENUM(
    'available', 
    'occupied', 
    'maintenance', 
    'reserved', 
    'cleaning',
    'checking_out',
    'out_of_order'
) DEFAULT 'available';