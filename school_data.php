<?php
$students = [
    ["id" => "ST-1001", "name" => "Amina Hassan", "grade" => "Grade 8", "guardian" => "Hassan Ali", "phone" => "061 234 5678", "status" => "Active"],
    ["id" => "ST-1002", "name" => "Mohamed Yusuf", "grade" => "Grade 10", "guardian" => "Yusuf Ahmed", "phone" => "061 345 6789", "status" => "Active"],
    ["id" => "ST-1003", "name" => "Fatima Omar", "grade" => "Grade 6", "guardian" => "Omar Hassan", "phone" => "061 456 7890", "status" => "Active"],
    ["id" => "ST-1004", "name" => "Abdi Noor", "grade" => "Grade 9", "guardian" => "Noor Mohamed", "phone" => "061 567 8901", "status" => "Needs review"],
    ["id" => "ST-1005", "name" => "Hodan Ahmed", "grade" => "Grade 7", "guardian" => "Ahmed Ibrahim", "phone" => "061 678 9012", "status" => "Active"]
];

$applications = [
    ["id" => "AD-2025-014", "name" => "Khadra Mohamed", "grade" => "Grade 5", "guardian" => "Mohamed Ali", "date" => "Dec 8, 2025", "status" => "Pending"],
    ["id" => "AD-2025-013", "name" => "Abdirahman Hassan", "grade" => "Grade 9", "guardian" => "Hassan Farah", "date" => "Dec 7, 2025", "status" => "Approved"],
    ["id" => "AD-2025-012", "name" => "Sahra Yusuf", "grade" => "Grade 6", "guardian" => "Yusuf Omar", "date" => "Dec 6, 2025", "status" => "Pending"],
    ["id" => "AD-2025-011", "name" => "Mahad Ibrahim", "grade" => "Grade 7", "guardian" => "Ibrahim Noor", "date" => "Dec 5, 2025", "status" => "Needs information"]
];

$attendanceRecords = [
    ["student_id" => "ST-1001", "date" => "Dec 12, 2025", "status" => "Present"],
    ["student_id" => "ST-1002", "date" => "Dec 12, 2025", "status" => "Present"],
    ["student_id" => "ST-1003", "date" => "Dec 12, 2025", "status" => "Late"],
    ["student_id" => "ST-1004", "date" => "Dec 12, 2025", "status" => "Absent"],
    ["student_id" => "ST-1005", "date" => "Dec 12, 2025", "status" => "Present"]
];

$dropoutRequests = [
    ["id" => "DR-2025-004", "student_id" => "ST-1004", "date" => "Dec 10, 2025", "reason" => "Family relocation", "status" => "Pending"]
];

$transferRequests = [
    ["id" => "TR-2025-002", "student_id" => "ST-1003", "current_school" => "Central School", "destination" => "North School", "date" => "Dec 11, 2025", "status" => "Pending"],
    ["id" => "TR-2025-001", "student_id" => "ST-1005", "current_school" => "Central School", "destination" => "East School", "date" => "Dec 9, 2025", "status" => "Approved"]
];
