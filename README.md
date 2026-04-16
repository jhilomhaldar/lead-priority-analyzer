# 🚀 Lead Priority Analyzer

A **Sales Intelligence & Lead Scoring System** built using PHP and MySQL that tracks user activity, applies dynamic scoring rules, and classifies accounts into actionable priority levels.

---

## 📌 Overview

Modern sales teams need to identify **high-intent customers** quickly.

This application solves that by:

* Tracking user activity (page visits, downloads, forms)
* Applying configurable scoring logic
* Classifying companies into:

  * 🔥 Hot
  * ⚡ Priority
  * 📊 Engaged
  * 👀 Watchlist
* Providing a dashboard with filtering and CSV export

---

## ✨ Key Features

### 🔍 Activity Tracking API

* Logs page visits, downloads, form submissions, and video views
* Event-driven tracking system

### 🧠 Dynamic Scoring Engine

* Recency, exploration, and engagement scoring
* Real-time scoring from activity data (not static)
* Rule-based logic configurable via UI

### ⚙️ Scoring Rules Management

* Add / Edit / Delete rules
* Range overlap validation
* Default rule enforcement

### 📊 Interactive Dashboard

* Real-time company insights
* Priority classification (Hot / Priority / Engaged / Watchlist)
* Filtering, sorting, and search
* **Date-range based analytics**

### 📈 Charts & Drill-Down

* Priority distribution (pie chart)
* Top companies (bar charts)
* **Clickable charts for drill-down filtering**

### 📁 Export System

* CSV export
* **PDF report generation with filters and summary**

### ⏱️ Scheduled & Manual Scoring

* Cron-based automated scoring
* Manual “Run Scoring Now” from UI

### 📜 Run History Tracking

* Logs each scoring run
* Tracks:

  * status (success/failed)
  * duration
  * processed companies
  * error messages

### 🔐 Admin Authentication

* Secure login system
* Session-based access control
* Protected dashboard and APIs


## 🏗️ Architecture

```
Controllers → Business Logic (Classes) → Database
             ↓
        Rule Engine
             ↓
        Dashboard UI
```
## 🔄 System Flow

```
User Activity → activity_log
        ↓
Dynamic Scoring Engine (Rules Applied)
        ↓
Dashboard (Charts + Table + Filters)
        ↓
Exports (CSV / PDF)
        ↓
Scheduled Runs (Cron + Run History Logging)
```

---

## 🗄️ Database Design

Main tables:

* `activity_log` → stores all events
* `scoring_rules` → configurable scoring logic
* `company_scores` → aggregated results
* `report_runs` → scoring execution logs

---

## ⚙️ Setup Instructions

### 1. Clone repository

```bash
git clone https://github.com/YOUR_USERNAME/lead-priority-analyzer.git
cd lead-priority-analyzer
```

### 2. Setup database

* Create MySQL database:

```
lead_priority_analyzer
```

* Import:

```
database/schema.sql
```

### 3. Configure DB connection

Edit:

```
config/database.php
```

### 4. Run project

Open in browser:

```
http://localhost/lead-priority-analyzer/public/index.php
```

---
## 🔐 Admin Access

Login is required to access dashboard and settings.

Default credentials:

```
Email: admin@example.com
Password: Admin@123
```

> Note: Password is stored as MD5 (for demo purposes only).

## ⏱️ Cron Setup (Scheduled Scoring)

Run scoring automatically using cron:

### Linux

```bash
0 * * * * php /path-to-project/app/cron/generate_scores.php
```

### Windows (Task Scheduler)

* Program: php.exe
* Argument: app/cron/generate_scores.php

Supports optional date range:

```bash
php generate_scores.php 2026-04-01 2026-04-16
```


## 🧪 Test Flow

1. Insert activity data (via API or dummy data)
2. Apply scoring rules from UI
3. Run scoring:

   * Manually from UI OR
   * Via cron job
4. View dashboard:

   * Apply date filters
   * Use chart drill-down
5. Export results:

   * CSV
   * PDF report
6. Check run history:

   * View execution logs and status


## 📸 Screenshots

### Login
![Login](docs/screenshots/adminlogin.png)

### Dashboard
![Dashboard](docs/screenshots/dashboard.png)

### Rules Settings
![Rules](docs/screenshots/rules.png)

### Add Rules
![Add Rule](docs/screenshots/addrule.png)

### CSV Export (Sample)
Downloadable report of filtered dashboard data (docs/screenshots/lead_priority_dashboard.png)

### PDF Export (Sample)
Downloadable report of filtered dashboard data (docs/screenshots/lead_priority_report.png)


---

## 💡 Real-World Use Case

This system can be used for:

* B2B SaaS lead scoring
* Marketing automation
* Buyer intent detection
* Sales prioritization

---

## 🔥 What Makes This Project Unique

* Dynamic rule engine (not hardcoded logic)
* Explanation-based scoring output
* Admin-configurable system
* Real-world analytics use case
* End-to-end pipeline (tracking → scoring → reporting)

---

## 🛠️ Tech Stack

* PHP (Core backend)
* MySQL
* jQuery
* Bootstrap 4
* AJAX

---

## 🚀 Future Enhancements

* Chart export inside PDF
* Advanced analytics (trends & comparisons)
* Multi-user roles & permissions
* API authentication & rate limiting
* Docker & AWS deployment
* Email-based scheduled reports


---
## 💎 Why This Project Matters

This project demonstrates:

* Backend system design (PHP + MySQL)
* Real-time analytics computation
* Rule-engine architecture
* Data aggregation and scoring logic
* UI/UX thinking (charts + drill-down)
* Automation (cron jobs)
* Security (authentication)

It reflects real-world SaaS analytics systems used in marketing and sales intelligence platforms.


## 👨‍💻 Author

Jhilom Haldar

---

## ⭐ If you like this project

Give it a star ⭐ and feel free to fork it!
