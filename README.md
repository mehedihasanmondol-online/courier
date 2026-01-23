# Top Speed - Courier & Business Management ERP

Top Speed is a comprehensive Enterprise Resource Planning (ERP) system designed fundamentally for courier and logistics businesses, but extensible to general retail, manufacturing, and service industries. It features a robust custom PHP backend and a dynamic AngularJS frontend, providing a Progressive Web App (PWA) experience.

## 🚀 Key Features

### 📦 Courier & Logistics Management
- **Rider Management**: Assign and track riders for pickups and deliveries.
- **Route Management**: Define and optimize delivery routes.
- **Delivery Workflow**: Track parcel status from booking to delivery or return.
- **Pricing Rules**: Configurable pricing logic for different delivery types and zones.

### 🏭 Inventory & Manufacturing
- **Stock Management**: Track items, sizes, parts, and multiple attributes.
- **Warehousing**: Multi-warehouse and shelf/rack management.
- **Manufacturing**: Bill of Materials (BOM) and production tracking (Inventory Types).
- **Barcode & Labeling**: Built-in barcode generation and printing support.

### 💰 Accounting & Finance
- **Double-Entry Accounting**: Full chart of accounts, journals, and ledgers.
- **Financial Reports**: Balance Sheet, Profit & Loss, Trial Balance, and Cash Flow statements.
- **Invoicing & Billing**: Automated invoice generation, tax management, and payment tracking.
- **Bank & Cash**: Manage bank accounts, cash in hand, and fund transfers.

### 🤝 CRM (Customer Relationship Management)
- **Customer & Vendor Profiles**: Detailed records of interaction, billing, and history.
- **Communication**: Integrated SMS and Email templates (SendGrid support).
- **Accounts Receivable/Payable**: Track customer balances and vendor dues.

### 🏥 Specialized Modules
- **Pharmacy/Medical**: Dedicated modules for Doctors and Drug management.
- **Point of Sale (POS)**: Interface for quick retail sales.

## 🛠 Technology Stack

### Backend
- **Language**: PHP (Custom MVC Architecture)
- **Database**: MySQL
- **Dependencies**:
    - `sendgrid/sendgrid`: Email delivery.
    - `mike42/escpos-php`: Receipt printing.
    - `picqer/php-barcode-generator`: Barcode generation.
    - `phpoffice`: Spreadsheet handling (Excel export/import).

### Frontend
- **Framework**: AngularJS (v1.x)
- **UI Library**: UIkit (Almost Flat theme), Altair Admin.
- **Templating**: Handlebars.js.
- **PWA**: Service Worker (`sw.js`) enabled for offline capabilities and caching.

## 📦 Installation

1. **Clone the Repository**
   ```bash
   git clone <repository_url>
   ```

2. **Configure Web Server**
   - Point your web server (Apache/Nginx) document root to the project folder.
   - Ensure `mod_rewrite` is enabled for Apache (uses `.htaccess`).

3. **Database Setup**
   - Create a new MySQL database.
   - The system includes an installer. Navigate to the root URL.

4. **Run Installer**
   - Access the application in your browser.
   - If `define.php` or database configuration is missing, you will be redirected to the `/install` page.
   - Follow the on-screen instructions to set up the database connection and admin account.

5. **Post-Installation**
   - Ensure `static/` and `uploads/` directories are writable.
   - cron jobs may need to be configured for scheduled tasks (check `controllers/cron` directory).

## 📂 Directory Structure

- `controllers/`: Backend logic and API endpoints.
- `templates/`: AngularJS views and HTML templates.
- `static/`: Assets (CSS, JS, Images, Bower components).
- `initializer/`: System initialization scripts.
- `sw.js`: Service Worker for PWA functionality.
- `index.php`: Main entry point.

## 📝 License
[License Information Here]