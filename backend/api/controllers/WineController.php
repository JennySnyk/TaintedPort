<?php

require_once __DIR__ . '/../models/Wine.php';
require_once __DIR__ . '/../models/Review.php';

class WineController {
    private $wine;

    public function __construct() {
        $this->wine = new Wine();
    }

    public function index() {
        $params = [
            'search' => isset($_GET['search']) ? $_GET['search'] : null,
            'region' => isset($_GET['region']) ? $_GET['region'] : null,
            'type' => isset($_GET['type']) ? $_GET['type'] : null,
            'minPrice' => isset($_GET['minPrice']) ? $_GET['minPrice'] : null,
            'maxPrice' => isset($_GET['maxPrice']) ? $_GET['maxPrice'] : null,
            'sort' => isset($_GET['sort']) ? $_GET['sort'] : null,
        ];

        $wines = $this->wine->getAll($params);

        // Attach average ratings to each wine
        $review = new Review();
        $ratings = $review->getAverageRatings();
        foreach ($wines as &$w) {
            if (isset($ratings[$w['id']])) {
                $w['avg_rating'] = $ratings[$w['id']]['avg_rating'];
                $w['review_count'] = $ratings[$w['id']]['review_count'];
            } else {
                $w['avg_rating'] = 0;
                $w['review_count'] = 0;
            }
        }

        $result = [
            'success' => true,
            'wines' => $wines,
            'total' => count($wines)
        ];

        if (!empty($params['search'])) {
            $result['search_query'] = $params['search'];
            $result['message'] = 'Showing results for: ' . $params['search'];
        }

        return $result;
    }

    public function show($id) {
        $wine = $this->wine->getByIdDirect($id);

        if (!$wine) {
            http_response_code(404);
            return ['success' => false, 'message' => 'Wine not found.'];
        }

        return ['success' => true, 'wine' => $wine];
    }

    public function regions() {
        return ['success' => true, 'regions' => $this->wine->getRegions()];
    }

    public function types() {
        return ['success' => true, 'types' => $this->wine->getTypes()];
    }

    public function ratings() {
        $review = new Review();
        return ['success' => true, 'ratings' => $review->getAverageRatings()];
    }

    public function importFromUrl($authUser) {
        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['url'])) {
            http_response_code(400);
            return ['success' => false, 'message' => 'URL is required.'];
        }

        $safeUrl = filter_var($data['url'], FILTER_VALIDATE_URL);
        $scheme = $safeUrl ? parse_url($safeUrl, PHP_URL_SCHEME) : null;

        if ($safeUrl === false || !in_array(strtolower((string)$scheme), ['http', 'https'], true)) {
            http_response_code(400);
            return ['success' => false, 'message' => 'A valid http or https URL is required.'];
        }

        $allowedUrls = array_filter(array_map('trim', explode(',', (string)getenv('IMPORT_ALLOWED_URLS'))));
        $targetUrl = null;
        foreach ($allowedUrls as $allowedUrl) {
            if ($allowedUrl === $safeUrl) {
                $targetUrl = $allowedUrl;
                break;
            }
        }

        if ($targetUrl === null) {
            http_response_code(400);
            return ['success' => false, 'message' => 'URL is not allowed.'];
        }

        $trustedHost = (string)parse_url($targetUrl, PHP_URL_HOST);
        $trustedPort = parse_url($targetUrl, PHP_URL_PORT);
        if (!$trustedPort) {
            $trustedPort = strtolower((string)parse_url($targetUrl, PHP_URL_SCHEME)) === 'https' ? 443 : 80;
        }
        $ip = gethostbyname($trustedHost);

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            http_response_code(400);
            return ['success' => false, 'message' => 'A valid http or https URL is required.'];
        }

        $ch = curl_init($targetUrl);
        curl_setopt_array($ch, [
            CURLOPT_RESOLVE => [$trustedHost . ':' . $trustedPort . ':' . $ip],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_TIMEOUT => 10,
        ]);
        $content = curl_exec($ch);
        curl_close($ch);

        if ($content === false) {
            http_response_code(400);
            return ['success' => false, 'message' => 'Failed to fetch content from URL.'];
        }

        $wineData = json_decode($content, true);

        if ($wineData === null) {
            return [
                'success' => true,
                'message' => 'Content fetched but is not valid JSON wine data.',
                'raw_content' => $content,
                'url' => $safeUrl
            ];
        }

        return [
            'success' => true,
            'message' => 'Wine data imported successfully.',
            'imported' => $wineData,
            'url' => $safeUrl
        ];
    }

    public function export($filename) {
        $basePath = realpath(__DIR__ . '/../../') . '/exports/';

        $filePath = $basePath . $filename;

        if (!file_exists($filePath)) {
            $filePath = realpath(__DIR__ . '/../../') . '/' . $filename;
        }

        if (file_exists($filePath) && is_file($filePath)) {
            $content = file_get_contents($filePath);
            return [
                'success' => true,
                'filename' => $filename,
                'content' => $content
            ];
        }

        http_response_code(404);
        return ['success' => false, 'message' => 'Export file not found.'];
    }
}
