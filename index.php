<?php
require_once 'config/db.php';

// Handle donor form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'donor') {
    $donor_name = $_POST['donor_name'] ?? '';
    $blood_group = $_POST['blood_group'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    $location = $_POST['location'] ?? '';

    if (!empty($donor_name) && !empty($blood_group) && !empty($location)) {
        $stmt = $pdo->prepare("INSERT INTO blood_donors (donor_name, blood_group, contact_number, location) VALUES (?, ?, ?, ?)");
        $stmt->execute([$donor_name, $blood_group, $contact_number, $location]);
        header("Location: requests.php");
        exit();
    }
}

// Handle donation request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'request') {
    $requester_name = $_POST['requester_name'] ?? '';
    $blood_group = $_POST['blood_group'] ?? '';
    $location = $_POST['location'] ?? '';
    
    if (!empty($requester_name) && !empty($blood_group) && !empty($location)) {
        $stmt = $pdo->prepare("INSERT INTO donation_requests (requester_name, blood_group, location) VALUES (?, ?, ?)");
        $stmt->execute([$requester_name, $blood_group, $location]);
        header("Location: requests.php");
        exit();
    }
}

// Get all blood donors
$stmt = $pdo->query("SELECT * FROM blood_donors ORDER BY date_added DESC");
$donors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all donation requests with availability information
$stmt = $pdo->query("
    SELECT 
        dr.*,
        (SELECT COUNT(*) FROM blood_donors bd 
         WHERE bd.blood_group = dr.blood_group 
         AND bd.location = dr.location) as available_donors
    FROM donation_requests dr 
    ORDER BY date_requested DESC
");
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to check blood compatibility
function isCompatibleBloodGroup($donorBlood, $requestedBlood) {
    $compatibility = [
        'O-' => ['O-'],
        'O+' => ['O+', 'O-'],
        'A-' => ['A-', 'O-'],
        'A+' => ['A+', 'A-', 'O+', 'O-'],
        'B-' => ['B-', 'O-'],
        'B+' => ['B+', 'B-', 'O+', 'O-'],
        'AB-' => ['AB-', 'A-', 'B-', 'O-'],
        'AB+' => ['AB+', 'AB-', 'A+', 'A-', 'B+', 'B-', 'O+', 'O-']
    ];
    
    return in_array($donorBlood, $compatibility[$requestedBlood] ?? []);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blood Donation System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background-color: #dc3545;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
        }
        button:hover {
            background-color: #c82333;
        }
        .forms-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .form-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .view-requests-btn {
            display: block;
            text-align: center;
            background-color: #28a745;
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 4px;
            margin-top: 20px;
        }
        .view-requests-btn:hover {
            background-color: #218838;
        }
        h1 {
            text-align: center;
            color: #dc3545;
            margin-bottom: 30px;
        }
        h2 {
            color: #343a40;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <h1>Blood Donation System</h1>
    
    <div class="forms-container">
        <div class="form-section">
            <h2>Add New Donor</h2>
            <form method="POST">
                <input type="hidden" name="form_type" value="donor">
                <div class="form-group">
                    <label for="donor_name">Donor Name:</label>
                    <input type="text" id="donor_name" name="donor_name" required>
                </div>
                
                <div class="form-group">
                    <label for="donor_blood_group">Blood Group:</label>
                    <select id="donor_blood_group" name="blood_group" required>
                        <option value="">Select Blood Group</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="donor_location">Location:</label>
                    <input type="text" id="donor_location" name="location" required>
                </div>

                <div class="form-group">
                    <label for="contact_number">Contact Number:</label>
                    <input type="tel" id="contact_number" name="contact_number" required>
                </div>

                <button type="submit">Add Donor</button>
            </form>
        </div>

        <div class="form-section">
            <h2>Request Blood Donation</h2>
            <form method="POST">
                <input type="hidden" name="form_type" value="request">
                <div class="form-group">
                    <label for="requester_name">Your Name:</label>
                    <input type="text" id="requester_name" name="requester_name" required>
                </div>

                <div class="form-group">
                    <label for="request_blood_group">Blood Group Needed:</label>
                    <select id="request_blood_group" name="blood_group" required>
                        <option value="">Select Blood Group</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="request_location">Location:</label>
                    <input type="text" id="request_location" name="location" required>
                </div>

                <button type="submit">Submit Request</button>
            </form>
        </div>
    </div>

    <a href="requests.php" class="view-requests-btn">View All Requests and Donors</a>
</body>
</html> 