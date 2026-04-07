<?php
// ============================================================
// PayPal REST API Integration
// ============================================================

class PayPal {
    private string $clientId;
    private string $secret;
    private string $baseUrl;
    private ?string $accessToken = null;

    public function __construct() {
        $this->clientId = PAYPAL_CLIENT_ID;
        $this->secret   = PAYPAL_CLIENT_SECRET;
        $this->baseUrl  = PAYPAL_API_BASE;
    }

    // Get OAuth2 access token
    private function getAccessToken(): string {
        if ($this->accessToken) return $this->accessToken;

        $ch = curl_init($this->baseUrl . '/v1/oauth2/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_USERPWD        => $this->clientId . ':' . $this->secret,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Accept-Language: en_US'],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new RuntimeException('PayPal auth failed: ' . $response);
        }

        $data = json_decode($response, true);
        $this->accessToken = $data['access_token'];
        return $this->accessToken;
    }

    // Make an API request
    private function request(string $method, string $endpoint, array $body = []): array {
        $token = $this->getAccessToken();
        $url   = $this->baseUrl . $endpoint;

        $ch = curl_init($url);
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'PayPal-Request-Id: ' . bin2hex(random_bytes(16)),
            'Prefer: return=representation',
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if (!empty($body)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) throw new RuntimeException('cURL error: ' . $error);

        return ['status' => $httpCode, 'body' => json_decode($response, true)];
    }

    // Create a PayPal order
    public function createOrder(float $amount, string $currency, string $reservationCode, string $description): array {
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $reservationCode,
                'description'  => $description,
                'amount'       => [
                    'currency_code' => $currency,
                    'value'         => number_format($amount, 2, '.', ''),
                ],
            ]],
            'application_context' => [
                'brand_name'          => APP_NAME,
                'landing_page'        => 'BILLING',
                'user_action'         => 'PAY_NOW',
                'return_url'          => APP_URL . '/pages/payment_success.php',
                'cancel_url'          => APP_URL . '/pages/payment_cancel.php',
            ],
        ];

        $result = $this->request('POST', '/v2/checkout/orders', $payload);
        if ($result['status'] !== 201) {
            throw new RuntimeException('Failed to create PayPal order: ' . json_encode($result['body']));
        }
        return $result['body'];
    }

    // Capture a PayPal order (complete payment)
    public function captureOrder(string $orderId): array {
        $result = $this->request('POST', "/v2/checkout/orders/{$orderId}/capture");
        if (!in_array($result['status'], [200, 201])) {
            throw new RuntimeException('Failed to capture PayPal order: ' . json_encode($result['body']));
        }
        return $result['body'];
    }

    // Get order details
    public function getOrder(string $orderId): array {
        $result = $this->request('GET', "/v2/checkout/orders/{$orderId}");
        return $result['body'];
    }

    // Refund a capture
    public function refundCapture(string $captureId, float $amount, string $currency): array {
        $payload = [
            'amount' => [
                'value'         => number_format($amount, 2, '.', ''),
                'currency_code' => $currency,
            ],
        ];
        $result = $this->request('POST', "/v2/payments/captures/{$captureId}/refund", $payload);
        return $result['body'];
    }
}
