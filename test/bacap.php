<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

if (!file_exists('../db_connect.php')) {
    die("Error: Database connection file not found.");
}
require '../db_connect.php';

define('APP_NAME', 'Medical-History');

// Check if user is logged in and has correct role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    header("Location: ../login.php");
    exit;
}

// Check if user is logged in and has correct role
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    header("Location: login.php");
    exit;
}

$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    die("Patient ID is required.");
}

// Verify patient exists and user has permission
$stmt = $conn->prepare("SELECT patient_id, full_name, dob, gender, phone, additional_address FROM patients WHERE patient_id = :patient_id");
$stmt->execute(['patient_id' => $patient_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$patient) {
    die("Patient not found or you don't have permission to view this patient's details.");
}

// Define lab tests (aligned with laboratory.php)
$lab_tests = [
    'Complete Blood Count (CBC)' => ['unit' => 'Various', 'range' => 'WBC: 4-11 x10^9/L, RBC: 4.5-5.9 x10^12/L, Hemoglobin: 13.5-17.5 g/dL, Platelets: 150-450 x10^9/L', 'min' => null, 'max' => null],
    'Blood Glucose (Fasting)' => ['unit' => 'mg/dL', 'range' => '70-99', 'min' => 70, 'max' => 99],
    'Hemoglobin A1c (HbA1c)' => ['unit' => '%', 'range' => '4.0-5.6', 'min' => 4.0, 'max' => 5.6],
    'Cholesterol' => ['unit' => 'mg/dL', 'range' => '<200', 'min' => 0, 'max' => 200],
    'Thyroid Stimulating Hormone' => ['unit' => 'µIU/mL', 'range' => '0.4-4.0', 'min' => 0.4, 'max' => 4.0]
];

// Handle AJAX request to save lab results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_lab_results') {
    $response = ['success' => false, 'message' => ''];
    $results = $_POST['results'] ?? [];
    $test_date = filter_var($_POST['test_date'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
    $doctor_notes = filter_var($_POST['doctor_notes'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);

    if (empty($results) || empty($test_date)) {
        $response['message'] = "At least one test result and test date are required.";
    } else {
        try {
            foreach ($results as $result) {
                $test_name = filter_var($result['name'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
                $test_result = filter_var($result['result'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);
                $disease = filter_var($result['disease'] ?? '', FILTER_SANITIZE_SPECIAL_CHARS);

                if (empty($test_name) || empty($test_result) || empty($disease)) {
                    $response['message'] = "All test fields are required.";
                    break;
                }

                $stmt = $conn->prepare("
                    INSERT INTO lab_results (patient_id, test_name, result, test_date, doctor_id, updated_by, disease, doctor_note)
                    VALUES (:patient_id, :test_name, :result, :test_date, :doctor_id, :updated_by, :disease, :doctor_note)
                ");
                $stmt->execute([
                    'patient_id' => $patient_id,
                    'test_name' => $test_name,
                    'result' => $test_result,
                    'test_date' => $test_date,
                    'doctor_id' => $_SESSION['user_id'],
                    'updated_by' => $_SESSION['user_id'],
                    'disease' => $disease,
                    'doctor_note' => $doctor_notes
                ]);
            }
            if (!$response['message']) {
                $response['success'] = true;
                $response['message'] = "Lab results saved successfully!";
            }
        } catch (PDOException $e) {
            $response['message'] = "Error saving lab results: " . $e->getMessage();
        }
    }
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Fetch existing lab results
$stmt = $conn->prepare("SELECT test_name, result, disease, test_date, doctor_note FROM lab_results WHERE patient_id = :patient_id ORDER BY test_date DESC");
$stmt->execute(['patient_id' => $patient_id]);
$existing_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editable Lab Test Result Form</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
            color: #333;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #005555;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .header h1 {
            margin: 0;
            color: #005555;
            font-size: 24px;
        }

        .header p {
            margin: 5px 0;
            color: #555;
        }

        .section {
            margin-bottom: 20px;
        }

        .section h2 {
            color: #005555;
            font-size: 18px;
            margin-bottom: 10px;
            border-left: 4px solid #005555;
            padding-left: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }

        .info-item {
            background: #f9f9f9;
            padding: 10px;
            border-radius: 4px;
        }

        .info-item label {
            font-weight: bold;
            color: #333;
            display: block;
            margin-bottom: 5px;
        }

        .info-item input,
        .info-item select,
        .info-item textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .info-item textarea {
            resize: vertical;
            min-height: 100px;
        }

        .search-container {
            position: relative;
            margin-bottom: 10px;
        }

        .search-container input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .search-results {
            position: absolute;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            max-height: 150px;
            overflow-y: auto;
            width: 100%;
            z-index: 10;
            display: none;
        }

        .search-results div {
            padding: 8px;
            cursor: pointer;
        }

        .search-results div:hover {
            background: #f0f0f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }

        th {
            background: #005555;
            color: #fff;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .action-buttons button {
            background: #005555;
            color: #fff;
            padding: 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .action-buttons button:hover {
            background: #004444;
        }

        .row-actions {
            display: flex;
            gap: 5px;
        }

        .row-actions button {
            padding: 5px 10px;
            font-size: 12px;
        }

        .delete-btn {
            background: #cc0000;
        }

        .delete-btn:hover {
            background: #990000;
        }

        .edit-btn.active {
            background: #ffa500;
        }

        .edit-btn.active:hover {
            background: #cc8400;
        }

        .result-container {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .result-container select,
        .result-container input {
            width: 100%;
        }

        .status-normal {
            color: green;
            font-weight: bold;
        }

        .status-high {
            color: red;
            font-weight: bold;
        }

        .status-low {
            color: blue;
            font-weight: bold;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            color: #777;
            font-size: 12px;
        }

        @media print {
            body {
                padding: 0;
                background: #fff;
            }

            .container {
                box-shadow: none;
                padding: 10px;
            }

            .action-buttons,
            .search-results,
            .row-actions,
            .edit-toggle {
                display: none;
            }

            input,
            select,
            textarea {
                border: none;
                background: none;
                appearance: none;
                -webkit-appearance: none;
                -moz-appearance: none;
            }

            input:read-only,
            select:read-only,
            textarea:read-only {
                pointer-events: none;
            }
        }

        @media (max-width: 600px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 14px;
            }

            .row-actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="container" id="formContainer">
        <div class="header">
            <h1>International Laboratory Test Result</h1>
            <p>Global Health Diagnostics</p>
            <p>123 Medical Lane, Health City, HC 12345</p>
            <p>Phone: +1-234-567-890 | Email: lab@globalhealth.com</p>
        </div>

        <div class="section">
            <h2>Patient Information</h2>
            <div class="info-grid">
                <div class="info-item">
                    <label>Name:</label>
                    <input type="text" id="patientName" value="<?php echo htmlspecialchars($patient['full_name']); ?>" readonly>
                </div>
                <div class="info-item">
                    <label>Patient ID:</label>
                    <input type="text" id="patientId" value="<?php echo htmlspecialchars($patient_id); ?>" readonly>
                </div>
                <div class="info-item">
                    <label>Date of Birth:</label>
                    <input type="date" id="dob" value="<?php echo htmlspecialchars($patient['dob']); ?>" readonly>
                </div>
                <div class="info-item">
                    <label>Gender:</label>
                    <input type="text" id="gender" value="<?php echo htmlspecialchars($patient['gender']); ?>" readonly>
                </div>
                <div class="info-item">
                    <label>Contact:</label>
                    <input type="text" id="contact" value="<?php echo htmlspecialchars($patient['phone']); ?>" readonly>
                </div>
                <div class="info-item">
                    <label>Address:</label>
                    <input type="text" id="address" value="<?php echo htmlspecialchars($patient['additional_address']); ?>" readonly>
                </div>
            </div>
        </div>

        <div class="section">
            <h2>Test Information</h2>
            <div class="info-grid">
                <div class="info-item">
                    <label>Test Date:</label>
                    <input type="date" id="testDate" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="info-item">
                    <label>Report Date:</label>
                    <input type="date" id="reportDate" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="info-item">
                    <label>Physician:</label>
                    <input type="text" id="physician" value="Dr. Emily Smith">
                </div>
                <div class="info-item">
                    <label>Lab ID:</label>
                    <input type="text" id="labId" value="LAB-2025-789">
                </div>
                <div class="info-item">
                    <label>Doctor Name:</label>
                    <input type="text" id="doctorName" value="Dr. John Carter">
                </div>
                <div class="info-item">
                    <label>Current Date/Time:</label>
                    <input type="datetime-local" id="currentDateTime" value="<?php echo date('Y-m-d\TH:i'); ?>">
                </div>
            </div>
        </div>

        <div class="section">
            <h2>Test Results</h2>
            <div class="search-container">
                <input type="text" id="testSearch" placeholder="Search Test Name...">
                <div class="search-results" id="searchResults"></div>
            </div>
            <table id="resultsTable">
                <thead>
                    <tr>
                        <th>Test Name</th>
                        <th>Result</th>
                        <th>Unit</th>
                        <th>Reference Range</th>
                        <th>Disease Type</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="resultsBody">
                </tbody>
            </table>
            <div class="action-buttons">
                <button onclick="addRow()">Add Test</button>
                <button onclick="saveData()">Save Data</button>
                <button onclick="downloadPDF()">Download PDF</button>
                <button onclick="printForm()">Print Form</button>
                <button onclick="clearForm()">Clear Form</button>
            </div>
        </div>

        <div class="section">
            <h2>Doctor's Notes</h2>
            <div class="info-item">
                <textarea id="doctorNotes" placeholder="Enter additional notes or external data..."></textarea>
            </div>
        </div>

        <div class="section">
            <h2>Comments</h2>
            <p id="comments">Elevated glucose and cholesterol levels may indicate a need for further evaluation. Recommend follow-up with primary care physician.</p>
        </div>

        <div class="footer">
            <p>Generated by Global Health Diagnostics | Confidential Document</p>
            <p>For inquiries, contact lab@globalhealth.com</p>
        </div>
    </div>

    <script>
        const tests = <?php echo json_encode(array_map(function ($key, $value) {
                            return [
                                'name' => $key,
                                'unit' => $value['unit'],
                                'range' => $value['range'],
                                'results' => [], // Populate dynamically if needed
                                'min' => $value['min'],
                                'max' => $value['max']
                            ];
                        }, array_keys($lab_tests), $lab_tests)); ?>;
        const existingResults = <?php echo json_encode($existing_results); ?>;
        const diseases = ['Anemia', 'Infection', 'Diabetes', 'Cardiovascular', 'Thyroid Disorder'];

        const searchInput = document.getElementById('testSearch');
        const searchResults = document.getElementById('searchResults');
        const resultsBody = document.getElementById('resultsBody');

        // Load existing results on page load
        window.onload = () => {
            resultsBody.innerHTML = '';
            if (existingResults.length > 0) {
                existingResults.forEach(result => {
                    addRow({
                        name: result.test_name,
                        result: result.result,
                        disease: result.disease,
                        unit: tests.find(t => t.name === result.test_name)?.unit || '',
                        range: tests.find(t => t.name === result.test_name)?.range || ''
                    }, true);
                });
                document.getElementById('doctorNotes').value = existingResults[0].doctor_note || '';
            } else {
                addRow(); // Add an empty row if no results exist
            }
        };

        // Search functionality
        searchInput.addEventListener('input', () => {
            const query = searchInput.value.toLowerCase();
            searchResults.innerHTML = '';
            if (query) {
                const filteredTests = tests.filter(test => test.name.toLowerCase().includes(query));
                filteredTests.forEach(test => {
                    const div = document.createElement('div');
                    div.textContent = test.name;
                    div.onclick = () => addRow(test);
                    searchResults.appendChild(div);
                });
                searchResults.style.display = filteredTests.length ? 'block' : 'none';
            } else {
                searchResults.style.display = 'none';
            }
        });

        // Add a new test row
        function addRow(test = null, fromSaved = false) {
            const row = document.createElement('tr');
            const testOptions = tests.map(t => `<option value="${t.name}" ${test && test.name === t.name ? 'selected' : ''}>${t.name}</option>`).join('');
            const resultOptions = test ? test.results.map(r => `<option value="${r}" ${fromSaved && test && test.result === r ? 'selected' : ''}>${r}</option>`).join('') : '';
            const resultValue = fromSaved && test ? test.result : '';
            const status = fromSaved && test ? calculateStatus(test.name, test.result) : '';

            row.innerHTML = `
                <td>
                    <select onchange="updateRow(this)">
                        ${testOptions}
                    </select>
                </td>
                <td>
                    <div class="result-container">
                        <input type="text" class="result-input" value="${resultValue}" oninput="updateStatus(this)">
                        <select class="result-select" onchange="this.previousElementSibling.value = this.value; updateStatus(this.previousElementSibling)">
                            <option value="">Select...</option>
                            ${resultOptions}
                        </select>
                    </div>
                </td>
                <td><input type="text" value="${test ? test.unit : ''}" readonly></td>
                <td><input type="text" value="${test ? test.range : ''}" readonly></td>
                <td>
                    <select>
                        ${diseases.map(d => `<option value="${d}" ${fromSaved && test && test.disease === d ? 'selected' : ''}>${d}</option>`).join('')}
                    </select>
                </td>
                <td class="${status ? 'status-' + status.toLowerCase() : ''}">${status}</td>
                <td>
                    <div class="row-actions">
                        <button class="edit-btn" onclick="toggleEditRow(this)">Lock</button>
                        <button class="delete-btn" onclick="deleteRow(this)">Delete</button>
                    </div>
                </td>
            `;
            resultsBody.appendChild(row);
            searchInput.value = '';
            searchResults.style.display = 'none';
        }

        // Update row based on test selection
        function updateRow(select) {
            const row = select.closest('tr');
            const testName = select.value;
            const test = tests.find(t => t.name === testName);
            row.cells[2].querySelector('input').value = test.unit;
            row.cells[3].querySelector('input').value = test.range;
            const resultSelect = row.cells[1].querySelector('.result-select');
            resultSelect.innerHTML = `
                <option value="">Select...</option>
                ${test.results.map(r => `<option value="${r}">${r}</option>`).join('')}
            `;
            const resultInput = row.cells[1].querySelector('.result-input');
            resultInput.value = '';
            updateStatus(resultInput);
        }

        // Calculate status based on result and reference range
        function calculateStatus(testName, result) {
            if (!result) return '';
            const test = tests.find(t => t.name === testName);
            const value = parseFloat(result);
            if (isNaN(value)) return '';
            if (test.min && test.max) {
                if (value >= test.min && value <= test.max) return 'Normal';
                if (value < test.min) return 'Low';
                return 'High';
            }
            return '';
        }

        // Update status column
        function updateStatus(input) {
            const row = input.closest('tr');
            const testName = row.cells[0].querySelector('select').value;
            const result = input.value;
            const statusCell = row.cells[5];
            const status = calculateStatus(testName, result);
            statusCell.textContent = status;
            statusCell.className = status ? 'status-' + status.toLowerCase() : '';
        }

        // Toggle edit/lock row
        function toggleEditRow(button) {
            const row = button.closest('tr');
            const inputs = row.querySelectorAll('select, input:not([readonly])');
            const isLocked = button.textContent === 'Unlock';
            inputs.forEach(input => input.disabled = !isLocked);
            button.textContent = isLocked ? 'Lock' : 'Unlock';
            button.classList.toggle('active');
        }

        // Delete row
        function deleteRow(button) {
            if (confirm('Are you sure you want to delete this test result?')) {
                button.closest('tr').remove();
            }
        }

        // Save data to backend with validation
        function saveData() {
            const patientName = document.getElementById('patientName').value;
            if (!patientName) {
                alert('Patient Name is required!');
                return;
            }
            const results = Array.from(resultsBody.querySelectorAll('tr')).map(row => ({
                name: row.cells[0].querySelector('select').value,
                result: row.cells[1].querySelector('.result-input').value,
                unit: row.cells[2].querySelector('input').value,
                range: row.cells[3].querySelector('input').value,
                disease: row.cells[4].querySelector('select').value,
                status: row.cells[5].textContent
            }));

            if (results.length === 0 || results.some(r => !r.result)) {
                alert('At least one test result with a valid value is required!');
                return;
            }

            const data = {
                action: 'save_lab_results',
                patient_id: '<?php echo $patient_id; ?>',
                test_date: document.getElementById('testDate').value,
                doctor_notes: document.getElementById('doctorNotes').value,
                results
            };

            fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) {
                        window.location.reload(); // Reload to fetch updated results
                    }
                })
                .catch(error => {
                    alert('Error saving data: ' + error.message);
                });
        }

        // Clear form
        function clearForm() {
            if (confirm('Are you sure you want to clear the form? All unsaved data will be lost.')) {
                resultsBody.innerHTML = '';
                document.getElementById('doctorNotes').value = '';
                addRow();
            }
        }

        // Download form as PDF
        function downloadPDF() {
            const element = document.getElementById('formContainer');
            const opt = {
                margin: 0.5,
                filename: `Lab_Result_${document.getElementById('patientId').value}.pdf`,
                image: {
                    type: 'jpeg',
                    quality: 0.98
                },
                html2canvas: {
                    scale: 2
                },
                jsPDF: {
                    unit: 'in',
                    format: 'letter',
                    orientation: 'portrait'
                }
            };
            html2pdf().set(opt).from(element).save();
        }

        // Print form
        function printForm() {
            window.print();
        }
    </script>
</body>

</html>