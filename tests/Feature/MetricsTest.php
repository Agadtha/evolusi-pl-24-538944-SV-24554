<?php

namespace Tests\Feature;

use Tests\TestCase;

class MetricsTest extends TestCase
{
    public function test_metrics_endpoint_exposes_prometheus_format(): void
    {
        $this->get('/')->assertOk();

        $this->get('/api/metrics')
            ->assertOk()
            ->assertSee('# TYPE http_requests_total counter', false)
            ->assertSee('http_requests_total{method="GET",status="200"}', false);
    }
}
