<?php
header('Content-Type: application/json');

$dbFile = __DIR__ . '/../../data/data/database.json';

// Veritabanını oku
function readDatabase() {
    global $dbFile;
    if (!file_exists($dbFile)) {
        return ['users' => [], 'movies' => [], 'requests' => []];
    }
    $db = json_decode(file_get_contents($dbFile), true);
    if (!isset($db['admins'])) {
        $db['admins'] = ['enes12']; // Default admin
    }
    return $db;
}

// Veritabanına yaz
function writeDatabase($data) {
    global $dbFile;
    file_put_contents($dbFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

$requestMethod = $_SERVER['REQUEST_METHOD'];

// Post verilerini al (JSON formatında geliyor)
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);
if (!$input && $requestMethod == 'POST') {
    $input = $_POST; // Fallback
}

$db = readDatabase();

$response = ["success" => false, "message" => "Bilinmeyen eylem."];

switch ($action) {
    case 'login':
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';
        
        if (isset($db['users'][$username]) && $db['users'][$username] === $password) {
            $is_admin = in_array($username, $db['admins']);
            $response = ["success" => true, "message" => "Giriş başarılı.", "username" => $username, "is_admin" => $is_admin];
        } else {
            $response = ["success" => false, "message" => "Kullanıcı adı veya şifre hatalı."];
        }
        break;

    case 'register':
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $response = ["success" => false, "message" => "Kullanıcı adı ve şifre boş olamaz."];
        } elseif (isset($db['users'][$username])) {
            $response = ["success" => false, "message" => "Bu kullanıcı adı zaten alınmış."];
        } else {
            $db['users'][$username] = $password;
            writeDatabase($db);
            $response = ["success" => true, "message" => "Kayıt başarılı. Hoş geldin $username!"];
        }
        break;

    case 'movies':
        if ($requestMethod === 'GET') {
            // Filmleri listele
            $movieList = [];
            foreach ($db['movies'] as $name => $data) {
                $movieList[] = [
                    "name" => $name,
                    "total_seats" => $data['total_seats'],
                    "available_seats" => $data['available_seats'],
                    "description" => $data['description'],
                    "trailer_url" => $data['trailer_url'],
                    "reservations" => $data['reservations']
                ];
            }
            $response = ["success" => true, "data" => $movieList];
        } elseif ($requestMethod === 'POST') {
            // Film Ekle (Admin)
            $name = $input['name'] ?? '';
            $seats = (int)($input['total_seats'] ?? 0);
            $desc = $input['description'] ?? '';
            $trailer = $input['trailer_url'] ?? '';

            if (empty($name) || $seats <= 0) {
                $response = ["success" => false, "message" => "Film adı ve geçerli koltuk sayısı zorunludur."];
            } elseif (isset($db['movies'][$name])) {
                $response = ["success" => false, "message" => "'$name' filmi zaten sistemde mevcut."];
            } else {
                if (strpos($trailer, 'watch?v=') !== false) {
                    $trailer = str_replace("watch?v=", "embed/", $trailer);
                }
                
                $db['movies'][$name] = [
                    "total_seats" => $seats,
                    "available_seats" => $seats,
                    "description" => $desc,
                    "trailer_url" => $trailer,
                    "reservations" => []
                ];
                writeDatabase($db);
                $response = ["success" => true, "message" => "'$name' filmi eklendi."];
            }
        }
        break;

    case 'delete_movie': // Admin Endpoint
        if ($requestMethod === 'POST') {
            $name = $input['name'] ?? '';
            if (isset($db['movies'][$name])) {
                unset($db['movies'][$name]);
                writeDatabase($db);
                $response = ["success" => true, "message" => "'$name' filmi ve rezervasyonları silindi."];
            } else {
                $response = ["success" => false, "message" => "Film bulunamadı."];
            }
        }
        break;

    case 'book':
        $movie_name = $input['movie_name'] ?? '';
        $seat_number = (int)($input['seat_number'] ?? 0);
        $user_name = $input['user_name'] ?? '';
        $ticket_type = $input['ticket_type'] ?? 'Tam';

        if (empty($user_name) || !isset($db['users'][$user_name])) {
            $response = ["success" => false, "message" => "Geçersiz kullanıcı veya giriş yapmadınız."];
        } elseif (!isset($db['movies'][$movie_name])) {
            $response = ["success" => false, "message" => "Film bulunamadı."];
        } else {
            $movie = &$db['movies'][$movie_name];
            if ($seat_number < 1 || $seat_number > $movie['total_seats']) {
                $response = ["success" => false, "message" => "Geçersiz koltuk numarası."];
            } elseif (isset($movie['reservations'][$seat_number])) {
                $response = ["success" => false, "message" => "$seat_number numaralı koltuk şu anda dolu."];
            } else {
                $movie['reservations'][$seat_number] = [
                    "user_name" => $user_name,
                    "ticket_type" => $ticket_type
                ];
                $movie['available_seats']--;
                writeDatabase($db);
                $response = ["success" => true, "message" => "$seat_number numaralı koltuk başarıyla satın alındı."];
            }
        }
        break;

    case 'cancel':
        $movie_name = $input['movie_name'] ?? '';
        $seat_number = (int)($input['seat_number'] ?? 0);
        $user_name = $input['user_name'] ?? '';

        if (!isset($db['movies'][$movie_name])) {
            $response = ["success" => false, "message" => "Film bulunamadı."];
        } else {
            $movie = &$db['movies'][$movie_name];
            if (!isset($movie['reservations'][$seat_number])) {
                $response = ["success" => false, "message" => "Bu koltukta rezervasyon yok."];
            } elseif ($movie['reservations'][$seat_number]['user_name'] !== $user_name) {
                $response = ["success" => false, "message" => "Bu bilet size ait değil, iptal edemezsiniz."];
            } else {
                unset($movie['reservations'][$seat_number]);
                $movie['available_seats']++;
                writeDatabase($db);
                $response = ["success" => true, "message" => "$seat_number numaralı bilet iptal edildi."];
            }
        }
        break;

    case 'request_movie':
        if ($requestMethod === 'POST') {
            $movie_name = $input['movie_name'] ?? '';
            $user_name = $input['user_name'] ?? '';
            
            if (empty($movie_name)) {
                $response = ["success" => false, "message" => "Film adı boş olamaz."];
            } else {
                $db['requests'][] = [
                    "movie_name" => $movie_name,
                    "user_name" => $user_name,
                    "date" => date('Y-m-d H:i:s')
                ];
                writeDatabase($db);
                $response = ["success" => true, "message" => "Talebiniz yönetime iletildi."];
            }
        } elseif ($requestMethod === 'GET') {
            // Admin Endpoint
            $response = ["success" => true, "data" => $db['requests']];
        }
        break;

    case 'users':
        if ($requestMethod === 'GET') {
            // Admin Endpoint
            $usersList = [];
            foreach ($db['users'] as $username => $pass) {
                $usersList[] = [
                    "username" => $username,
                    "is_admin" => in_array($username, $db['admins'])
                ];
            }
            $response = ["success" => true, "data" => $usersList];
        }
        break;

    case 'toggle_admin':
        if ($requestMethod === 'POST') {
            $username = $input['username'] ?? '';
            $make_admin = $input['make_admin'] ?? false;
            
            if (isset($db['users'][$username])) {
                $idx = array_search($username, $db['admins']);
                if ($make_admin && $idx === false) {
                    $db['admins'][] = $username;
                } elseif (!$make_admin && $idx !== false) {
                    array_splice($db['admins'], $idx, 1);
                }
                writeDatabase($db);
                $response = ["success" => true, "message" => "Yetkiler güncellendi."];
            } else {
                $response = ["success" => false, "message" => "Kullanıcı bulunamadı."];
            }
        }
        break;
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
