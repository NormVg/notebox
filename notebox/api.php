<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)) {
    echo json_encode(['success' => false, 'message' => 'Request too large. Please reduce file size or content length.']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'get') {
    $notes = json_decode(file_get_contents('data.json'), true);
    
    if (isset($_GET['id'])) {
        $id = intval($_GET['id']);
        $note = array_filter($notes, function($n) use ($id) {
            return $n['id'] == $id;
        });
        echo json_encode(array_values($note));
    } else {
        echo json_encode($notes);
    }
}

elseif ($action === 'save') {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    
    if (empty($title) || empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Title and content are required']);
        exit;
    }
    
    if (strlen($content) > 10000) {
        echo json_encode(['success' => false, 'message' => 'Note content is too long. Please keep it under 10,000 characters.']);
        exit;
    }
    
    $notes = json_decode(file_get_contents('data.json'), true);
    if (!$notes) {
        $notes = [];
    }
    
    $newId = 1;
    if (!empty($notes)) {
        $newId = max(array_column($notes, 'id')) + 1;
    }
    
    $imagePath = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $uploadDir = 'uploads/';
        $fileName = $newId . '_' . time() . '_' . $_FILES['image']['name'];
        $imagePath = $uploadDir . $fileName;
        
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
            exit;
        }
    }
    
    $newNote = [
        'id' => $newId,
        'title' => $title,
        'content' => $content,
        'timestamp' => date('Y-m-d H:i:s'),
        'image' => $imagePath
    ];
    
    $notes[] = $newNote;
    
    if (file_put_contents('data.json', json_encode($notes))) {
        echo json_encode(['success' => true, 'message' => 'Note saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save note']);
    }
}

elseif ($action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    
    if (empty($title) || empty($content) || $id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }
    
    if (strlen($content) > 10000) {
        echo json_encode(['success' => false, 'message' => 'Note content is too long. Please keep it under 10,000 characters.']);
        exit;
    }
    
    $notes = json_decode(file_get_contents('data.json'), true);
    if (!$notes) {
        echo json_encode(['success' => false, 'message' => 'No notes found']);
        exit;
    }
    
    $found = false;
    foreach ($notes as &$note) {
        if ($note['id'] == $id) {
            $note['title'] = $title;
            $note['content'] = $content;
            $note['timestamp'] = date('Y-m-d H:i:s');
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                if (!empty($note['image']) && file_exists($note['image'])) {
                    unlink($note['image']);
                }
                
                $uploadDir = 'uploads/';
                $fileName = $id . '_' . time() . '_' . $_FILES['image']['name'];
                $imagePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
                    $note['image'] = $imagePath;
                }
            }
            
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        echo json_encode(['success' => false, 'message' => 'Note not found']);
        exit;
    }
    
    if (file_put_contents('data.json', json_encode($notes))) {
        echo json_encode(['success' => true, 'message' => 'Note updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update note']);
    }
}

elseif ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        exit;
    }
    
    $notes = json_decode(file_get_contents('data.json'), true);
    if (!$notes) {
        echo json_encode(['success' => false, 'message' => 'No notes found']);
        exit;
    }
    
    $found = false;
    foreach ($notes as $key => $note) {
        if ($note['id'] == $id) {
            if (!empty($note['image']) && file_exists($note['image'])) {
                unlink($note['image']);
            }
            unset($notes[$key]);
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        echo json_encode(['success' => false, 'message' => 'Note not found']);
        exit;
    }
    
    $notes = array_values($notes);
    
    if (file_put_contents('data.json', json_encode($notes))) {
        echo json_encode(['success' => true, 'message' => 'Note deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete note']);
    }
}

else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
