<div align="center">

  <!-- VEYRA Banner -->
  <p align="center">
    <img src="assets/images/VEYRA-Banner.svg" alt="VEYRA Banner" width="100%"/>
  </p>

  <br><br>

  <p align="center">
    <b>A full-stack luxury e-commerce engine built with pure procedural PHP 8.x and MySQLi.</b><br>
    Features dual operational dashboards, real-time logistics dispatch, and an ultra-modern dark glassmorphism UI.
  </p>

  <br>

  <!-- Dynamic Status Badges -->
  <p align="center">
    <img src="https://img.shields.io/badge/PHP-8.x%20Procedural-8993BE?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8">
    <img src="https://img.shields.io/badge/MySQLi-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQLi">
    <img src="https://img.shields.io/badge/Bootstrap-v5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap 5">
    <img src="https://img.shields.io/badge/UI-Glassmorphism-8F1538?style=for-the-badge" alt="Glassmorphism">
    <img src="https://img.shields.io/badge/Status-Evaluation%20Ready-49D39A?style=for-the-badge" alt="Status">
  </p>

  <br>

  <p align="center">
    <a href="#-project-overview">Overview</a> &nbsp;•&nbsp;
    <a href="#-tech-stack">Tech Stack</a> &nbsp;•&nbsp;
    <a href="#-design-system--color-palette">Design System</a> &nbsp;•&nbsp;
    <a href="#-user-roles--portals">User Portals</a> &nbsp;•&nbsp;
    <a href="#-database-schema">Database</a> &nbsp;•&nbsp;
    <a href="#-installation--setup">Setup Guide</a>
  </p>

</div>

<br><hr><br>

## 🌟 Project Overview

**VEYRA** is a complete, shift-ready luxury e-commerce web application created as an academic e-project showcase. The core goal of VEYRA is to combine a modern storefront with dual operational backend hubs—without relying on heavy frameworks, Object-Oriented Programming (OOP), PDO wrappers, or complex ORMs.

The entire codebase is written using **pure procedural PHP and native `mysqli` functions**, making the architecture straightforward to trace, evaluate, and present during academic defenses while maintaining a high-end luxury aesthetic.

<br>

## 🎨 Design System & Color Palette

VEYRA utilizes a dark glassmorphism layout layered over ambient radial gradients, deep burgundy accents, and champagne gold typography:

| Token Name | Hex Code | Visual | Usage Area |
| :--- | :--- | :---: | :--- |
| **Deep Burgundy** | `#8F1538` | `🟥` | Primary Action Buttons, Active Navigation, Headers |
| **Champagne Gold** | `#F1D88B` | `🟨` | Titles, Badges, Highlights, Primary Accents |
| **Obsidian Dark** | `#07070B` | `⬛` | Glass Surface Backdrop, Body Background |
| **Emerald Success** | `#49D39A` | `🟩` | Delivery Confirmation, In-Stock Badges |
| **Alert Crimson** | `#FF6F7D` | `🟥` | Out-of-Stock Warnings, Form Error Messages |

<br>

## ⚡ Tech Stack

* **Backend Scripting:** PHP 8.x (Pure Procedural Execution, Global Session Management)
* **Database Driver:** MySQLi (Procedural `mysqli_connect`, `mysqli_query`, `mysqli_fetch_assoc`)
* **Database Management:** MySQL / MariaDB (Relational Data Handling, Auto-Increment Keys)
* **Frontend Markup & Styles:** HTML5, CSS3 (Custom Glassmorphism, CSS Animations)
* **CSS Framework:** Bootstrap v5.3.2 (Responsive Grids, Modals, Forms)
* **Client Scripts:** JavaScript (ES6+), jQuery v3.7.1
* **Typography:** `Playfair Display` (Serif Display Headings) & `DM Sans` (Clean Body Copy)

<br>

## 🔑 User Roles & Portals

VEYRA divides store operations across three distinct user roles with dedicated subdirectories:

```text
VEYRA/
 ├── index.php                      <-- Public Storefront & Discovery
 ├── customer/                      <-- Customer Hub
 │    ├── shop.php                  <-- Filterable Product Catalogue
 │    ├── product.php               <-- Product Detail View
 │    ├── cart.php                  <-- Shopping Cart
 │    ├── checkout.php              <-- Order Placement
 │    └── my_orders.php             <-- Personal Order Tracker
 ├── employee/                      <-- Operations & Dispatch Hub
 │    ├── employee_dashboard.php    <-- Shift Metrics Cockpit
 │    └── manage_orders.php         <-- Dispatch Center & Order Updater
 └── admin/                         <-- Store Management Center
      ├── admin_dashboard.php       <-- Store Revenue & Metrics
      ├── manage_products.php      <-- Inventory Management
      └── manage_employees.php     <-- Employee Account Permissions