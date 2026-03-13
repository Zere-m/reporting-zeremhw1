<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

// 1. Database Credentials (Same as your collector!)
require_once $_SERVER['DOCUMENT_ROOT'] . '/db.php';

try {
    //routing logic based on HTTP Method
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        // take everything from the metrics table
        $stmt = $pdo->query("SELECT * FROM metrics ORDER BY created_at DESC");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        //result is JSON
        http_response_code(200);
        echo json_encode($results);
        exit();
    } 
    
    else {
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
