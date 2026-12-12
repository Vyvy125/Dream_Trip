<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../model/TourModel.php';

class Explore {
    public function index() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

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
        $viewAll        = (($_GET['view'] ?? '') === 'all');

        // Gộp ĐẦY ĐỦ: cả 4 tour nhỏ + popular tours + toàn bộ tour từ DB (không bỏ sót)
        $allToursList = $this->buildAllToursList(
            array_merge($suggestedTours, $allSuggestedRaw, $allPopularRaw, $extraAll),
            []
        );

        // Khử trùng theo id
        $uniqueTours = [];
        $seenIds = [];
        foreach ($allToursList as $t) {
            if (!is_array($t)) continue;
            $tid = (int) ($t['id'] ?? 0);
            if ($tid > 0) {
                if (isset($seenIds[$tid])) continue;
                $seenIds[$tid] = true;
            }
            $uniqueTours[] = $t;
        }

        // Danh mục địa điểm đặc trưng theo từng miền
        $regionDestinationsCatalog = [
            'north'   => ['Hà Nội', 'Vịnh Hạ Long', 'Sapa', 'Ninh Bình', 'Hà Giang', 'Mộc Châu', 'Mai Châu', 'Hải Phòng'],
            'central' => ['Đà Nẵng', 'Hội An', 'Huế', 'Đà Lạt', 'Nha Trang', 'Quy Nhơn', 'Phú Yên', 'Quảng Bình'],
            'south'   => ['Phú Quốc', 'TP. Hồ Chí Minh', 'Cần Thơ', 'Vũng Tàu', 'Đà Lạt', 'Côn Đảo', 'Tây Ninh', 'Mỹ Tho'],
        ];

        $regionCounts = [
            'all'     => count($uniqueTours),
            'north'   => 0,
            'central' => 0,
            'south'   => 0,
        ];

        $destinationsByRegion = [
            'all'     => [],
            'north'   => [],
            'central' => [],
            'south'   => [],
        ];

        $addDestination = function (array &$target, string $place): void {
            $clean = trim($place);
            if ($clean === '' || mb_strtolower($clean, 'UTF-8') === 'việt nam') {
                return;
            }
            if (!in_array($clean, $target, true)) {
                $target[] = $clean;
            }
        };

        foreach ($uniqueTours as &$tRef) {
            $rk = $this->detectRegionKey($tRef);
            $tRef['_region_key'] = $rk;
            $regionCounts[$rk] = ($regionCounts[$rk] ?? 0) + 1;

            $destRaw  = trim((string) ($tRef['destination'] ?? $tRef['location'] ?? ''));
            $titleRaw = (string) ($tRef['title'] ?? '');
            $matched  = false;

            foreach ($regionDestinationsCatalog[$rk] ?? [] as $knownPlace) {
                if (
                    mb_stripos($destRaw, $knownPlace, 0, 'UTF-8') !== false ||
                    mb_stripos($titleRaw, $knownPlace, 0, 'UTF-8') !== false
                ) {
                    $addDestination($destinationsByRegion[$rk], $knownPlace);
                    $addDestination($destinationsByRegion['all'], $knownPlace);
                    $matched = true;
                }
            }

            if (!$matched && $destRaw !== '') {
                $addDestination($destinationsByRegion[$rk], $destRaw);
                $addDestination($destinationsByRegion['all'], $destRaw);
            }
        }
        unset($tRef);

        foreach (['north', 'central', 'south'] as $rk) {
            if (empty($destinationsByRegion[$rk])) {
                foreach ($regionDestinationsCatalog[$rk] as $fallbackPlace) {
                    $addDestination($destinationsByRegion[$rk], $fallbackPlace);
                    $addDestination($destinationsByRegion['all'], $fallbackPlace);
                }
            }
        }

        // Tham số lọc GET
        $qKeyword       = trim((string) ($_GET['q'] ?? $_GET['keyword'] ?? ''));
        $qRegion        = trim((string) ($_GET['region'] ?? 'all'));
        $qDest          = trim((string) ($_GET['destination'] ?? ''));
        $qDepartureDate = trim((string) (
        $_GET['depart_date']
            ?? $_GET['departure_date']
            ?? $_GET['date']
            ?? $_GET['start_date']
            ?? ''
        ));
        $qPrice         = trim((string) ($_GET['price'] ?? 'all'));
        $qDuration      = trim((string) ($_GET['duration'] ?? 'all'));
        $qSort          = trim((string) ($_GET['sort'] ?? 'popular'));
        $perPage        = 8;
        $curPage        = max(1, (int) ($_GET['page'] ?? 1));

        $regionAliasMap = [
            'all'        => 'all',
            'north'      => 'north',
            'mien-bac'   => 'north',
            'mien_bac'   => 'north',
            'central'    => 'central',
            'mien-trung' => 'central',
            'mien_trung' => 'central',
            'south'      => 'south',
            'mien-nam'   => 'south',
            'mien_nam'   => 'south',
        ];
        $activeRegion = $regionAliasMap[mb_strtolower($qRegion, 'UTF-8')] ?? 'all';
        $currentDestinations = $destinationsByRegion[$activeRegion] ?? $destinationsByRegion['all'];

        $filteredTours = array_values(array_filter($uniqueTours, function (array $tour) use ($qKeyword, $activeRegion, $qDest, $qDepartureDate, $qPrice, $qDuration): bool {
            if ($activeRegion !== 'all' && ($tour['_region_key'] ?? '') !== $activeRegion) {
                return false;
            }

            if ($qKeyword !== '') {
                $kwLower = mb_strtolower($qKeyword, 'UTF-8');
                $haystack = mb_strtolower(
                    (string) ($tour['title'] ?? '') . ' ' .
                    (string) ($tour['destination'] ?? '') . ' ' .
                    (string) ($tour['departure_location'] ?? '') . ' ' .
                    (string) ($tour['description'] ?? ''),
                    'UTF-8'
                );
                if (mb_strpos($haystack, $kwLower, 0, 'UTF-8') === false) {
                    return false;
                }
            }

            if ($qDest !== '') {
                $destLower = mb_strtolower($qDest, 'UTF-8');
                $tDestLower = mb_strtolower(
                    (string) ($tour['title'] ?? '') . ' ' .
                    (string) ($tour['destination'] ?? '') . ' ' .
                    (string) ($tour['location'] ?? ''),
                    'UTF-8'
                );
                if (mb_strpos($tDestLower, $destLower, 0, 'UTF-8') === false) {
                    return false;
                }
            }

            // Lọc theo ngày khởi hành: chỉ giữ tour có lịch khởi hành vào ngày đã chọn
            if ($qDepartureDate !== '') {
                $tourId = (int) ($tour['id'] ?? $tour['tour_id'] ?? 0);
                if ($tourId <= 0 || !$this->tourHasDepartureOnDate($tourId, $qDepartureDate)) {
                    return false;
                }
            }

            $priceNum = is_numeric($tour['price'] ?? null) ? (float) $tour['price'] : 0.0;
            if ($qPrice === 'under-3m' && ($priceNum <= 0 || $priceNum >= 3000000)) {
                return false;
            }
            if ($qPrice === '3m-6m' && ($priceNum < 3000000 || $priceNum > 6000000)) {
                return false;
            }
            if ($qPrice === 'over-6m' && $priceNum <= 6000000) {
                return false;
            }

            if ($qDuration !== 'all') {
                $durStr = mb_strtolower((string) ($tour['duration'] ?? ''), 'UTF-8');
                preg_match('/(\d+)\s*ngày/u', $durStr, $dm);
                $days = isset($dm[1]) ? (int) $dm[1] : 0;
                if ($qDuration === '2d1n' && $days !== 2) return false;
                if ($qDuration === '3d2n' && $days !== 3) return false;
                if ($qDuration === '4d3n' && $days < 4) return false;
            }

            return true;
        }));

        if ($qSort === 'price-asc') {
            usort($filteredTours, fn($a, $b) => ((float) ($a['price'] ?? 0)) <=> ((float) ($b['price'] ?? 0)));
        } elseif ($qSort === 'price-desc') {
            usort($filteredTours, fn($a, $b) => ((float) ($b['price'] ?? 0)) <=> ((float) ($a['price'] ?? 0)));
        } elseif ($qSort === 'rating') {
            usort($filteredTours, fn($a, $b) => ((float) ($b['rating'] ?? 4.8)) <=> ((float) ($a['rating'] ?? 4.8)));
        }

        $totalFiltered = count($filteredTours);
        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));
        if ($curPage > $totalPages) {
            $curPage = $totalPages;
        }
        $pagedTours = array_slice($filteredTours, ($curPage - 1) * $perPage, $perPage);

        // Danh sách tour yêu thích của người dùng hiện tại
        $favIds = [];
        $favUid = (int) ($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? 0);
        if ($favUid > 0) {
            if (!class_exists('FavoriteModel') && is_file(__DIR__ . '/../model/FavoriteModel.php')) {
                require_once __DIR__ . '/../model/FavoriteModel.php';
            }
            if (class_exists('FavoriteModel')) {
                $favIds = (new FavoriteModel())->getFavoriteTourIdsByUser($favUid);
            }
        }
        $favMap = [];
        foreach ($favIds as $fid) {
            $favMap[(int) $fid] = true;
        }

        $currentUrl = $_SERVER['REQUEST_URI'] ?? 'index.php?controller=Explore&action=index';
        if (!is_string($currentUrl) || $currentUrl === '' || preg_match('#^(https?:)?//#i', $currentUrl)) {
            $currentUrl = 'index.php?controller=Explore&action=index';
        }

        $heroBg = is_file(__DIR__ . '/../public/images/slide/slide.jpg')
            ? 'public/images/slide/slide.jpg'
            : (is_file(__DIR__ . '/../public/images/slide/slide_2.jpg')
                ? 'public/images/slide/slide_2.jpg'
                : 'public/images/tours/halong.jpg');

        require_once 'view/home/explore.php';
    }

    public function featured() {
        $this->index();
    }

    private function getMonthAvailability(int $tourId, int $year, int $month): array {
        $tourId = max(1, $tourId);
        $year   = max(2020, min(2100, $year));
        $month  = max(1, min(12, $month));

        $daysInMonth = (int) cal_days_in_month(CAL_GREGORIAN, $month, $year);

        $seed = crc32("dreamtrip_tour_{$tourId}_{$year}_{$month}");
        mt_srand($seed);

        $maxBlocked = max(2, (int) floor($daysInMonth * 0.45));
        $minBlocked = min(1, $maxBlocked);
        $unavailableCount = mt_rand($minBlocked, $maxBlocked);

        $allDays = range(1, $daysInMonth);
        shuffle($allDays);
        $unavailableDays = array_slice($allDays, 0, $unavailableCount);
        sort($unavailableDays, SORT_NUMERIC);

        $unavailableSet = array_flip($unavailableDays);
        $availableDays = [];
        $unavailableDates = [];

        foreach ($unavailableDays as $d) {
            $unavailableDates[] = sprintf('%04d-%02d-%02d', $year, $month, $d);
        }
        for ($d = 1; $d <= $daysInMonth; $d++) {
            if (!isset($unavailableSet[$d])) {
                $availableDays[] = $d;
            }
        }

        mt_srand();

        return [
            'year'              => $year,
            'month'             => $month,
            'days_in_month'     => $daysInMonth,
            'unavailable_count' => $unavailableCount,
            'unavailable_days'  => $unavailableDays,
            'available_days'    => $availableDays,
            'unavailable_dates' => $unavailableDates,
        ];
    }

    private function tourHasDepartureOnDate(int $tourId, string $dateStr): bool {
        $ts = strtotime(trim($dateStr));
        if ($ts === false) {
            return false;
        }
        $normDate = date('Y-m-d', $ts);
        $year  = (int) date('Y', $ts);
        $month = (int) date('m', $ts);

        $avail = $this->getMonthAvailability($tourId, $year, $month);
        return !in_array($normDate, $avail['unavailable_dates'] ?? [], true);
    }

    private function detectRegionKey(array $tour): string {
        $rawRegion = mb_strtolower(trim((string) ($tour['region'] ?? $tour['area'] ?? '')), 'UTF-8');
        if (in_array($rawRegion, ['north', 'mien-bac', 'mien_bac', 'bac', 'miền bắc'], true)) {
            return 'north';
        }
        if (in_array($rawRegion, ['central', 'mien-trung', 'mien_trung', 'trung', 'miền trung'], true)) {
            return 'central';
        }
        if (in_array($rawRegion, ['south', 'mien-nam', 'mien_nam', 'nam', 'miền nam'], true)) {
            return 'south';
        }

        $text = mb_strtolower(
            (string) ($tour['title'] ?? '') . ' ' .
            (string) ($tour['destination'] ?? '') . ' ' .
            (string) ($tour['departure_location'] ?? '') . ' ' .
            (string) ($tour['description'] ?? ''),
            'UTF-8'
        );

        foreach (['hà nội', 'hạ long', 'sapa', 'ninh bình', 'hà giang', 'mộc châu', 'cao bằng', 'mai châu', 'yên bái', 'hải phòng', 'miền bắc'] as $kw) {
            if (mb_strpos($text, $kw, 0, 'UTF-8') !== false) return 'north';
        }
        foreach (['đà nẵng', 'hội an', 'huế', 'nha trang', 'đà lạt', 'quy nhơn', 'phú yên', 'quảng bình', 'phong nha', 'miền trung'] as $kw) {
            if (mb_strpos($text, $kw, 0, 'UTF-8') !== false) return 'central';
        }
        foreach (['phú quốc', 'hồ chí minh', 'sài gòn', 'cần thơ', 'vũng tàu', 'đồng bằng sông cửu long', 'miền tây', 'côn đảo', 'tây ninh', 'miền nam'] as $kw) {
            if (mb_strpos($text, $kw, 0, 'UTF-8') !== false) return 'south';
        }

        return 'central';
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