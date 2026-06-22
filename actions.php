<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$dataFile = 'data.json';
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, '[]');
}

$items = json_decode(file_get_contents($dataFile), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $photos = [];
        if (isset($_FILES['photos'])) {
            $fileCount = count($_FILES['photos']['name']);
            $maxFiles = 2;
            $limit = min($fileCount, $maxFiles);
            
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            for ($i = 0; $i < $limit; $i++) {
                if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_OK) {
                    $tmpName = $_FILES['photos']['tmp_name'][$i];
                    $name = basename($_FILES['photos']['name'][$i]);
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        $newName = uniqid() . '.' . $ext;
                        $destination = 'uploads/' . $newName;
                        if (move_uploaded_file($tmpName, $destination)) {
                            $photos[] = $destination;
                        }
                    }
                }
            }
        }

        $newItem = [
            'id' => uniqid(),
            'name' => $_POST['name'],
            'category' => $_POST['category'],
            'quantity' => (int)$_POST['quantity'],
            'location' => $_POST['location'],
            'brand' => $_POST['brand'] ?? '',
            'assigned_to' => $_POST['assigned_to'] ?? '',
            'purchase_year' => $_POST['purchase_year'] ?? '',
            'photos' => $photos,
            'date_added' => date('Y-m-d H:i:s')
        ];
        
        // Add to beginning of array
        array_unshift($items, $newItem);
        $written = file_put_contents($dataFile, json_encode($items, JSON_PRETTY_PRINT));
        if ($written === false) {
            $_SESSION['error'] = 'Gagal menyimpan data item. Periksa permission file.';
        }
        
    } elseif ($action === 'delete') {
        $idToDelete = $_POST['id'] ?? '';
        $items = array_filter($items, function($item) use ($idToDelete) {
            return $item['id'] !== $idToDelete;
        });
        // Re-index array
        $items = array_values($items);
        $written = file_put_contents($dataFile, json_encode($items, JSON_PRETTY_PRINT));
        if ($written === false) {
            $_SESSION['error'] = 'Gagal menyimpan perubahan data. Periksa permission file.';
        }
    }
}

header("Location: dashboard.php");
exit;
?>