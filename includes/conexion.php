<?php
$host = "localhost";
$db = "control_asistencias_qr";  // tu base de datos
$user = "root";
$pass = "";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,   // Mostrar errores como excepciones
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // fetch como array asociativo
    PDO::ATTR_EMULATE_PREPARES => false,
];


//try {
  //  $pdo = new PDO($dsn, $user, $pass, $options);
//} catch (PDOException $e) {
  //  die("Error de conexión: " . $e->getMessage());
//}

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     echo json_encode(['status'=>'error','message'=>'Error conexión BD: '.$e->getMessage()]);
     exit;
}
?>
