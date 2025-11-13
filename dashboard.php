<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Get user info from session
$fullName = $_SESSION['full_name'] ?? $_SESSION['username'];
$username = $_SESSION['username'];
$role = $_SESSION['role'] ?? 'user';
$loginTime = $_SESSION['login_time'] ?? time();
$isAdmin = ($role === 'admin');

// Configuration
define('DATA_DIR', 'data/puroks/');

// Ensure data directory exists
if (!file_exists(DATA_DIR)) {
    mkdir(DATA_DIR, 0777, true);
}

// Get current purok from session or query string
$currentPurok = $_GET['purok'] ?? $_SESSION['current_purok'] ?? '';

// Handle purok selection
if (isset($_POST['select_purok']) && $isAdmin) {
    $currentPurok = $_POST['purok_name'];
    $_SESSION['current_purok'] = $currentPurok;
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Get sanitized filename for purok
function getPurokFilename($purokName) {
    $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', 
strtolower($purokName));
    return DATA_DIR . 'purok_' . $sanitized . '.json';
}

// Get list of all puroks
function getAllPuroks() {
    $puroks = [];
    $files = glob(DATA_DIR . 'purok_*.json');
    
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data && isset($data['metadata']['purok'])) {
            $puroks[] = [
                'name' => $data['metadata']['purok'],
                'file' => $file,
                'records' => count($data['records'] ?? []),
                'last_updated' => $data['metadata']['last_updated'] 
?? 'Never'
            ];
        }
    }
    
    return $puroks;
}

// Load data from JSON file
function loadData($purokName) {
    if (empty($purokName)) {
        return getDefaultData();
    }
    
    $filePath = getPurokFilename($purokName);
    
    if (file_exists($filePath)) {
        $json = file_get_contents($filePath);
        $data = json_decode($json, true);
        
        if ($data === null) {
            return getDefaultData($purokName);
        }
        
        return $data;
    }
    
    return getDefaultData($purokName);
}

// Get default data structure
function getDefaultData($purokName = '') {
    return [
        'metadata' => [
            'year' => date('Y'),
            'purok' => $purokName,
            'schedule' => '',
            'created_at' => date('Y-m-d H:i:s')
        ],
        'records' => []
    ];
}

// Save data to JSON file
function saveData($data, $purokName) {
    if (empty($purokName)) {
        throw new Exception('Purok name is required');
    }
    
    $filePath = getPurokFilename($purokName);
    
    $json = json_encode($data, JSON_PRETTY_PRINT | 
JSON_UNESCAPED_UNICODE);
    
    if (file_put_contents($filePath, $json) === false) {
        throw new Exception('Failed to save data to file');
    }
    
    return true;
}

// Load existing data
$data = loadData($currentPurok);
$allPuroks = getAllPuroks();
$message = '';
$action = $_POST['action'] ?? '';

// Handle form submissions (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    try {
        switch ($action) {
            case 'create_purok':
                $newPurokName = trim($_POST['new_purok_name'] ?? '');
                if (empty($newPurokName)) {
                    throw new Exception('Purok name cannot be empty');
                }
                
                // Check if purok already exists
                $existingFile = getPurokFilename($newPurokName);
                if (file_exists($existingFile)) {
                    throw new Exception('Purok already exists');
                }
                
                // Create new purok
                $newData = getDefaultData($newPurokName);
                $newData['metadata']['year'] = $_POST['year'] ?? 
date('Y');
                $newData['metadata']['schedule'] = $_POST['schedule'] ??
 '';
                saveData($newData, $newPurokName);
                
                $_SESSION['current_purok'] = $newPurokName;
                header('Location: ' . $_SERVER['PHP_SELF'] . 
'?success=purok_created');
                exit;
                break;
                
            case 'set_metadata':
                if (empty($currentPurok)) {
                    throw new Exception('No purok selected');
                }
                
                $data['metadata'] = [
                    'year' => $_POST['year'] ?? date('Y'),
                    'purok' => $currentPurok,
                    'schedule' => $_POST['schedule'] ?? '',
                    'last_updated' => date('Y-m-d H:i:s'),
                    'created_at' => $data['metadata']['created_at'] 
?? date('Y-m-d H:i:s')
                ];
                saveData($data, $currentPurok);
                header('Location: ' . $_SERVER['PHP_SELF'] . 
'?success=metadata');
                exit;
                break;
                
            case 'add_record':
                if (empty($currentPurok)) {
                    throw new Exception('No purok selected');
                }
                
                $record = [
                    'id' => uniqid('record_', true),
                    'number' => count($data['records']) + 1,
                    'name' => $_POST['name'] ?? '',
                    'residual' => floatval($_POST['residual'] ?? 0),
                    'biodegradable' => 
floatval($_POST['biodegradable'] ?? 0),
                    'glass' => floatval($_POST['glass'] ?? 0),
                    'plastics' => floatval($_POST['plastics'] ?? 0),
                    'metal' => floatval($_POST['metal'] ?? 0),
                    'paper' => floatval($_POST['paper'] ?? 0),
                    'hazardous' => floatval($_POST['hazardous'] ?? 
0),
                    'bulky' => floatval($_POST['bulky'] ?? 0),
                    'others' => floatval($_POST['others'] ?? 0),
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                $record['total'] = $record['residual'] + 
$record['biodegradable'] + 
                                 $record['glass'] + $record['plastics'] +
 
                                 $record['metal'] + $record['paper'] + 
                                 $record['hazardous'] + $record['bulky']
 + 
                                 $record['others'];
                
                $data['records'][] = $record;
                $data['metadata']['last_updated'] = date('Y-m-d H:i:s');
                saveData($data, $currentPurok);
                header('Location: ' . $_SERVER['PHP_SELF'] . 
'?success=added');
                exit;
                break;
                
            case 'edit_record':
                if (empty($currentPurok)) {
                    throw new Exception('No purok selected');
                }
                
                $id = $_POST['record_id'] ?? '';
                foreach ($data['records'] as &$record) {
                    if ($record['id'] === $id) {
                        $record['name'] = $_POST['name'] ?? 
$record['name'];
                        $record['residual'] = 
floatval($_POST['residual'] ?? 0);
                        $record['biodegradable'] = 
floatval($_POST['biodegradable'] ?? 0);
                        $record['glass'] = floatval($_POST['glass'] ?? 
0);
                        $record['plastics'] = 
floatval($_POST['plastics'] ?? 0);
                        $record['metal'] = floatval($_POST['metal'] ?? 
0);
                        $record['paper'] = floatval($_POST['paper'] ?? 
0);
                        $record['hazardous'] = 
floatval($_POST['hazardous'] ?? 0);
                        $record['bulky'] = floatval($_POST['bulky'] ?? 
0);
                        $record['others'] = floatval($_POST['others'] ??
 0);
                        $record['updated_at'] = date('Y-m-d H:i:s');
                        
                        $record['total'] = $record['residual'] + 
$record['biodegradable'] + 
                                         $record['glass'] + 
$record['plastics'] + 
                                         $record['metal'] + 
$record['paper'] + 
                                         $record['hazardous'] + 
$record['bulky'] + 
                                         $record['others'];
                        break;
                    }
                }
                $data['metadata']['last_updated'] = date('Y-m-d H:i:s');
                saveData($data, $currentPurok);
                header('Location: ' . $_SERVER['PHP_SELF'] . 
'?success=updated');
                exit;
                break;
                
            case 'delete_record':
                if (empty($currentPurok)) {
                    throw new Exception('No purok selected');
                }
                
                $id = $_POST['record_id'] ?? '';
                $data['records'] = array_filter($data['records'], 
function($r) use ($id) {
                    return $r['id'] !== $id;
                });
                $data['records'] = array_values($data['records']);
                
                foreach ($data['records'] as $index => &$record) {
                    $record['number'] = $index + 1;
                }
                
                $data['metadata']['last_updated'] = date('Y-m-d H:i:s');
                saveData($data, $currentPurok);
                header('Location: ' . $_SERVER['PHP_SELF'] . 
'?success=deleted');
                exit;
                break;
                
            case 'clear_all':
                if (empty($currentPurok)) {
                    throw new Exception('No purok selected');
                }
                
                $data['records'] = [];
                $data['metadata']['last_updated'] = date('Y-m-d H:i:s');
                saveData($data, $currentPurok);
                header('Location: ' . $_SERVER['PHP_SELF'] . 
'?success=cleared');
                exit;
                break;
                
            case 'delete_purok':
                $purokToDelete = $_POST['purok_to_delete'] ?? '';
                if (!empty($purokToDelete)) {
                    $fileToDelete = getPurokFilename($purokToDelete);
                    if (file_exists($fileToDelete)) {
                        unlink($fileToDelete);
                        if ($currentPurok === $purokToDelete) {
                            $_SESSION['current_purok'] = '';
                        }
                    }
                }
                header('Location: ' . $_SERVER['PHP_SELF'] . 
'?success=purok_deleted');
                exit;
                break;
                
            case 'export_csv':
                if (empty($currentPurok)) {
                    throw new Exception('No purok selected');
                }
                exportToCSV($data['records'], $data['metadata']);
                exit;
                
            case 'download_json':
                if (empty($currentPurok)) {
                    throw new Exception('No purok selected');
                }
                downloadJSON($data);
                exit;

            case 'view_comparison':
                // This will be handled in the HTML display section
                exit;
                break;
        }
        
        $data = loadData($currentPurok);
        
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
    }
}

// Check for success messages from redirect
$successType = $_GET['success'] ?? '';
if ($successType) {
    switch ($successType) {
        case 'purok_created':
            $message = "✅ New Purok created successfully!";
            break;
        case 'purok_deleted':
            $message = "✅ Purok deleted successfully!";
            break;
        case 'metadata':
            $message = "✅ Collection information saved!";
            break;
        case 'added':
            $message = "✅ Record added successfully!";
            break;
        case 'updated':
            $message = "✅ Record updated successfully!";
            break;
        case 'deleted':
            $message = "✅ Record deleted successfully!";
            break;
        case 'cleared':
            $message = "✅ All records cleared!";
            break;
    }
}

// Calculate statistics
function calculateStats($records) {
    $stats = [
        'total_residual' => 0,
        'total_biodegradable' => 0,
        'total_glass' => 0,
        'total_plastics' => 0,
        'total_metal' => 0,
        'total_paper' => 0,
        'total_hazardous' => 0,
        'total_bulky' => 0,
        'total_others' => 0,
        'grand_total' => 0,
        'recyclable_total' => 0,
        'compostable_total' => 0,
        'recycling_rate' => 0,
        'composting_rate' => 0,
        'diversion_rate' => 0
    ];
    
    foreach ($records as $record) {
        $stats['total_residual'] += $record['residual'];
        $stats['total_biodegradable'] += $record['biodegradable'];
        $stats['total_glass'] += $record['glass'];
        $stats['total_plastics'] += $record['plastics'];
        $stats['total_metal'] += $record['metal'];
        $stats['total_paper'] += $record['paper'];
        $stats['total_hazardous'] += $record['hazardous'];
        $stats['total_bulky'] += $record['bulky'];
        $stats['total_others'] += $record['others'];
        $stats['grand_total'] += $record['total'];
    }
    
    $stats['recyclable_total'] = $stats['total_glass'] + 
$stats['total_plastics'] + 
                                  $stats['total_metal'] + 
$stats['total_paper'];
    $stats['compostable_total'] = $stats['total_biodegradable'];
    
    if ($stats['grand_total'] > 0) {
        $stats['recycling_rate'] = ($stats['recyclable_total'] / 
$stats['grand_total']) * 100;
        $stats['composting_rate'] = ($stats['compostable_total'] / 
$stats['grand_total']) * 100;
        $stats['diversion_rate'] = (($stats['recyclable_total'] + 
$stats['compostable_total']) / $stats['grand_total']) * 100;
    }
    
    return $stats;
}

function exportToCSV($records, $metadata) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="waste_' . 
preg_replace('/[^a-zA-Z0-9]/', '_', $metadata['purok']) . '_' . 
date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    fputcsv($output, ['Year', $metadata['year']]);
    fputcsv($output, ['Purok', $metadata['purok']]);
    fputcsv($output, ['Schedule', $metadata['schedule']]);
    fputcsv($output, []);
    
    fputcsv($output, ['#', 'Household/Establishment', 'Residual (kg)', 
'Biodegradable (kg)', 
                      'Glass (kg)', 'Plastics (kg)', 'Metal/Tin (kg)', 
'Paper (kg)', 
                      'Hazardous (pcs)', 'Bulky (pcs)', 'Others', 'Total
 (kg)']);
    
    foreach ($records as $record) {
        fputcsv($output, [
            $record['number'],
            $record['name'],
            $record['residual'],
            $record['biodegradable'],
            $record['glass'],
            $record['plastics'],
            $record['metal'],
            $record['paper'],
            $record['hazardous'],
            $record['bulky'],
            $record['others'],
            $record['total']
        ]);
    }
    
    fclose($output);
}

// Function to get statistics for all puroks
function getAllPuroksWithStats() {
    $puroksWithStats = [];
    $files = glob(DATA_DIR . 'purok_*.json');
    
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if ($data && isset($data['metadata']['purok'])) {
            $stats = calculateStats($data['records'] ?? []);
            $puroksWithStats[] = [
                'name' => $data['metadata']['purok'],
                'year' => $data['metadata']['year'] ?? 'N/A',
                'schedule' => $data['metadata']['schedule'] ?? 'N/A',
                'record_count' => count($data['records'] ?? []),
                'stats' => $stats,
                'last_updated' => $data['metadata']['last_updated'] ?? 'Never'
            ];
        }
    }
    
    return $puroksWithStats;
}

function downloadJSON($data) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="waste_' . 
preg_replace('/[^a-zA-Z0-9]/', '_', $data['metadata']['purok']) . '_' . 
date('Y-m-d') . '.json"');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

$stats = calculateStats($data['records']);
$editMode = isset($_GET['edit']) ? $_GET['edit'] : null;
$editRecord = null;

if ($editMode && $isAdmin) {
    foreach ($data['records'] as $record) {
        if ($record['id'] === $editMode) {
            $editRecord = $record;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, 
initial-scale=1.0">
    <title>Multi-Purok Waste Collection System</title>
    
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, 
sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 
100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 
100%);
            color: white;
            padding: 20px 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: 15px 15px 0 0;
            margin-bottom: -1px;
        }

        /* --- LOGO CSS ADDITIONS --- */
        .navbar .header-content {
            display: flex; 
            align-items: center;
        }
        
        .navbar .logo {
            width: 60px;
            height: 60px;
            object-fit: contain;
            margin-right: 15px;
        }
        /* --- END LOGO CSS ADDITIONS --- */
        
        .navbar h1 {
            font-size: 24px;
        }
        
        .navbar .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .badge {
            display: inline-block;
            padding: 6px 12px;
            background: rgba(255,255,255,0.2);
            color: white;
            border-radius: 20px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .purok-selector {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 
100%);
            padding: 25px 40px;
            color: white;
        }
        
        .purok-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        
        .purok-tab {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .purok-tab:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        .purok-tab.active {
            background: white;
            color: #4facfe;
        }
        
        .purok-tab .count {
            background: rgba(0,0,0,0.2);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
        }
        
        .purok-tab.active .count {
            background: #4facfe;
            color: white;
        }
        
        .purok-tab .delete-btn {
            background: rgba(220, 53, 69, 0.8);
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 10px;
            margin-left: 8px;
        }
        
        .purok-tab .delete-btn:hover {
            background: rgba(220, 53, 69, 1);
        }
        
        .new-purok-form {
            background: rgba(255,255,255,0.15);
            padding: 20px;
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .new-purok-form h3 {
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .new-purok-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 10px;
            align-items: end;
        }
        
        .access-denied {
            background: #fff3cd;
            color: #856404;
            padding: 20px;
            border-radius: 8px;
            margin: 20px;
            text-align: center;
            border: 2px solid #ffc107;
        }
        
        .access-denied h3 {
            margin-bottom: 10px;
            font-size: 20px;
        }
        
        .content {
            padding: 40px;
        }
        
        .no-purok-selected {
            text-align: center;
            padding: 80px 20px;
            color: #999;
        }
        
        .no-purok-selected-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .section {
            margin-bottom: 30px;
        }
        
        .section-title {
            color: #667eea;
            font-size: 20px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
            font-size: 13px;
        }
        
        input, select {
            padding: 10px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 
100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: transform 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-danger {
            background: #dc3545;
        }
        
        .btn-success {
            background: #28a745;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-card.green {
            border-left-color: #28a745;
        }
        
        .stat-card.orange {
            border-left-color: #ffc107;
        }
        
        .stat-card.red {
            border-left-color: #dc3545;
        }

        /* --- ML FORECAST STYLING --- */
        .stat-card.ml-forecast {
            border-left-color: #6f42c1; /* Purple */
            background: #f8f7ff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .ml-forecast .stat-value {
            color: #6f42c1;
            font-size: 36px;
        }

        .ml-forecast-btn {
            background: #6f42c1;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 10px;
            transition: background 0.2s;
        }

        .ml-forecast-btn:hover {
            background: #5a3597;
        }
        /* --- END ML FORECAST STYLING --- */
        
        .stat-label {
            color: #666;
            font-size: 13px;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }
        
        .stat-unit {
            font-size: 16px;
            color: #999;
            margin-left: 5px;
        }
        
        .rate-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 
100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
        }
        
        .rate-card h3 {
            font-size: 16px;
            margin-bottom: 10px;
            opacity: 0.9;
        }
        
        .rate-value {
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 13px;
        }
        
        th {
            background: #667eea;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #5568d3;
        }
        
        td {
            padding: 10px 8px;
            border: 1px solid #e9ecef;
        }
        
        tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        tr:hover {
            background: #e7f3ff;
        }
        
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .edit-banner {
            background: #fff3cd;
            color: #856404;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .file-info {
            background: rgba(102, 126, 234, 0.1);
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #333;
        }

        .comparison-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-top: 20px;
        }

        .comparison-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .comparison-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .purok-comparison-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3);
        }

        .purok-comparison-card h3 {
            font-size: 20px;
            margin-bottom: 15px;
            border-bottom: 2px solid rgba(255,255,255,0.3);
            padding-bottom: 10px;
        }

        .comparison-stat {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
        }

        .comparison-stat-label {
            opacity: 0.9;
        }

        .comparison-stat-value {
            font-weight: bold;
        }

        .comparison-table {
            width: 100%;
            overflow-x: auto;
            margin-top: 20px;
        }

        .comparison-table table {
            min-width: 1000px;
        }

        .comparison-table th {
            background: #667eea;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .best-performer {
            background: #d4edda !important;
            font-weight: bold;
        }

        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .back-btn {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        /* --- Modal CSS --- */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0;
            top: 0;
            width: 100%; 
            height: 100%; 
            overflow: auto; 
            background-color: rgba(0,0,0,0.4); 
            padding-top: 60px;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto; 
            padding: 30px;
            border-radius: 12px;
            width: 80%; 
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            animation-name: animatetop;
            animation-duration: 0.4s
        }

        .close-btn {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }

        .close-btn:hover,
        .close-btn:focus {
            color: #000;
            text-decoration: none;
            cursor: pointer;
        }

        @keyframes animatetop {
            from {top: -300px; opacity: 0}
            to {top: 0; opacity: 1}
        }
        /* --- End Modal CSS --- */
                
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .new-purok-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="navbar">
            <div class="header-content">
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>">
                    <img src="logo1.jpg" alt="Company Logo" class="logo">
                </a>
                <h1>🧭 Multi-Purok Waste Management</h1>
            </div>
            <div class="user-info">
                <span><?php echo htmlspecialchars($fullName); 
?> <span class="badge"><?php echo htmlspecialchars($role); 
?></span></span>
                <a href="logout.php" 
class="logout-btn">Logout</a>
            </div>
        </div>
        
        <div class="purok-selector">
            <h2 style="margin-bottom: 15px;">🗺️ Select 
Purok</h2>
            
            <?php if (!empty($allPuroks) && count($allPuroks) > 1): ?>
    <div style="margin-top: 20px;">
        <a href="?view=comparison" class="btn" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
            📊 Compare All Puroks
        </a>
    </div>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <div class="purok-tabs">
                    <?php foreach ($allPuroks as $purok): ?>
                        <a href="?purok=<?php echo 
urlencode($purok['name']); ?>" 
                           class="purok-tab <?php echo $currentPurok 
=== $purok['name'] ? 'active' : ''; ?>">
                            <span><?php echo 
htmlspecialchars($purok['name']); ?></span>
                            <span class="count"><?php echo 
$purok['records']; ?> records</span>
                            <?php if ($currentPurok === 
$purok['name']): ?>
                                <form method="POST" style="display: 
inline; margin: 0;" 
                                      onsubmit="return confirm('Delete 
<?php echo htmlspecialchars($purok['name']); ?> and all its 
data?');">
                                    <input type="hidden" 
name="action" value="delete_purok">
                                    <input type="hidden" 
name="purok_to_delete" value="<?php echo 
htmlspecialchars($purok['name']); ?>">
                                    <button type="submit" 
class="delete-btn" onclick="event.stopPropagation();">🗑️ 
Delete</button>
                                </form>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="new-purok-form">
                    <h3>➕ Create New Purok</h3>
                    <form method="POST">
                        <input type="hidden" name="action" 
value="create_purok">
                        <div class="new-purok-grid">
                            <div class="form-group">
                                <label style="color: white;">Purok
 Name *</label>
                                <input type="text" 
name="new_purok_name" placeholder="e.g., Purok 1, Purok Centro" 
required>
                            </div>
                            <div class="form-group">
                                <label style="color: 
white;">Year</label>
                                <input type="number" name="year" 
value="<?php echo date('Y'); ?>" required>
                            </div>
                            <div class="form-group">
                                <label style="color: 
white;">Collection Schedule</label>
                                <input type="text" name="schedule" 
placeholder="e.g., Monday & Thursday">
                            </div>
                            <button type="submit" class="btn" 
style="align-self: end;">Create Purok</button>
                        </div>
                    </form>
                </div>

            <?php else: ?>
                <div class="purok-tabs">
                    <?php foreach ($allPuroks as $purok): ?>
                        <a href="?purok=<?php echo 
urlencode($purok['name']); ?>" 
                           class="purok-tab <?php echo $currentPurok 
=== $purok['name'] ? 'active' : ''; ?>">
                            <span><?php echo 
htmlspecialchars($purok['name']); ?></span>
                            <span class="count"><?php echo 
$purok['records']; ?> records</span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if (empty($allPuroks)): ?>
                    <p style="color: rgba(255,255,255,0.8);">No 
puroks available yet. Please contact an administrator.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>









        
        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo strpos($message, 
'❌') !== false ? 'error' : ''; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$isAdmin): ?>
                <div class="access-denied">
                    <h3>🔒 Limited Access</h3>
                    <p>You are viewing the system as a regular 
user. Household names and detailed records are hidden for 
privacy.</p>
                    <p>Only administrators can view and manage 
household waste collection data.</p>
                </div>
            <?php endif; ?>
            
            <?php if (empty($currentPurok)): ?>
                <div class="no-purok-selected">
                    <div 
class="no-purok-selected-icon">🗺️</div>
                    <h2>No Purok Selected</h2>
                    <p><?php echo $isAdmin ? 'Select an 
existing purok or create a new one above to get started.' : 'Select a Purok from the list above to view the summary statistics.'; ?></p>
                </div>
            <?php else: ?>
                <div class="file-info">
                    Current Purok: <strong><?php echo 
htmlspecialchars($data['metadata']['purok']); ?></strong> | 
Year: <strong><?php echo htmlspecialchars($data['metadata']['year']); ?></strong> | 
Schedule: <strong><?php echo htmlspecialchars($data['metadata']['schedule']); ?></strong> | 
Last Updated: <strong><?php echo $data['metadata']['last_updated'] ?? 'N/A'; ?></strong>
                </div>
                
                <?php if ($isAdmin): ?>
                    <div class="section">
                        <h2 class="section-title">⚙️ Collection Settings</h2>
                        <form method="POST">
                            <input type="hidden" name="action" value="set_metadata">
                            <div class="form-grid" style="grid-template-columns: 1fr 1fr auto;">
                                <div class="form-group">
                                    <label>Year</label>
                                    <input type="number" name="year" value="<?php echo htmlspecialchars($data['metadata']['year'] ?? date('Y')); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Collection Schedule</label>
                                    <input type="text" name="schedule" value="<?php echo htmlspecialchars($data['metadata']['schedule'] ?? ''); ?>" placeholder="e.g., Monday & Thursday">
                                </div>
                                <button type="submit" class="btn btn-secondary" style="align-self: flex-end;">Save Settings</button>
                            </div>
                        </form>
                    </div>
                
                    <hr>
                <?php endif; ?>
                
                <div class="section">
                    <h2 class="section-title">📈 Data Analytics and Graphs</h2>
                    <div class="stats-grid" style="grid-template-columns: 1fr 1fr;">
                        
                        <div class="stat-card">
                            <h3 class="stat-label" style="color: #667eea; font-size: 16px;">Waste Composition Breakdown (in kg)</h3>
                            <canvas id="compositionChart"></canvas>
                        </div>

                        <div class="rate-card">
                            <h3>Total Waste Diversion Rate</h3>
                            <div class="rate-value" id="diversionRateDisplay">
                                <?php echo number_format($stats['diversion_rate'], 1); ?>%
                            </div>
                            <p style="opacity: 0.7;">(Recyclable + Biodegradable)</p>
                        </div>
                    </div>
                </div>

                <hr>

                <div class="section">
                    <h2 class="section-title">📊 Statistics Summary</h2>
                    <div class="stats-grid">
                        <div class="stat-card red">
                            <div class="stat-label">Total Residual Waste (kg)</div>
                            <div class="stat-value"><?php echo number_format($stats['total_residual'], 2); ?><span class="stat-unit">kg</span></div>
                        </div>
                        <div class="stat-card green">
                            <div class="stat-label">Total Biodegradable (Compostable) (kg)</div>
                            <div class="stat-value"><?php echo number_format($stats['total_biodegradable'], 2); ?><span class="stat-unit">kg</span></div>
                        </div>
                        <div class="stat-card orange">
                            <div class="stat-label">Total Recyclable Waste (kg)</div>
                            <div class="stat-value"><?php echo number_format($stats['recyclable_total'], 2); ?><span class="stat-unit">kg</span></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">GRAND TOTAL WASTE (kg)</div>
                            <div class="stat-value"><?php echo number_format($stats['grand_total'], 2); ?><span class="stat-unit">kg</span></div>
                        </div>
                    </div>
                    
                    <div class="stats-grid">
                         <div class="stat-card">
                            <div class="stat-label">Recycling Rate</div>
                            <div class="stat-value"><?php echo number_format($stats['recycling_rate'], 1); ?><span class="stat-unit">%</span></div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-label">Composting Rate</div>
                            <div class="stat-value"><?php echo number_format($stats['composting_rate'], 1); ?><span class="stat-unit">%</span></div>
                        </div>
                        <div class="stat-card ml-forecast">
                            <div>
                                <div class="stat-label">
                                    🤖 ML Forecast: Next Residual Waste (kg)
                                </div>
                                <div class="stat-value" id="residualForecast">...<span class="stat-unit">kg</span></div>
                                <p style="font-size: 11px; color: #999;" id="mlForecastNote">(Based on historical trend using Linear Regression)</p>
                            </div>
                            <?php if ($isAdmin): ?>
                                <button type="button" class="ml-forecast-btn" id="ml-details-btn">
                                    View ML Model Details
                                </button>
                            <?php endif; ?>
                        </div>
                        </div>
                </div>

                <hr>

                <?php if ($isAdmin): ?>
                    <div class="section">
                        <h2 class="section-title"><?php echo $editMode ? '✏️ Edit Record #' . htmlspecialchars($editRecord['number']) : '➕ Add New Collection Record'; ?></h2>
                        <?php if ($editMode): ?>
                            <div class="edit-banner">
                                <span>You are currently editing record for <strong><?php echo htmlspecialchars($editRecord['name']); ?></strong>.</span>
                                <a href="<?php echo $_SERVER['PHP_SELF'] . '?purok=' . urlencode($currentPurok); ?>" class="btn btn-small btn-secondary">Cancel Edit</a>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="<?php echo $editMode ? 'edit_record' : 'add_record'; ?>">
                            <?php if ($editMode): ?>
                                <input type="hidden" name="record_id" value="<?php echo htmlspecialchars($editRecord['id']); ?>">
                            <?php endif; ?>
                            
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label>Household / Establishment Name *</label>
                                <input type="text" name="name" placeholder="e.g., Household 1, Store XYZ" 
                                       value="<?php echo htmlspecialchars($editRecord['name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Residual (kg)</label>
                                    <input type="number" step="0.01" name="residual" value="<?php echo htmlspecialchars($editRecord['residual'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Biodegradable (kg)</label>
                                    <input type="number" step="0.01" name="biodegradable" value="<?php echo htmlspecialchars($editRecord['biodegradable'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Glass (kg)</label>
                                    <input type="number" step="0.01" name="glass" value="<?php echo htmlspecialchars($editRecord['glass'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Plastics (kg)</label>
                                    <input type="number" step="0.01" name="plastics" value="<?php echo htmlspecialchars($editRecord['plastics'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Metal/Tin (kg)</label>
                                    <input type="number" step="0.01" name="metal" value="<?php echo htmlspecialchars($editRecord['metal'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Paper (kg)</label>
                                    <input type="number" step="0.01" name="paper" value="<?php echo htmlspecialchars($editRecord['paper'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Hazardous (pcs)</label>
                                    <input type="number" step="1" name="hazardous" value="<?php echo htmlspecialchars($editRecord['hazardous'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Bulky (pcs)</label>
                                    <input type="number" step="1" name="bulky" value="<?php echo htmlspecialchars($editRecord['bulky'] ?? 0); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Others (kg/pcs)</label>
                                    <input type="number" step="0.01" name="others" value="<?php echo htmlspecialchars($editRecord['others'] ?? 0); ?>" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-success" style="margin-top: 15px;"><?php echo $editMode ? 'Save Changes' : 'Add Record'; ?></button>
                        </form>
                    </div>
                
                    <hr>
                <?php endif; ?>
                
                <div class="section">
                    <h2 class="section-title">📦 Collection Records (<?php echo count($data['records']); ?>)</h2>
                    
                    <?php if (empty($data['records'])): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">🗑️</div>
                            <p>No records have been added for this Purok yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="actions">
                            <form method="POST" onsubmit="return confirm('Are you sure you want to clear ALL records for this Purok?');">
                                <input type="hidden" name="action" value="clear_all">
                                <button type="submit" class="btn btn-danger">Clear All Records</button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="action" value="export_csv">
                                <button type="submit" class="btn btn-warning">Export to CSV</button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="action" value="download_json">
                                <button type="submit" class="btn btn-secondary">Download Raw JSON</button>
                            </form>
                        </div>

                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <?php if ($isAdmin): ?><th>Household/Establishment</th><?php endif; ?>
                                    <th>Residual (kg)</th>
                                    <th>Biodegradable (kg)</th>
                                    <th>Glass (kg)</th>
                                    <th>Plastics (kg)</th>
                                    <th>Metal/Tin (kg)</th>
                                    <th>Paper (kg)</th>
                                    <th>Hazardous (pcs)</th>
                                    <th>Bulky (pcs)</th>
                                    <th>Others</th>
                                    <th>Total (kg)</th>
                                    <?php if ($isAdmin): ?><th>Actions</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data['records'] as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['number']); ?></td>
                                        <?php if ($isAdmin): ?>
                                            <td><?php echo htmlspecialchars($record['name']); ?></td>
                                        <?php endif; ?>
                                        <td><?php echo number_format($record['residual'], 2); ?></td>
                                        <td><?php echo number_format($record['biodegradable'], 2); ?></td>
                                        <td><?php echo number_format($record['glass'], 2); ?></td>
                                        <td><?php echo number_format($record['plastics'], 2); ?></td>
                                        <td><?php echo number_format($record['metal'], 2); ?></td>
                                        <td><?php echo number_format($record['paper'], 2); ?></td>
                                        <td><?php echo number_format($record['hazardous'], 0); ?></td>
                                        <td><?php echo number_format($record['bulky'], 0); ?></td>
                                        <td><?php echo number_format($record['others'], 2); ?></td>
                                        <td><strong><?php echo number_format($record['total'], 2); ?></strong></td>
                                        
                                        <?php if ($isAdmin): ?>
                                            <td style="width: 1%;">
                                                <a href="?purok=<?php echo urlencode($currentPurok); ?>&edit=<?php echo urlencode($record['id']); ?>" class="btn btn-small btn-secondary">Edit</a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this record?');">
                                                    <input type="hidden" name="action" value="delete_record">
                                                    <input type="hidden" name="record_id" value="<?php echo htmlspecialchars($record['id']); ?>">
                                                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <div id="mlModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <h2>🤖 Machine Learning Model Details</h2>
            <p><strong>Model:</strong> Simple Linear Regression</p>
            <p><strong>Prediction:</strong> Residual Waste (kg) for next collection.</p>
            <hr style="margin: 15px 0;">
            <p><strong>Predicted Value (Ŷ):</strong> <strong style="color: #6f42c1; font-size: 20px;" id="modalForecast">...</strong> kg</p>
            <p><strong>Model Equation:</strong> Ŷ = Intercept + (Slope * X)</p>
            <p><strong>Intercept (a):</strong> <span id="modalIntercept">...</span></p>
            <p><strong>Slope (b):</strong> <span id="modalSlope">...</span></p>
            <p style="font-size: 11px; margin-top: 15px;">*X is the record number (n+1) and Ŷ is the forecasted residual waste. The slope indicates the kg/record trend.</p>
        </div>
    </div>
    <?php if (!empty($currentPurok)): ?>
    <script>
        $(document).ready(function() {
            // PHP stats are converted to a JavaScript object
            const stats = <?php echo json_encode($stats); ?>;
            // Pass the raw records array for ML/DS calculations
            const records = <?php echo json_encode($data['records']); ?>; 

            // Variables to store the regression results globally for the modal
            let regressionResults = null;

            // --- ML FUNCTION: Simple Linear Regression for Residual Waste Forecasting ---
            
            function simpleLinearRegression(records) {
                if (records.length < 2) {
                    return { slope: 0, intercept: 0, forecast: 0 };
                }

                // Initialize variables for the formula: Y = a + bX
                let sumX = 0; // Sum of record numbers (X)
                let sumY = 0; // Sum of residual waste (Y)
                let sumXY = 0; // Sum of X * Y
                let sumX2 = 0; // Sum of X^2
                const n = records.length;

                records.forEach((record) => {
                    // X = record number (1, 2, 3...)
                    const x = record.number; 
                    // Y = residual waste
                    const y = record.residual;
                    
                    sumX += x;
                    sumY += y;
                    sumXY += x * y;
                    sumX2 += x * x;
                });

                const meanX = sumX / n;
                const meanY = sumY / n;

                // Calculate slope (b)
                // b = (N * ΣXY - (ΣX * ΣY)) / (N * ΣX² - (ΣX)²)
                const slopeNumerator = (n * sumXY) - (sumX * sumY);
                const slopeDenominator = (n * sumX2) - (sumX * sumX);

                if (slopeDenominator === 0) {
                    // Fallback: use the mean of Y
                    return { slope: 0, intercept: meanY, forecast: meanY };
                }

                const slope = slopeNumerator / slopeDenominator;
                // Calculate intercept (a)
                // a = Ȳ - b * X̄
                const intercept = meanY - (slope * meanX);
                
                // Forecast for the next record (X = n + 1)
                const nextX = n + 1;
                let forecast = intercept + (slope * nextX);
                
                // Residual waste cannot be negative
                forecast = Math.max(0, forecast);

                return { 
                    slope: slope, 
                    intercept: intercept, 
                    forecast: forecast,
                    nextX: nextX
                };
            }

            // Function to run the forecast and update the UI
            function updateForecastUI() {
                if (records.length > 1) {
                    regressionResults = simpleLinearRegression(records);

                    // Update the Stat Card
                    $('#residualForecast').text(regressionResults.forecast.toFixed(2));
                    $('#mlForecastNote').text('(Based on historical trend using Linear Regression)');

                    // Update the Modal Content
                    $('#modalForecast').text(regressionResults.forecast.toFixed(2));
                    $('#modalIntercept').text(regressionResults.intercept.toFixed(4));
                    $('#modalSlope').text(regressionResults.slope.toFixed(4));
                    
                } else {
                     $('#residualForecast').text('N/A');
                     $('#mlForecastNote').text('(Need 2+ records for trend analysis)');
                     $('#ml-details-btn').prop('disabled', true);
                }
            }

            // Run the forecast on page load
            updateForecastUI();
            
            // --- UI/Modal Handling ---
            
            const modal = $('#mlModal');
            const btn = $('#ml-details-btn');
            const span = $('.close-btn');

            // When the user clicks the button, open the modal 
            btn.on('click', function() {
                if (regressionResults && records.length > 1) {
                    modal.css('display', 'block');
                }
            });

            // When the user clicks on <span> (x), close the modal
            span.on('click', function() {
                modal.css('display', 'none');
            });

            // When the user clicks anywhere outside of the modal, close it
            $(window).on('click', function(event) {
                if (event.target == modal[0]) {
                    modal.css('display', 'none');
                }
            });

            // --- 1. Waste Composition Chart (Doughnut) ---
            const compositionData = {
                labels: [
                    'Residual', 
                    'Biodegradable', 
                    'Glass', 
                    'Plastics', 
                    'Metal/Tin', 
                    'Paper',
                    'Hazardous/Bulky/Others'
                ],
                datasets: [{
                    data: [
                        stats.total_residual, 
                        stats.total_biodegradable, 
                        stats.total_glass, 
                        stats.total_plastics, 
                        stats.total_metal, 
                        stats.total_paper,
                        stats.total_hazardous + stats.total_bulky + stats.total_others // Grouping for visual clarity
                    ],
                    backgroundColor: [
                        '#dc3545', // Red (Residual)
                        '#28a745', // Green (Biodegradable)
                        '#007bff', // Blue (Glass)
                        '#ffc107', // Yellow (Plastics)
                        '#6c757d', // Gray (Metal/Tin)
                        '#17a2b8', // Cyan (Paper)
                        '#6f42c1'  // Purple (Others)
                    ],
                    hoverOffset: 8,
                    borderWidth: 1 
                }]
            };

            const compositionConfig = {
                type: 'doughnut',
                data: compositionData,
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                        },
                        title: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed !== null) {
                                        label += context.parsed.toFixed(2) + ' kg';
                                    }
                                    return label;
                                }
                            }
                        }
                    }
                },
            };

            const compositionChart = new Chart(
                document.getElementById('compositionChart'),
                compositionConfig
            );
        });
    </script>
    <?php endif; ?>

<?php if (isset($_GET['view']) && $_GET['view'] === 'comparison'): ?>
    <div class="content">
        <div class="comparison-container">
            <div class="comparison-header">
                <h2 style="color: #667eea; font-size: 28px;">📊 Purok Comparison Dashboard</h2>
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="back-btn">← Back to Main Dashboard</a>
            </div>

            <?php 
            $allPuroksData = getAllPuroksWithStats();
            
            if (empty($allPuroksData)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <p>No purok data available for comparison.</p>
                </div>
            <?php else: ?>
                
                <h3 style="color: #667eea; margin-bottom: 20px;">Overview Summary</h3>
                <div class="comparison-grid">
                    <?php foreach ($allPuroksData as $purok): ?>
                        <div class="purok-comparison-card">
                            <h3>🏘️ <?php echo htmlspecialchars($purok['name']); ?></h3>
                            <div class="comparison-stat">
                                <span class="comparison-stat-label">Total Records:</span>
                                <span class="comparison-stat-value"><?php echo $purok['record_count']; ?></span>
                            </div>
                            <div class="comparison-stat">
                                <span class="comparison-stat-label">Total Waste:</span>
                                <span class="comparison-stat-value"><?php echo number_format($purok['stats']['grand_total'], 2); ?> kg</span>
                            </div>
                            <div class="comparison-stat">
                                <span class="comparison-stat-label">Diversion Rate:</span>
                                <span class="comparison-stat-value"><?php echo number_format($purok['stats']['diversion_rate'], 1); ?>%</span>
                            </div>
                            <div class="comparison-stat">
                                <span class="comparison-stat-label">Recycling Rate:</span>
                                <span class="comparison-stat-value"><?php echo number_format($purok['stats']['recycling_rate'], 1); ?>%</span>
                            </div>
                            <div class="comparison-stat">
                                <span class="comparison-stat-label">Schedule:</span>
                                <span class="comparison-stat-value"><?php echo htmlspecialchars($purok['schedule']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h3 style="color: #667eea; margin: 40px 0 20px 0;">Detailed Metrics Comparison</h3>
                <div class="comparison-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Purok Name</th>
                                <th>Records</th>
                                <th>Total Waste (kg)</th>
                                <th>Residual (kg)</th>
                                <th>Biodegradable (kg)</th>
                                <th>Recyclables (kg)</th>
                                <th>Recycling Rate (%)</th>
                                <th>Composting Rate (%)</th>
                                <th>Diversion Rate (%)</th>
                                <th>Last Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Find best performers
                            $bestDiversion = 0;
                            $bestRecycling = 0;
                            $bestComposting = 0;
                            
                            foreach ($allPuroksData as $purok) {
                                $bestDiversion = max($bestDiversion, $purok['stats']['diversion_rate']);
                                $bestRecycling = max($bestRecycling, $purok['stats']['recycling_rate']);
                                $bestComposting = max($bestComposting, $purok['stats']['composting_rate']);
                            }
                            
                            foreach ($allPuroksData as $purok): 
                                $isDiversionBest = ($purok['stats']['diversion_rate'] == $bestDiversion && $bestDiversion > 0);
                                $isRecyclingBest = ($purok['stats']['recycling_rate'] == $bestRecycling && $bestRecycling > 0);
                                $isCompostingBest = ($purok['stats']['composting_rate'] == $bestComposting && $bestComposting > 0);
                            ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($purok['name']); ?></strong></td>
                                    <td><?php echo $purok['record_count']; ?></td>
                                    <td><?php echo number_format($purok['stats']['grand_total'], 2); ?></td>
                                    <td><?php echo number_format($purok['stats']['total_residual'], 2); ?></td>
                                    <td><?php echo number_format($purok['stats']['total_biodegradable'], 2); ?></td>
                                    <td><?php echo number_format($purok['stats']['recyclable_total'], 2); ?></td>
                                    <td class="<?php echo $isRecyclingBest ? 'best-performer' : ''; ?>">
                                        <?php echo number_format($purok['stats']['recycling_rate'], 1); ?>%
                                    </td>
                                    <td class="<?php echo $isCompostingBest ? 'best-performer' : ''; ?>">
                                        <?php echo number_format($purok['stats']['composting_rate'], 1); ?>%
                                    </td>
                                    <td class="<?php echo $isDiversionBest ? 'best-performer' : ''; ?>">
                                        <?php echo number_format($purok['stats']['diversion_rate'], 1); ?>%
                                    </td>
                                    <td><?php echo htmlspecialchars($purok['last_updated']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="chart-container">
                    <h3 style="color: #667eea; margin-bottom: 20px;">📈 Visual Comparison</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <div>
                            <h4 style="text-align: center; margin-bottom: 15px;">Total Waste by Purok</h4>
                            <canvas id="totalWasteChart"></canvas>
                        </div>
                        <div>
                            <h4 style="text-align: center; margin-bottom: 15px;">Diversion Rates Comparison</h4>
                            <canvas id="diversionRateChart"></canvas>
                        </div>
                    </div>
                </div>

                <div style="background: #e7f3ff; padding: 25px; border-radius: 10px; margin-top: 30px;">
                    <h3 style="color: #667eea; margin-bottom: 15px;">💡 Key Insights</h3>
                    <?php
                    $totalPuroks = count($allPuroksData);
                    $totalWaste = array_sum(array_column(array_column($allPuroksData, 'stats'), 'grand_total'));
                    $avgDiversion = array_sum(array_column(array_column($allPuroksData, 'stats'), 'diversion_rate')) / $totalPuroks;
                    $bestPurok = '';
                    foreach ($allPuroksData as $purok) {
                        if ($purok['stats']['diversion_rate'] == $bestDiversion) {
                            $bestPurok = $purok['name'];
                            break;
                        }
                    }
                    ?>
                    <ul style="list-style: none; padding: 0;">
                        <li style="padding: 8px 0;">✓ <strong>Total Puroks:</strong> <?php echo $totalPuroks; ?></li>
                        <li style="padding: 8px 0;">✓ <strong>Combined Total Waste:</strong> <?php echo number_format($totalWaste, 2); ?> kg</li>
                        <li style="padding: 8px 0;">✓ <strong>Average Diversion Rate:</strong> <?php echo number_format($avgDiversion, 1); ?>%</li>
                        <li style="padding: 8px 0;">✓ <strong>Best Performing Purok:</strong> <?php echo htmlspecialchars($bestPurok); ?> (<?php echo number_format($bestDiversion, 1); ?>% diversion rate)</li>
                    </ul>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        const puroksData = <?php echo json_encode($allPuroksData); ?>;
        
        const purokNames = puroksData.map(p => p.name);
        const totalWastes = puroksData.map(p => p.stats.grand_total);
        const diversionRates = puroksData.map(p => p.stats.diversion_rate);

        // Total Waste Chart
        new Chart(document.getElementById('totalWasteChart'), {
            type: 'bar',
            data: {
                labels: purokNames,
                datasets: [{
                    label: 'Total Waste (kg)',
                    data: totalWastes,
                    backgroundColor: 'rgba(102, 126, 234, 0.7)',
                    borderColor: 'rgba(102, 126, 234, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Weight (kg)'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // Diversion Rate Chart
        new Chart(document.getElementById('diversionRateChart'), {
            type: 'bar',
            data: {
                labels: purokNames,
                datasets: [{
                    label: 'Diversion Rate (%)',
                    data: diversionRates,
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Percentage (%)'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    });
    </script>

<?php 
// Exit early to prevent showing the regular dashboard
exit;
endif; 
?>

</body>
</html>