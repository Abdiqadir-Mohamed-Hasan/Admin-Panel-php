# 📊 PHP Admin Panel

**PHP Admin Panel** is a lightweight, ready-to-extend **school management interface** built with **PHP, Bootstrap 5, and AdminLTE 3**. It includes a dashboard overview, focused Students and Admissions pages, sample records with client-side filtering, and a SweetAlert2-powered logout confirmation.

<p align="left">
  <img src="https://img.shields.io/badge/PHP-%23777BB4.svg?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/License-MIT-green.svg?style=for-the-badge" alt="License">
</p>

![Banner](./src/images/banner.png)

## 📚 Table of Contents

- [Features](#-features)
- [Installation](#️-installation)
- [Adding Sidebar Menu Items](#-adding-sidebar-menu-items)
- [Project Structure](#-project-structure)
- [Technologies Used](#-technologies-used)
- [License](#-license)
- [Contributing](#-contributing)
- [Connect with Me](#-connect-with-me)

## ✨ Features

✅ **Data-Driven Sidebar** – Menu items and pages are defined in a single PHP array, no hardcoded HTML.
✅ **Clear Navigation** – The current page title and active sidebar link are set automatically.
✅ **Dashboard** – See student and admissions summaries with links to each page.
✅ **Students Page** – Browse example student records and filter by name, ID, or grade.
✅ **Student Submenus** – Open student details, gallery, attendance, dropout, and dropout cancellation pages.
✅ **Admissions Page** – Review example applications and filter by applicant or status.
✅ **Application Tools** – Preview a quick application and an SMS message; saving and sending require integrations.
✅ **Transfer Page** – Review example student transfer requests.
✅ **Logout Confirmation** – SweetAlert2 confirmation dialog before logging out.
✅ **Shared Layout** – `header.php` and `footer.php` keep every page consistent with one include.

## ⚙️ Installation

### 1️⃣ Clone the repository
```bash
git clone https://github.com/Iqbolshoh/php-admin-panel.git
cd php-admin-panel
```

### 2️⃣ Serve the project
Use any PHP-compatible server (Apache, Nginx, XAMPP, WAMP, MAMP) and place the project files in the server's root directory (`htdocs`/`www`), or run PHP's built-in server:
```bash
php -S localhost:8000
```

### 3️⃣ Open it in your browser
```
http://localhost:8000
```

## 📌 Adding Sidebar Menu Items

The `$menuItems` array in `header.php` defines the sidebar pages and nested admission/student menus.

✅ **`title`** – The page name (e.g. `"Students"`).
✅ **`icon`** – The Font Awesome icon class.
✅ **`url`** – The page filename.

```php
$menuItems = [
    ["title" => "Dashboard", "icon" => "fas fa-tachometer-alt", "url" => "index.php"],
    [
        "title" => "Admission",
        "icon" => "fas fa-users",
        "children" => [
            [
                "title" => "Application",
                "icon" => "far fa-folder",
                "url" => "admissions.php",
                "children" => [
                    ["title" => "Quick Application", "url" => "quick-application.php"],
                    ["title" => "Send (SMS)", "url" => "send-sms.php"]
                ]
            ],
            [
                "title" => "Students",
                "icon" => "far fa-folder",
                "children" => [
                    ["title" => "Student Details", "url" => "students.php"],
                    ["title" => "Student Gallery", "url" => "student-gallery.php"],
                    ["title" => "Attendance Sheet", "url" => "attendance-sheet.php"],
                    ["title" => "Student Dropout", "url" => "student-dropout.php"],
                    ["title" => "Cancel Dropout", "url" => "cancel-dropout.php"]
                ]
            ],
            [
                "title" => "Transfer",
                "icon" => "far fa-folder",
                "children" => [
                    ["title" => "Transfer Requests", "url" => "transfer.php"]
                ]
            ]
        ]
    ]
];
```

The active menu item and page title are resolved by matching the current page's filename against this array. The student and application examples are shared in `school_data.php`; connect a database before using real school data.

## 📂 Project Structure

```
php-admin-panel/
├── header.php    # <head>, navbar, sidebar, and $menuItems config
├── footer.php    # Closing markup + logout confirmation script
├── index.php     # Dashboard overview
├── students.php  # Student list and grade filter
├── student-gallery.php # Student profile cards
├── attendance-sheet.php # Example attendance records
├── student-dropout.php # Example withdrawal requests
├── cancel-dropout.php # Pending withdrawal requests
├── admissions.php # Applications list and status filter
├── quick-application.php # Quick application form preview
├── send-sms.php # SMS message preview
├── transfer.php # Example transfer requests
├── school_data.php # Shared example school records
├── profile.php   # Redirects to the Dashboard
└── src/images/   # Banner, logo, and profile picture assets
```

## 🖥 Technologies Used
![HTML](https://img.shields.io/badge/HTML-%23E34F26.svg?style=for-the-badge&logo=html5&logoColor=white)
![CSS](https://img.shields.io/badge/CSS-%231572B6.svg?style=for-the-badge&logo=css3&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-%23563D7C.svg?style=for-the-badge&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-%23F7DF1C.svg?style=for-the-badge&logo=javascript&logoColor=black)
![jQuery](https://img.shields.io/badge/jQuery-%230e76a8.svg?style=for-the-badge&logo=jquery&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-%23777BB4.svg?style=for-the-badge&logo=php&logoColor=white)

## 📜 License
This project is open-source and available under the [MIT License](./LICENSE).

## 🤝 Contributing
🎯 Contributions are welcome! If you have suggestions or want to enhance the project, feel free to fork the repository and submit a pull request.

## 📬 Connect with Me
💬 I love meeting new people and discussing tech, business, and creative ideas. Let's connect! You can reach me on these platforms:

<div align="center">

[![Website](https://img.shields.io/badge/Website-4285F4?style=for-the-badge&logo=googlechrome&logoColor=white)](https://iqbolshoh.uz)
[![Gmail](https://img.shields.io/badge/Gmail-EA4335?style=for-the-badge&logo=gmail&logoColor=white)](mailto:iilhomjonov777@gmail.com)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/iqbolshoh)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://www.linkedin.com/in/iqbolshoh/)
[![Telegram](https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/+998776030033)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://wa.me/998776030033)
[![Instagram](https://img.shields.io/badge/Instagram-E4405F?style=for-the-badge&logo=instagram&logoColor=white)](https://instagram.com/iqbolshoh_777)
[![X](https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white)](https://x.com/iqbolshoh_777)
[![YouTube](https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@Iqbolshoh_777)

</div>
