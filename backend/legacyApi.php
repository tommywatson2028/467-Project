<?php

class LegacyApi
{
    private const BASE_URL = 'https://students.cs.niu.edu/~z1880434/csci467-legacy-api/csci467-legacy-api/';

    private function request(string $endpoint, array $query = [], ?array $body = null): array
    {
        $url = self::BASE_URL . $endpoint;
        if ($query) {
            $url .= '?' . http_build_query($query);
        }

        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Unable to initialize the legacy API request.');
        }

        try {
            $options = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ];

            if ($body !== null) {
                $options[CURLOPT_POST] = true;
                $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
                $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
            }

            curl_setopt_array($handle, $options);
            $response = curl_exec($handle);
            if ($response === false) {
                throw new RuntimeException('Legacy API request failed: ' . curl_error($handle));
            }

            $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
            if ($status < 200 || $status >= 300) {
                $message = is_array($data) && isset($data['error']) ? $data['error'] : 'Request failed';
                throw new RuntimeException('Legacy API error (' . $status . '): ' . $message);
            }
            if (!is_array($data)) {
                throw new RuntimeException('Legacy API returned an unexpected response.');
            }

            return $data;
        } finally {
            curl_close($handle);
        }
    }

    public function getAllParts(): array
    {
        return $this->request('get_all_parts.php');
    }

    public function getPartByNumber(int $number): array
    {
        return $this->request('get_part_by_number.php', ['number' => $number]);
    }

    public function getMultipleParts(array $numbers): array
    {
        if (!$numbers) {
            return [];
        }
        if (count($numbers) > 100) {
            throw new InvalidArgumentException('A maximum of 100 part numbers can be requested.');
        }
        return $this->request('get_multiple_parts.php', ['numbers' => implode(',', $numbers)]);
    }

    public function getPartsByNumber(array $numbers): array
    {
        $parts = [];
        foreach (array_chunk(array_values(array_unique($numbers)), 100) as $chunk) {
            foreach ($this->getMultipleParts($chunk) as $part) {
                $parts[$part['number']] = $part;
            }
        }
        return $parts;
    }

    public function searchParts(string $query): array
    {
        return $this->request('search_parts.php', ['q' => $query]);
    }

    public function getAllCustomers(): array
    {
        return $this->request('get_all_customers.php');
    }

    public function getCustomerById(int $id): array
    {
        return $this->request('get_customer_by_id.php', ['id' => $id]);
    }

    public function searchCustomers(string $query): array
    {
        return $this->request('search_customers.php', ['q' => $query]);
    }

    public function authorizeCreditCard($amount, string $cardNumber, string $expirationDate): array
    {
        return $this->request('authorize_credit_card.php', [], [
            'amount' => $amount,
            'card_number' => $cardNumber,
            'expiration_date' => $expirationDate,
        ]);
    }

    public function processPurchaseOrder($amount, string $orderId): array
    {
        return $this->request('process_purchase_order.php', [], [
            'amount' => $amount,
            'order_id' => $orderId,
        ]);
    }
}