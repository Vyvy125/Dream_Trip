<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';

class Explore {
    public function index() {
        $tourModel = new TourModel();

        // Lấy dư ra để không bị thiếu 4 tour nhỏ khi bấm Xem tất cả
        $allSuggestedRaw = $tourModel->getFeaturedTours(20);
        $allPopularRaw   = $tourModel->getRandomTours(20);

        // Nếu TourModel có hàm lấy toàn bộ tour thì gộp thêm vào cho đủ bộ
        $extraAll = [];
        if (method_exists($tourModel, 'getAllTours')) {
            $extraAll = (array) $tourModel->getAllTours();
        } elseif (method_exists($tourModel, 'getTours')) {
            $extraAll = (array) $tourModel->getTours();
        }

        // Ngoài giao diện chỉ hiển thị 4 cái nhỏ
        $suggestedTours = array_slice($allSuggestedRaw, 0, 4);
        $popularTours   = $allPopularRaw;

        $viewAll = (($_GET['view'] ?? '') === 'all');

        // Gộp ĐẦY ĐỦ: cả 4 tour nhỏ + popular tours + toàn bộ tour từ DB (không bỏ sót)
        $allToursList = $this->buildAllToursList(
            array_merge($suggestedTours, $allSuggestedRaw, $allPopularRaw, $extraAll),
            []
        );

        require_once 'view/home/explore.php';
    }

    public function featured() {
        $this->index();
    }

    private function buildAllToursList(array $popularTours, array $suggestedTours): array {
        $merged = array_merge($suggestedTours, $popularTours);
        $result = [];
        $seen = [];

        foreach ($merged as $tour) {
            if (!is_array($tour) || empty($tour)) {
                continue;
            }

            $id = (int) ($tour['id'] ?? $tour['tour_id'] ?? 0);
            $title = trim((string) ($tour['title'] ?? $tour['name'] ?? $tour['tour_name'] ?? ''));
            $rawImg = trim((string) ($tour['image'] ?? $tour['thumbnail'] ?? $tour['img'] ?? ''));

            // Key chống trùng nhưng vẫn giữ toàn bộ tour hợp lệ
            if ($id > 0) {
                $key = 'id_' . $id;
            } elseif ($title !== '') {
                $key = 'title_' . mb_strtolower($title, 'UTF-8');
            } else {
                $key = 'row_' . md5(json_encode($tour));
            }

            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $tour['id'] = $id;
            $tour['title'] = $title !== '' ? $title : 'Tour du lịch DreamTrip';
            $tour['destination'] = (string) ($tour['destination'] ?? $tour['location'] ?? $tour['place'] ?? 'Việt Nam');
            $tour['departure'] = (string) ($tour['departure'] ?? $tour['start_location'] ?? 'TP. Hồ Chí Minh');
            $tour['duration'] = (string) ($tour['duration'] ?? $tour['time'] ?? '3 ngày 2 đêm');
            $tour['description'] = (string) ($tour['description'] ?? $tour['short_desc'] ?? $tour['summary'] ?? $tour['content'] ?? 'Lịch trình hấp dẫn, dịch vụ trọn gói cùng đội ngũ hỗ trợ tận tâm từ DREAMTRIP.');

            $rawPrice = $tour['price'] ?? $tour['sale_price'] ?? $tour['cost'] ?? null;
            if (is_numeric($rawPrice)) {
                $tour['price_formatted'] = number_format((float) $rawPrice, 0, ',', '.') . 'đ';
            } elseif ($rawPrice !== null && trim((string) $rawPrice) !== '') {
                $tour['price_formatted'] = (string) $rawPrice;
            } else {
                $tour['price_formatted'] = 'Liên hệ';
            }

            if ($rawImg === '') {
                $tour['image_url'] = 'public/images/tours/halong.jpg';
            } elseif (preg_match('#^(https?://|public/)#i', $rawImg)) {
                $tour['image_url'] = $rawImg;
            } else {
                $tour['image_url'] = 'public/images/tours/' . rawurlencode($rawImg);
            }

            $result[] = $tour;
        }

        return $result;
    }

    public function kidsPromo() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['kids_promo'] = true;
        $_SESSION['kids_promo_code'] = 'KID20';

        require_once __DIR__ . '/../config/db.php';
        require_once __DIR__ . '/../model/TourModel.php';

        $tours = [];
        $tourModel = new TourModel();

        foreach (get_class_methods($tourModel) as $method) {
            if (preg_match('/^(get|find|fetch|list|all)/i', $method)) {
                $ref = new ReflectionMethod($tourModel, $method);
                if ($ref->getNumberOfRequiredParameters() === 0) {
                    $res = $tourModel->$method();
                    if (is_array($res) && !empty($res) && isset($res[0]) && is_array($res[0])) {
                        $tours = $res;
                        break;
                    }
                }
            }
        }

        if (empty($tours)) {
            global $conn, $pdo;
            if (isset($conn) && $conn instanceof mysqli) {
                $q = $conn->query("SELECT * FROM tours ORDER BY id ASC");
                if ($q) {
                    while ($row = $q->fetch_assoc()) {
                        $tours[] = $row;
                    }
                }
            } elseif (isset($pdo) && $pdo instanceof PDO) {
                $q = $pdo->query("SELECT * FROM tours ORDER BY id ASC");
                if ($q) {
                    $tours = $q->fetchAll(PDO::FETCH_ASSOC) ?: [];
                }
            }
        }

        $pageTitle = 'Ưu đãi đặc biệt cho trẻ em - DREAMTRIP';
        require_once __DIR__ . '/../view/home/kids-promo.php';
    }
}