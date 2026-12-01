<?php
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/uploads.php';
// app/ai_services/VisionService.php

class VisionService
{
    /**
     * Gọi Flask API (đang chạy ngầm) để chuyển đổi Ảnh thành Vector AI 512 chiều
     */
    public function generateVector($imagePath)
    {
        if (appEnv('UPLOAD_STORAGE', 'local') === 'postgres' && !appEnv('VISION_API_URL', '')) {
            return ['status' => 'error', 'message' => 'Chưa cấu hình VISION_API_URL cho dịch vụ AI hosted. Tạo mẫu sản phẩm cần AI sinh vector.'];
        }
        // 1. Chuyển đường dẫn ảnh sang đường dẫn tuyệt đối
        $fullImagePath = realpath($imagePath);

        if (!$fullImagePath || !file_exists($fullImagePath)) {
            return ["status" => "error", "message" => "Không tìm thấy ảnh tại: " . $imagePath];
        }

        // 2. Cấu hình gọi API sang Flask (Python)
        $url = 'http://127.0.0.1:5000/scan';
        $data = array('image_path' => $fullImagePath);
        $payload = json_encode($data);

        // Khởi tạo cURL
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload)
        ));

        $hostedUrl = appEnv('VISION_API_URL', '');
        if ($hostedUrl !== '') {
            $localHttp = appEnv('VISION_LOCAL_HTTP', '') === '1'
                && $hostedUrl === 'http://host.docker.internal:5000/scan';
            if (!$localHttp && (parse_url($hostedUrl, PHP_URL_SCHEME) !== 'https' || !appEnv('VISION_API_TOKEN'))) {
                curl_close($ch);
                return ['status' => 'error', 'message' => 'Hosted AI requires HTTPS and VISION_API_TOKEN.'];
            }
            curl_setopt($ch, CURLOPT_URL, $hostedUrl);
            curl_setopt($ch, CURLOPT_POSTFIELDS, ['image' => new CURLFile($fullImagePath)]);
            curl_setopt($ch, CURLOPT_HTTPHEADER, appEnv('VISION_API_TOKEN', '') !== ''
                ? ['Authorization: Bearer ' . appEnv('VISION_API_TOKEN')]
                : []);
        }

        // Timeout 90 giây để đủ thời gian cho AI bóc tách nền và trích xuất Vector
        curl_setopt($ch, CURLOPT_TIMEOUT, 90);

        // Thực thi gọi API
        $aiStarted = microtime(true);
        $result = curl_exec($ch);
        error_log('vision PHP request_ms=' . round((microtime(true) - $aiStarted) * 1000));
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // 3. Xử lý kết quả trả về
        if ($result === false) {
            return [
                "status" => "error",
                "message" => "Không kết nối được tới AI Server. Bạn đã chạy 'python api_vector.py' chưa? Lỗi: " . $error
            ];
        }

        if ($httpcode !== 200) {
            return [
                "status" => "error",
                "message" => "AI Server báo lỗi (Code $httpcode): " . substr($result, 0, 100)
            ];
        }


        $decodedResponse = json_decode($result, true);

        if (json_last_error() === JSON_ERROR_NONE && isset($decodedResponse['status'])) {
            if ($hostedUrl !== '' && isset($decodedResponse['processed_image'])) {
                $processed = base64_decode($decodedResponse['processed_image'], true);
                if ($processed === false || file_put_contents($fullImagePath, $processed) === false) {
                    return ['status' => 'error', 'message' => 'Cannot save processed image.'];
                }
                unset($decodedResponse['processed_image']);
                $decodedResponse['temp_image'] = basename($fullImagePath);
            }
            if ($decodedResponse['status'] === 'success' && !persistDemoImage($fullImagePath)) {
                return ['status' => 'error', 'message' => 'Cannot persist processed image.'];
            }
            return $decodedResponse; // Trả thẳng kết quả {"status": "success", "vector": [...]} về cho Controller
        }

        return ["status" => "error", "message" => "Dữ liệu AI trả về bị lỗi định dạng."];
    }
}
