<?php

namespace Auditledge;

class AuditLedge
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct(string $apiKey, string $baseUrl = 'https://api.auditledge.com/v1')
    {
        if (empty($apiKey)) {
            throw new \InvalidArgumentException('AuditLedge: apiKey is required');
        }
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    private function request(string $method, string $path, ?array $body = null): array
    {
        $url = $this->baseUrl . $path;
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode($response, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new \RuntimeException($decoded['message'] ?? "HTTP {$statusCode}");
        }

        return $decoded;
    }

    /**
     * Log an audit event
     */
    public function log(array $event): array
    {
        if (empty($event['actor'])) {
            throw new \InvalidArgumentException('AuditLedge: event.actor is required');
        }
        if (empty($event['action'])) {
            throw new \InvalidArgumentException('AuditLedge: event.action is required');
        }
        return $this->request('POST', '/events', $event);
    }

    /**
     * Query audit events
     */
    public function query(array $filters = []): array
    {
        $path = '/events';
        if (!empty($filters)) {
            $path .= '?' . http_build_query($filters);
        }
        return $this->request('GET', $path);
    }

    /**
     * Get a single event by ID
     */
    public function get(string $eventId): array
    {
        if (empty($eventId)) {
            throw new \InvalidArgumentException('AuditLedge: eventId is required');
        }
        return $this->request('GET', "/events/{$eventId}");
    }

    /**
     * Export events as CSV or JSON
     */
    public function export(array $options = []): array
    {
        $path = '/events/export';
        if (!empty($options)) {
            $path .= '?' . http_build_query($options);
        }
        return $this->request('GET', $path);
    }
}
